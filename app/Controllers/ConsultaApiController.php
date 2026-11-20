<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
use PDO;

class ConsultaApiController extends Controller
{
    public function registrar()
    {
        // 0. Restricción de Origen (Opcional - solo si se activa explícitamente en .env)
        // Por defecto está DESACTIVADA para asegurar que peticiones de servicios externos o proxies no se bloqueen.
        // La seguridad principal y soberana del endpoint radica en el token secreto X-Reportes-Token (M2M).
        $restrictPrivate = getenv('API_RESTRICT_PRIVATE_NETWORK');
        $shouldRestrict = ($restrictPrivate === 'true' || $restrictPrivate === '1');

        if ($shouldRestrict) {
            // Evaluamos la IP de la conexión directa (REMOTE_ADDR), que es el servidor remitente (FastAPI / Chatbot).
            // NOTA: NO evaluamos HTTP_X_FORWARDED_FOR aquí para evitar bloquear consultas de socios
            // que usan la App Móvil desde redes 4G/LTE o IPs públicas externas.
            $clientIp = isset($_SERVER['REMOTE_ADDR']) ? trim($_SERVER['REMOTE_ADDR']) : '';

            $allowedIpsEnv = getenv('API_ALLOWED_IPS') ?: '';
            $allowedList = array_filter(array_map('trim', explode(',', $allowedIpsEnv)));

            $isExplicitAllowed = in_array($clientIp, $allowedList, true);
            $isPrivateOrLocal  = ($clientIp !== '' && filter_var($clientIp, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false);

            if (!$isExplicitAllowed && !$isPrivateOrLocal) {
                http_response_code(403);
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode([
                    'status'  => 'error',
                    'message' => 'Acceso denegado: Origen no autorizado para registrar consultas'
                ], JSON_UNESCAPED_UNICODE);
                exit;
            }
        }

        // 1. Validar Token de Seguridad (Comparación en tiempo constante contra Timing Attacks)
        $tokenEsperado = (string)(getenv('REPORTES_API_TOKEN') ?: '');
        $tokenRecibido = isset($_SERVER['HTTP_X_REPORTES_TOKEN']) ? $_SERVER['HTTP_X_REPORTES_TOKEN'] : (isset($_SERVER['HTTP_X_INTERNAL_TOKEN']) ? $_SERVER['HTTP_X_INTERNAL_TOKEN'] : '');
        if (empty($tokenRecibido) && function_exists('getallheaders')) {
            $headers = getallheaders();
            $tokenRecibido = isset($headers['X-Reportes-Token']) ? $headers['X-Reportes-Token'] :
                (isset($headers['x-reportes-token']) ? $headers['x-reportes-token'] :
                (isset($headers['X-Internal-Token']) ? $headers['X-Internal-Token'] :
                (isset($headers['x-internal-token']) ? $headers['x-internal-token'] : '')));
        }

        if (empty($tokenEsperado) || !hash_equals($tokenEsperado, (string)$tokenRecibido)) {
            http_response_code(401);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['status' => 'error', 'message' => 'Token no autorizado'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        // 2. Leer JSON de entrada con límite de tamaño (Protección contra DoS por memoria)
        $rawBody = file_get_contents('php://input');
        if (strlen($rawBody) > 65536) { // Límite defensivo de 64 KB
            http_response_code(413);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['status' => 'error', 'message' => 'Cuerpo de la petición excede el tamaño máximo permitido'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $input = json_decode($rawBody, true);
        if (!is_array($input)) {
            http_response_code(400);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['status' => 'error', 'message' => 'Cuerpo JSON inválido'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $codigoSocio = isset($input['codigo_socio']) ? (int)$input['codigo_socio'] : 0;
        $nombresRaw  = isset($input['nombres']) ? trim((string)$input['nombres']) : 'Socio';
        $nombres     = mb_substr($nombresRaw, 0, 150, 'UTF-8');
        $idTipo      = isset($input['id_tipo']) ? (int)$input['id_tipo'] : null;

        // Auto-detectar Reclamo o Reconexión si envían el JSON directamente de la API externa
        if (!$idTipo) {
            if (isset($input['id_tipo_reclamo'])) {
                $idTipo = 4; // Registro de Reclamo
            } elseif (isset($input['descripcion']) && stripos($input['descripcion'], 'recon') !== false) {
                $idTipo = 5; // Solicitud de Reconexión
            }
        }

        $fecha         = isset($input['fecha_consulta']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $input['fecha_consulta']) ? $input['fecha_consulta'] : date('Y-m-d');
        $hora          = isset($input['hora_consulta']) && preg_match('/^\d{2}:\d{2}(:\d{2})?$/', $input['hora_consulta']) ? $input['hora_consulta'] : date('H:i:s');
        $telefonoRaw   = isset($input['telefono']) && !empty($input['telefono']) ? trim((string)$input['telefono']) : null;
        $telefono      = $telefonoRaw !== null ? mb_substr($telefonoRaw, 0, 30, 'UTF-8') : null;
        $tipoUbicacion = isset($input['tipo_ubicacion']) && !empty($input['tipo_ubicacion']) ? strtoupper(trim((string)$input['tipo_ubicacion'])) : null;
        if ($tipoUbicacion !== null) {
            $tipoUbicacion = mb_substr($tipoUbicacion, 0, 20, 'UTF-8');
        }

        if ($codigoSocio <= 0 || !$idTipo) {
            http_response_code(400);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['status' => 'error', 'message' => 'Parámetros obligatorios faltantes o inválidos'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        // Determinar canal de origen (App Móvil vs Chatbot)
        $esAppMovil = ($tipoUbicacion === 'APP_MOVIL' || (isset($input['id_usuario']) && (int)$input['id_usuario'] === 3));
        $usernameSistema = $esAppMovil ? 'app_movil' : 'chatbot_whatsapp';
        if ($esAppMovil && empty($tipoUbicacion)) {
            $tipoUbicacion = 'APP_MOVIL';
        } elseif (!$esAppMovil && empty($tipoUbicacion)) {
            $tipoUbicacion = 'WHATSAPP';
        }

        // 3. Insertar en la tabla consulta con resolución dinámica de id_usuario
        try {
            $db = Database::getInstance();
            // Migración defensiva no destructiva para columnas nuevas
            $db->exec("ALTER TABLE consulta ADD COLUMN IF NOT EXISTS telefono VARCHAR(30);");
            $db->exec("ALTER TABLE consulta ADD COLUMN IF NOT EXISTS tipo_ubicacion VARCHAR(20);");

            // Sembrar usuarios de sistema si aún no existen en la BD
            $db->exec("
                INSERT INTO usuario (username, password_hash, id_rol, estado) VALUES
                ('chatbot_whatsapp', 'SISTEMA_NO_LOGIN', 2, 1),
                ('app_movil', 'SISTEMA_NO_LOGIN', 2, 1)
                ON CONFLICT (username) DO NOTHING;
            ");

            // Obtener el ID del usuario del sistema sin hardcoding
            $stmtUser = $db->prepare("SELECT id_usuario FROM usuario WHERE username = :u LIMIT 1");
            $stmtUser->execute([':u' => $usernameSistema]);
            $idUsuario = $stmtUser->fetchColumn();
            $idUsuario = $idUsuario ? (int)$idUsuario : null;

            $stmt = $db->prepare("
                INSERT INTO consulta (codigo_socio, nombres, telefono, tipo_ubicacion, fecha_consulta, hora_consulta, id_tipo, id_usuario)
                VALUES (:codigo_socio, :nombres, :telefono, :tipo_ubicacion, :fecha_consulta, :hora_consulta, :id_tipo, :id_usuario)
            ");

            $stmt->execute([
                ':codigo_socio'   => $codigoSocio,
                ':nombres'        => $nombres,
                ':telefono'       => $telefono,
                ':tipo_ubicacion' => $tipoUbicacion,
                ':fecha_consulta' => $fecha,
                ':hora_consulta'  => $hora,
                ':id_tipo'        => $idTipo,
                ':id_usuario'     => $idUsuario
            ]);

            http_response_code(201);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'status'  => 'success',
                'message' => 'Consulta registrada exitosamente',
                'canal'   => $usernameSistema
            ], JSON_UNESCAPED_UNICODE);
        } catch (\Exception $e) {
            error_log("Error en ConsultaApiController::registrar: " . $e->getMessage());
            http_response_code(500);
            header('Content-Type: application/json; charset=utf-8');

            $isDebug = (getenv('APP_DEBUG') === 'true' || getenv('APP_DEBUG') === '1');
            $errResponse = [
                'status'  => 'error',
                'message' => 'Error interno al procesar la solicitud'
            ];
            if ($isDebug) {
                $errResponse['details'] = $e->getMessage();
            }
            echo json_encode($errResponse, JSON_UNESCAPED_UNICODE);
        }
        exit;
    }
}
