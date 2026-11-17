<?php

namespace App\Models;

use App\Core\Model;
use PDO;

class Reporte extends Model
{
    public function __construct()
    {
        try {
            // Migración defensiva no destructiva para columnas nuevas
            $this->db()->exec("ALTER TABLE consulta ADD COLUMN IF NOT EXISTS telefono VARCHAR(30);");
            $this->db()->exec("ALTER TABLE consulta ADD COLUMN IF NOT EXISTS tipo_ubicacion VARCHAR(20);");
        } catch (\Exception $e) {
            // Silencioso ante contingencias de permisos
        }
    }

    /**
     * Obtiene los tipos de consulta correspondientes al Chatbot (1 al 8, y 12: Pago Código QR).
     *
     * @return array
     */
    public function getTiposConsulta()
    {
        $sql = "SELECT id_tipo, nombre FROM tipo_consulta WHERE id_tipo IN (1, 2, 3, 4, 5, 6, 7, 8, 12) ORDER BY CASE id_tipo WHEN 12 THEN 9 ELSE id_tipo END ASC";
        $stmt = $this->db()->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Obtiene los tipos de consulta correspondientes a la App Móvil (1, 2, 3, 5, 9, 10, 11, 12).
     *
     * @return array
     */
    public function getTiposConsultaApp()
    {
        $sql = "SELECT id_tipo, nombre FROM tipo_consulta WHERE id_tipo IN (1, 2, 3, 5, 9, 10, 11, 12) ORDER BY CASE id_tipo WHEN 1 THEN 1 WHEN 5 THEN 2 WHEN 9 THEN 3 WHEN 10 THEN 4 WHEN 12 THEN 5 ELSE id_tipo END ASC";
        $stmt = $this->db()->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Obtiene el conteo total de consultas del Chatbot agrupadas por tipo,
     * excluyendo registros de la App Móvil.
     *
     * @param array $filtros
     * @return array
     */
    public function getTotalesPorTipoConsulta($filtros = [])
    {
        $sql = "SELECT 
                    t.id_tipo,
                    t.nombre,
                    t.descripcion,
                    COUNT(c.id_consulta) as total
                FROM tipo_consulta t
                LEFT JOIN (
                    SELECT c.id_consulta, c.id_tipo
                    FROM consulta c
                    LEFT JOIN usuario u ON c.id_usuario = u.id_usuario
                    WHERE (c.tipo_ubicacion != 'APP_MOVIL' OR c.tipo_ubicacion IS NULL)
                      AND (u.username != 'app_movil' OR u.username IS NULL)
                      AND (c.id_usuario != 3 OR c.id_usuario IS NULL)
        ";

        $params = [];
        if (!empty($filtros['fecha_inicio'])) {
            $sql .= " AND c.fecha_consulta >= :fecha_inicio";
            $params[':fecha_inicio'] = $filtros['fecha_inicio'];
        }
        if (!empty($filtros['fecha_fin'])) {
            $sql .= " AND c.fecha_consulta <= :fecha_fin";
            $params[':fecha_fin'] = $filtros['fecha_fin'];
        }
        if (!empty($filtros['buscar'])) {
            $sql .= " AND (c.codigo_socio::text ILIKE :buscar OR c.nombres ILIKE :buscar OR c.telefono ILIKE :buscar)";
            $params[':buscar'] = '%' . $filtros['buscar'] . '%';
        }

        $sql .= " ) c ON t.id_tipo = c.id_tipo
                WHERE t.id_tipo IN (1, 2, 3, 4, 5, 6, 7, 8, 12)
                GROUP BY t.id_tipo, t.nombre, t.descripcion
                ORDER BY CASE t.id_tipo
                    WHEN 1 THEN 1
                    WHEN 2 THEN 2
                    WHEN 3 THEN 3
                    WHEN 4 THEN 4
                    WHEN 5 THEN 5
                    WHEN 6 THEN 6
                    WHEN 7 THEN 7
                    WHEN 8 THEN 8
                    WHEN 12 THEN 9
                    ELSE 10
                END";

        $stmt = $this->db()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Obtiene los socios/usuarios únicos del Chatbot paginados con sus métricas agregadas.
     *
     * @param array $filtros
     * @param int $limit
     * @param int $offset
     * @return array
     */
    public function getSociosChatbotPaginados($filtros, $limit, $offset)
    {
        $sql = "SELECT 
                    COALESCE(NULLIF(c.codigo_socio, 0)::text, COALESCE(NULLIF(c.telefono, ''), ('ID_' || c.id_consulta::text))) AS socio_key,
                    c.codigo_socio,
                    COALESCE((ARRAY_AGG(c.nombres ORDER BY c.id_consulta DESC) FILTER (WHERE c.nombres IS NOT NULL AND c.nombres != ''))[1], MAX(c.nombres)) AS nombres,
                    COALESCE((ARRAY_AGG(c.telefono ORDER BY c.id_consulta DESC) FILTER (WHERE c.telefono IS NOT NULL AND c.telefono != ''))[1], MAX(c.telefono)) AS telefono,
                    COUNT(c.id_consulta) AS total_consultas,
                    (ARRAY_AGG(c.fecha_consulta ORDER BY c.id_consulta DESC))[1] AS ultima_fecha,
                    (ARRAY_AGG(c.hora_consulta ORDER BY c.id_consulta DESC))[1] AS ultima_hora,
                    MAX(c.id_consulta) AS max_id
                FROM consulta c
                LEFT JOIN tipo_consulta t ON c.id_tipo = t.id_tipo
                LEFT JOIN usuario u ON c.id_usuario = u.id_usuario
                WHERE (c.tipo_ubicacion != 'APP_MOVIL' OR c.tipo_ubicacion IS NULL)
                  AND (u.username != 'app_movil' OR u.username IS NULL)
                  AND (c.id_usuario != 3 OR c.id_usuario IS NULL)";

        $params = [];

        if (!empty($filtros['fecha_inicio'])) {
            $sql .= " AND c.fecha_consulta >= :fecha_inicio";
            $params[':fecha_inicio'] = $filtros['fecha_inicio'];
        }

        if (!empty($filtros['fecha_fin'])) {
            $sql .= " AND c.fecha_consulta <= :fecha_fin";
            $params[':fecha_fin'] = $filtros['fecha_fin'];
        }

        if (!empty($filtros['id_tipo'])) {
            $sql .= " AND c.id_tipo = :id_tipo";
            $params[':id_tipo'] = $filtros['id_tipo'];
        }

        if (!empty($filtros['buscar'])) {
            $sql .= " AND (c.codigo_socio::text ILIKE :buscar OR c.nombres ILIKE :buscar OR c.telefono ILIKE :buscar)";
            $params[':buscar'] = '%' . $filtros['buscar'] . '%';
        }

        $sql .= " GROUP BY socio_key, c.codigo_socio";
        $sql .= " ORDER BY max_id DESC";
        $sql .= " LIMIT :limit OFFSET :offset";

        $stmt = $this->db()->prepare($sql);

        foreach ($params as $key => $val) {
            $stmt->bindValue($key, $val);
        }
        $stmt->bindValue(':limit', (int)$limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', (int)$offset, PDO::PARAM_INT);

        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Obtiene el total de socios/usuarios únicos del Chatbot para la paginación según filtros.
     *
     * @param array $filtros
     * @return int
     */
    public function getTotalSociosChatbot($filtros)
    {
        $sql = "SELECT COUNT(DISTINCT COALESCE(NULLIF(c.codigo_socio, 0)::text, COALESCE(NULLIF(c.telefono, ''), ('ID_' || c.id_consulta::text))))
                FROM consulta c
                LEFT JOIN usuario u ON c.id_usuario = u.id_usuario
                WHERE (c.tipo_ubicacion != 'APP_MOVIL' OR c.tipo_ubicacion IS NULL)
                  AND (u.username != 'app_movil' OR u.username IS NULL)
                  AND (c.id_usuario != 3 OR c.id_usuario IS NULL)";

        $params = [];

        if (!empty($filtros['fecha_inicio'])) {
            $sql .= " AND c.fecha_consulta >= :fecha_inicio";
            $params[':fecha_inicio'] = $filtros['fecha_inicio'];
        }

        if (!empty($filtros['fecha_fin'])) {
            $sql .= " AND c.fecha_consulta <= :fecha_fin";
            $params[':fecha_fin'] = $filtros['fecha_fin'];
        }

        if (!empty($filtros['id_tipo'])) {
            $sql .= " AND c.id_tipo = :id_tipo";
            $params[':id_tipo'] = $filtros['id_tipo'];
        }

        if (!empty($filtros['buscar'])) {
            $sql .= " AND (c.codigo_socio::text ILIKE :buscar OR c.nombres ILIKE :buscar OR c.telefono ILIKE :buscar)";
            $params[':buscar'] = '%' . $filtros['buscar'] . '%';
        }

        $stmt = $this->db()->prepare($sql);
        $stmt->execute($params);
        return (int)$stmt->fetchColumn();
    }

    /**
     * Obtiene las acciones/consultas del Chatbot de un conjunto de socios para el desglose.
     *
     * @param array $socioKeys
     * @param array $filtros
     * @return array Array asociativo [socio_key => [consultas]]
     */
    public function getAccionesChatbotPorSocios(array $socioKeys, $filtros = [])
    {
        if (empty($socioKeys)) {
            return [];
        }

        $inPlaceholders = [];
        $params = [];
        foreach (array_values($socioKeys) as $idx => $key) {
            $pName = ':sk_' . $idx;
            $inPlaceholders[] = $pName;
            $params[$pName] = (string)$key;
        }

        $sql = "SELECT 
                    c.id_consulta,
                    c.codigo_socio,
                    c.nombres,
                    c.telefono,
                    c.fecha_consulta,
                    c.hora_consulta,
                    t.nombre AS tipo,
                    t.id_tipo,
                    u.username,
                    COALESCE(NULLIF(c.codigo_socio, 0)::text, COALESCE(NULLIF(c.telefono, ''), ('ID_' || c.id_consulta::text))) AS socio_key
                FROM consulta c
                LEFT JOIN tipo_consulta t ON c.id_tipo = t.id_tipo
                LEFT JOIN usuario u ON c.id_usuario = u.id_usuario
                WHERE (c.tipo_ubicacion != 'APP_MOVIL' OR c.tipo_ubicacion IS NULL)
                  AND (u.username != 'app_movil' OR u.username IS NULL)
                  AND (c.id_usuario != 3 OR c.id_usuario IS NULL)
                  AND COALESCE(NULLIF(c.codigo_socio, 0)::text, COALESCE(NULLIF(c.telefono, ''), ('ID_' || c.id_consulta::text))) IN (" . implode(', ', $inPlaceholders) . ")";

        if (!empty($filtros['fecha_inicio'])) {
            $sql .= " AND c.fecha_consulta >= :fecha_inicio";
            $params[':fecha_inicio'] = $filtros['fecha_inicio'];
        }

        if (!empty($filtros['fecha_fin'])) {
            $sql .= " AND c.fecha_consulta <= :fecha_fin";
            $params[':fecha_fin'] = $filtros['fecha_fin'];
        }

        if (!empty($filtros['id_tipo'])) {
            $sql .= " AND c.id_tipo = :id_tipo";
            $params[':id_tipo'] = $filtros['id_tipo'];
        }

        $sql .= " ORDER BY c.id_consulta DESC";

        $stmt = $this->db()->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $agrupados = [];
        foreach ($rows as $row) {
            $agrupados[$row['socio_key']][] = $row;
        }
        return $agrupados;
    }

    /**
     * Obtiene todos los socios del Chatbot para exportar a CSV según filtros.
     *
     * @param array $filtros
     * @return array
     */
    public function getAllSociosChatbotExport($filtros)
    {
        $sql = "SELECT 
                    COALESCE(NULLIF(c.codigo_socio, 0)::text, COALESCE(NULLIF(c.telefono, ''), ('ID_' || c.id_consulta::text))) AS socio_key,
                    c.codigo_socio,
                    COALESCE((ARRAY_AGG(c.nombres ORDER BY c.id_consulta DESC) FILTER (WHERE c.nombres IS NOT NULL AND c.nombres != ''))[1], MAX(c.nombres)) AS nombres,
                    COALESCE((ARRAY_AGG(c.telefono ORDER BY c.id_consulta DESC) FILTER (WHERE c.telefono IS NOT NULL AND c.telefono != ''))[1], MAX(c.telefono)) AS telefono,
                    COUNT(c.id_consulta) AS total_consultas,
                    (ARRAY_AGG(c.fecha_consulta ORDER BY c.id_consulta DESC))[1] AS ultima_fecha,
                    (ARRAY_AGG(c.hora_consulta ORDER BY c.id_consulta DESC))[1] AS ultima_hora,
                    MAX(c.id_consulta) AS max_id
                FROM consulta c
                LEFT JOIN usuario u ON c.id_usuario = u.id_usuario
                WHERE (c.tipo_ubicacion != 'APP_MOVIL' OR c.tipo_ubicacion IS NULL)
                  AND (u.username != 'app_movil' OR u.username IS NULL)
                  AND (c.id_usuario != 3 OR c.id_usuario IS NULL)";

        $params = [];

        if (!empty($filtros['fecha_inicio'])) {
            $sql .= " AND c.fecha_consulta >= :fecha_inicio";
            $params[':fecha_inicio'] = $filtros['fecha_inicio'];
        }

        if (!empty($filtros['fecha_fin'])) {
            $sql .= " AND c.fecha_consulta <= :fecha_fin";
            $params[':fecha_fin'] = $filtros['fecha_fin'];
        }

        if (!empty($filtros['id_tipo'])) {
            $sql .= " AND c.id_tipo = :id_tipo";
            $params[':id_tipo'] = $filtros['id_tipo'];
        }

        if (!empty($filtros['buscar'])) {
            $sql .= " AND (c.codigo_socio::text ILIKE :buscar OR c.nombres ILIKE :buscar OR c.telefono ILIKE :buscar)";
            $params[':buscar'] = '%' . $filtros['buscar'] . '%';
        }

        $sql .= " GROUP BY socio_key, c.codigo_socio";
        $sql .= " ORDER BY max_id DESC";

        $stmt = $this->db()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Obtiene consultas paginadas y filtradas del Chatbot (excluye App Móvil).
     */
    public function getConsultasPaginadas($filtros, $limit, $offset)
    {
        $sql = "SELECT c.id_consulta, c.codigo_socio, c.nombres, c.telefono, c.tipo_ubicacion, c.fecha_consulta, c.hora_consulta, t.nombre as tipo, u.username
                FROM consulta c
                LEFT JOIN tipo_consulta t ON c.id_tipo = t.id_tipo
                LEFT JOIN usuario u ON c.id_usuario = u.id_usuario
                WHERE (c.tipo_ubicacion != 'APP_MOVIL' OR c.tipo_ubicacion IS NULL)
                  AND (u.username != 'app_movil' OR u.username IS NULL)
                  AND (c.id_usuario != 3 OR c.id_usuario IS NULL)";

        $params = [];

        if (!empty($filtros['fecha_inicio'])) {
            $sql .= " AND c.fecha_consulta >= :fecha_inicio";
            $params[':fecha_inicio'] = $filtros['fecha_inicio'];
        }

        if (!empty($filtros['fecha_fin'])) {
            $sql .= " AND c.fecha_consulta <= :fecha_fin";
            $params[':fecha_fin'] = $filtros['fecha_fin'];
        }

        if (!empty($filtros['id_tipo'])) {
            $sql .= " AND c.id_tipo = :id_tipo";
            $params[':id_tipo'] = $filtros['id_tipo'];
        }

        if (!empty($filtros['buscar'])) {
            $sql .= " AND (c.codigo_socio::text ILIKE :buscar OR c.nombres ILIKE :buscar OR c.telefono ILIKE :buscar)";
            $params[':buscar'] = '%' . $filtros['buscar'] . '%';
        }

        $sql .= " ORDER BY c.id_consulta DESC";
        $sql .= " LIMIT :limit OFFSET :offset";

        $stmt = $this->db()->prepare($sql);

        foreach ($params as $key => $val) {
            $stmt->bindValue($key, $val);
        }
        $stmt->bindValue(':limit', (int)$limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', (int)$offset, PDO::PARAM_INT);

        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Obtiene el total de consultas del Chatbot para paginación (excluye App Móvil).
     */
    public function getTotalConsultas($filtros)
    {
        $sql = "SELECT COUNT(*)
                FROM consulta c
                LEFT JOIN usuario u ON c.id_usuario = u.id_usuario
                WHERE (c.tipo_ubicacion != 'APP_MOVIL' OR c.tipo_ubicacion IS NULL)
                  AND (u.username != 'app_movil' OR u.username IS NULL)
                  AND (c.id_usuario != 3 OR c.id_usuario IS NULL)";

        $params = [];

        if (!empty($filtros['fecha_inicio'])) {
            $sql .= " AND c.fecha_consulta >= :fecha_inicio";
            $params[':fecha_inicio'] = $filtros['fecha_inicio'];
        }

        if (!empty($filtros['fecha_fin'])) {
            $sql .= " AND c.fecha_consulta <= :fecha_fin";
            $params[':fecha_fin'] = $filtros['fecha_fin'];
        }

        if (!empty($filtros['id_tipo'])) {
            $sql .= " AND c.id_tipo = :id_tipo";
            $params[':id_tipo'] = $filtros['id_tipo'];
        }

        if (!empty($filtros['buscar'])) {
            $sql .= " AND (c.codigo_socio::text ILIKE :buscar OR c.nombres ILIKE :buscar OR c.telefono ILIKE :buscar)";
            $params[':buscar'] = '%' . $filtros['buscar'] . '%';
        }

        $stmt = $this->db()->prepare($sql);
        $stmt->execute($params);
        return (int)$stmt->fetchColumn();
    }

    /**
     * Obtiene consultas del Chatbot para exportar a CSV.
     */
    public function getAllConsultasExport($filtros)
    {
        $sql = "SELECT c.id_consulta, c.codigo_socio, c.nombres, c.telefono, c.tipo_ubicacion, c.fecha_consulta, c.hora_consulta, t.nombre as tipo, u.username
                FROM consulta c
                LEFT JOIN tipo_consulta t ON c.id_tipo = t.id_tipo
                LEFT JOIN usuario u ON c.id_usuario = u.id_usuario
                WHERE (c.tipo_ubicacion != 'APP_MOVIL' OR c.tipo_ubicacion IS NULL)
                  AND (u.username != 'app_movil' OR u.username IS NULL)
                  AND (c.id_usuario != 3 OR c.id_usuario IS NULL)";

        $params = [];

        if (!empty($filtros['fecha_inicio'])) {
            $sql .= " AND c.fecha_consulta >= :fecha_inicio";
            $params[':fecha_inicio'] = $filtros['fecha_inicio'];
        }

        if (!empty($filtros['fecha_fin'])) {
            $sql .= " AND c.fecha_consulta <= :fecha_fin";
            $params[':fecha_fin'] = $filtros['fecha_fin'];
        }

        if (!empty($filtros['id_tipo'])) {
            $sql .= " AND c.id_tipo = :id_tipo";
            $params[':id_tipo'] = $filtros['id_tipo'];
        }

        if (!empty($filtros['buscar'])) {
            $sql .= " AND (c.codigo_socio::text ILIKE :buscar OR c.nombres ILIKE :buscar OR c.telefono ILIKE :buscar)";
            $params[':buscar'] = '%' . $filtros['buscar'] . '%';
        }

        $sql .= " ORDER BY c.id_consulta DESC";

        $stmt = $this->db()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // =========================================================================
    // MÉTODOS ESPECIALIZADOS PARA EL MÓDULO APP MÓVIL
    // =========================================================================

    /**
     * Obtiene el conteo agrupado por tipo para las tarjetas KPI de la App Móvil.
     * Tipos: 1 (Acceso), 3 (Consumo), 9 (PDF), 10 (Multipago), 11 (Pago al Paso), 12 (QR).
     */
    public function getTotalesPorTipoApp($filtros = [])
    {
        $sql = "SELECT 
                    t.id_tipo,
                    t.nombre,
                    t.descripcion,
                    COUNT(c.id_consulta) as total
                FROM tipo_consulta t
                LEFT JOIN (
                    SELECT c.id_consulta, c.id_tipo
                    FROM consulta c
                    LEFT JOIN usuario u ON c.id_usuario = u.id_usuario
                    WHERE (c.tipo_ubicacion = 'APP_MOVIL' OR u.username = 'app_movil' OR c.id_usuario = 3)
                      AND (c.id_tipo != 4 OR c.id_tipo IS NULL)
        ";

        $params = [];
        if (!empty($filtros['fecha_inicio'])) {
            $sql .= " AND c.fecha_consulta >= :fecha_inicio";
            $params[':fecha_inicio'] = $filtros['fecha_inicio'];
        }
        if (!empty($filtros['fecha_fin'])) {
            $sql .= " AND c.fecha_consulta <= :fecha_fin";
            $params[':fecha_fin'] = $filtros['fecha_fin'];
        }
        if (!empty($filtros['buscar'])) {
            $sql .= " AND (c.codigo_socio::text ILIKE :buscar OR c.nombres ILIKE :buscar OR c.telefono ILIKE :buscar)";
            $params[':buscar'] = '%' . $filtros['buscar'] . '%';
        }

        $sql .= " ) c ON t.id_tipo = c.id_tipo
                WHERE t.id_tipo IN (1, 2, 3, 5, 9, 10, 11, 12)
                GROUP BY t.id_tipo, t.nombre, t.descripcion
                ORDER BY CASE t.id_tipo
                    WHEN 1 THEN 1
                    WHEN 2 THEN 2
                    WHEN 3 THEN 3
                    WHEN 5 THEN 4
                    WHEN 9 THEN 5
                    WHEN 10 THEN 6
                    WHEN 11 THEN 7
                    WHEN 12 THEN 8
                    ELSE 9
                END";

        $stmt = $this->db()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Obtiene los socios/usuarios únicos de la App Móvil paginados con sus métricas agregadas.
     *
     * @param array $filtros
     * @param int $limit
     * @param int $offset
     * @return array
     */
    public function getSociosAppPaginados($filtros, $limit, $offset)
    {
        $sql = "SELECT 
                    COALESCE(NULLIF(c.codigo_socio, 0)::text, COALESCE(NULLIF(c.telefono, ''), ('ID_' || c.id_consulta::text))) AS socio_key,
                    c.codigo_socio,
                    COALESCE((ARRAY_AGG(c.nombres ORDER BY c.id_consulta DESC) FILTER (WHERE c.nombres IS NOT NULL AND c.nombres != ''))[1], MAX(c.nombres)) AS nombres,
                    COALESCE((ARRAY_AGG(c.telefono ORDER BY c.id_consulta DESC) FILTER (WHERE c.telefono IS NOT NULL AND c.telefono != ''))[1], MAX(c.telefono)) AS telefono,
                    COUNT(c.id_consulta) AS total_consultas,
                    (ARRAY_AGG(c.fecha_consulta ORDER BY c.id_consulta DESC))[1] AS ultima_fecha,
                    (ARRAY_AGG(c.hora_consulta ORDER BY c.id_consulta DESC))[1] AS ultima_hora,
                    MAX(c.id_consulta) AS max_id
                FROM consulta c
                LEFT JOIN tipo_consulta t ON c.id_tipo = t.id_tipo
                LEFT JOIN usuario u ON c.id_usuario = u.id_usuario
                WHERE (c.tipo_ubicacion = 'APP_MOVIL' OR u.username = 'app_movil' OR c.id_usuario = 3)
                  AND (c.id_tipo != 4 OR c.id_tipo IS NULL)";

        $params = [];

        if (!empty($filtros['fecha_inicio'])) {
            $sql .= " AND c.fecha_consulta >= :fecha_inicio";
            $params[':fecha_inicio'] = $filtros['fecha_inicio'];
        }

        if (!empty($filtros['fecha_fin'])) {
            $sql .= " AND c.fecha_consulta <= :fecha_fin";
            $params[':fecha_fin'] = $filtros['fecha_fin'];
        }

        if (!empty($filtros['id_tipo'])) {
            $sql .= " AND c.id_tipo = :id_tipo";
            $params[':id_tipo'] = $filtros['id_tipo'];
        }

        if (!empty($filtros['buscar'])) {
            $sql .= " AND (c.codigo_socio::text ILIKE :buscar OR c.nombres ILIKE :buscar OR c.telefono ILIKE :buscar)";
            $params[':buscar'] = '%' . $filtros['buscar'] . '%';
        }

        $sql .= " GROUP BY socio_key, c.codigo_socio";
        $sql .= " ORDER BY max_id DESC";
        $sql .= " LIMIT :limit OFFSET :offset";

        $stmt = $this->db()->prepare($sql);

        foreach ($params as $key => $val) {
            $stmt->bindValue($key, $val);
        }
        $stmt->bindValue(':limit', (int)$limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', (int)$offset, PDO::PARAM_INT);

        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Obtiene el total de socios/usuarios únicos de la App Móvil para la paginación según filtros.
     *
     * @param array $filtros
     * @return int
     */
    public function getTotalSociosApp($filtros)
    {
        $sql = "SELECT COUNT(DISTINCT COALESCE(NULLIF(c.codigo_socio, 0)::text, COALESCE(NULLIF(c.telefono, ''), ('ID_' || c.id_consulta::text))))
                FROM consulta c
                LEFT JOIN usuario u ON c.id_usuario = u.id_usuario
                WHERE (c.tipo_ubicacion = 'APP_MOVIL' OR u.username = 'app_movil' OR c.id_usuario = 3)
                  AND (c.id_tipo != 4 OR c.id_tipo IS NULL)";

        $params = [];

        if (!empty($filtros['fecha_inicio'])) {
            $sql .= " AND c.fecha_consulta >= :fecha_inicio";
            $params[':fecha_inicio'] = $filtros['fecha_inicio'];
        }

        if (!empty($filtros['fecha_fin'])) {
            $sql .= " AND c.fecha_consulta <= :fecha_fin";
            $params[':fecha_fin'] = $filtros['fecha_fin'];
        }

        if (!empty($filtros['id_tipo'])) {
            $sql .= " AND c.id_tipo = :id_tipo";
            $params[':id_tipo'] = $filtros['id_tipo'];
        }

        if (!empty($filtros['buscar'])) {
            $sql .= " AND (c.codigo_socio::text ILIKE :buscar OR c.nombres ILIKE :buscar OR c.telefono ILIKE :buscar)";
            $params[':buscar'] = '%' . $filtros['buscar'] . '%';
        }

        $stmt = $this->db()->prepare($sql);
        $stmt->execute($params);
        return (int)$stmt->fetchColumn();
    }

    /**
     * Obtiene las acciones/eventos de la App Móvil de un conjunto de socios para el desglose.
     *
     * @param array $socioKeys
     * @param array $filtros
     * @return array Array asociativo [socio_key => [consultas]]
     */
    public function getAccionesAppPorSocios(array $socioKeys, $filtros = [])
    {
        if (empty($socioKeys)) {
            return [];
        }

        $inPlaceholders = [];
        $params = [];
        foreach (array_values($socioKeys) as $idx => $key) {
            $pName = ':sk_' . $idx;
            $inPlaceholders[] = $pName;
            $params[$pName] = (string)$key;
        }

        $sql = "SELECT 
                    c.id_consulta,
                    c.codigo_socio,
                    c.nombres,
                    c.telefono,
                    c.fecha_consulta,
                    c.hora_consulta,
                    t.nombre AS tipo,
                    t.id_tipo,
                    u.username,
                    COALESCE(NULLIF(c.codigo_socio, 0)::text, COALESCE(NULLIF(c.telefono, ''), ('ID_' || c.id_consulta::text))) AS socio_key
                FROM consulta c
                LEFT JOIN tipo_consulta t ON c.id_tipo = t.id_tipo
                LEFT JOIN usuario u ON c.id_usuario = u.id_usuario
                WHERE (c.tipo_ubicacion = 'APP_MOVIL' OR u.username = 'app_movil' OR c.id_usuario = 3)
                  AND (c.id_tipo != 4 OR c.id_tipo IS NULL)
                  AND COALESCE(NULLIF(c.codigo_socio, 0)::text, COALESCE(NULLIF(c.telefono, ''), ('ID_' || c.id_consulta::text))) IN (" . implode(', ', $inPlaceholders) . ")";

        if (!empty($filtros['fecha_inicio'])) {
            $sql .= " AND c.fecha_consulta >= :fecha_inicio";
            $params[':fecha_inicio'] = $filtros['fecha_inicio'];
        }

        if (!empty($filtros['fecha_fin'])) {
            $sql .= " AND c.fecha_consulta <= :fecha_fin";
            $params[':fecha_fin'] = $filtros['fecha_fin'];
        }

        if (!empty($filtros['id_tipo'])) {
            $sql .= " AND c.id_tipo = :id_tipo";
            $params[':id_tipo'] = $filtros['id_tipo'];
        }

        $sql .= " ORDER BY c.id_consulta DESC";

        $stmt = $this->db()->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $agrupados = [];
        foreach ($rows as $row) {
            $agrupados[$row['socio_key']][] = $row;
        }
        return $agrupados;
    }

    /**
     * Obtiene todos los socios de la App Móvil para exportar a CSV según filtros.
     *
     * @param array $filtros
     * @return array
     */
    public function getAllSociosAppExport($filtros)
    {
        $sql = "SELECT 
                    COALESCE(NULLIF(c.codigo_socio, 0)::text, COALESCE(NULLIF(c.telefono, ''), ('ID_' || c.id_consulta::text))) AS socio_key,
                    c.codigo_socio,
                    COALESCE((ARRAY_AGG(c.nombres ORDER BY c.id_consulta DESC) FILTER (WHERE c.nombres IS NOT NULL AND c.nombres != ''))[1], MAX(c.nombres)) AS nombres,
                    COALESCE((ARRAY_AGG(c.telefono ORDER BY c.id_consulta DESC) FILTER (WHERE c.telefono IS NOT NULL AND c.telefono != ''))[1], MAX(c.telefono)) AS telefono,
                    COUNT(c.id_consulta) AS total_consultas,
                    (ARRAY_AGG(c.fecha_consulta ORDER BY c.id_consulta DESC))[1] AS ultima_fecha,
                    (ARRAY_AGG(c.hora_consulta ORDER BY c.id_consulta DESC))[1] AS ultima_hora,
                    MAX(c.id_consulta) AS max_id
                FROM consulta c
                LEFT JOIN usuario u ON c.id_usuario = u.id_usuario
                WHERE (c.tipo_ubicacion = 'APP_MOVIL' OR u.username = 'app_movil' OR c.id_usuario = 3)
                  AND (c.id_tipo != 4 OR c.id_tipo IS NULL)";

        $params = [];

        if (!empty($filtros['fecha_inicio'])) {
            $sql .= " AND c.fecha_consulta >= :fecha_inicio";
            $params[':fecha_inicio'] = $filtros['fecha_inicio'];
        }

        if (!empty($filtros['fecha_fin'])) {
            $sql .= " AND c.fecha_consulta <= :fecha_fin";
            $params[':fecha_fin'] = $filtros['fecha_fin'];
        }

        if (!empty($filtros['id_tipo'])) {
            $sql .= " AND c.id_tipo = :id_tipo";
            $params[':id_tipo'] = $filtros['id_tipo'];
        }

        if (!empty($filtros['buscar'])) {
            $sql .= " AND (c.codigo_socio::text ILIKE :buscar OR c.nombres ILIKE :buscar OR c.telefono ILIKE :buscar)";
            $params[':buscar'] = '%' . $filtros['buscar'] . '%';
        }

        $sql .= " GROUP BY socio_key, c.codigo_socio";
        $sql .= " ORDER BY max_id DESC";

        $stmt = $this->db()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Obtiene consultas paginadas y filtradas exclusivamente de la App Móvil.
     */
    public function getConsultasAppPaginadas($filtros, $limit, $offset)
    {
        $sql = "SELECT c.id_consulta, c.codigo_socio, c.nombres, c.telefono, c.tipo_ubicacion, c.fecha_consulta, c.hora_consulta, t.nombre as tipo, t.id_tipo, u.username
                FROM consulta c
                LEFT JOIN tipo_consulta t ON c.id_tipo = t.id_tipo
                LEFT JOIN usuario u ON c.id_usuario = u.id_usuario
                WHERE (c.tipo_ubicacion = 'APP_MOVIL' OR u.username = 'app_movil' OR c.id_usuario = 3)
                  AND (c.id_tipo != 4 OR c.id_tipo IS NULL)";

        $params = [];

        if (!empty($filtros['fecha_inicio'])) {
            $sql .= " AND c.fecha_consulta >= :fecha_inicio";
            $params[':fecha_inicio'] = $filtros['fecha_inicio'];
        }

        if (!empty($filtros['fecha_fin'])) {
            $sql .= " AND c.fecha_consulta <= :fecha_fin";
            $params[':fecha_fin'] = $filtros['fecha_fin'];
        }

        if (!empty($filtros['id_tipo'])) {
            $sql .= " AND c.id_tipo = :id_tipo";
            $params[':id_tipo'] = $filtros['id_tipo'];
        }

        if (!empty($filtros['buscar'])) {
            $sql .= " AND (c.codigo_socio::text ILIKE :buscar OR c.nombres ILIKE :buscar OR c.telefono ILIKE :buscar)";
            $params[':buscar'] = '%' . $filtros['buscar'] . '%';
        }

        $sql .= " ORDER BY c.id_consulta DESC";
        $sql .= " LIMIT :limit OFFSET :offset";

        $stmt = $this->db()->prepare($sql);

        foreach ($params as $key => $val) {
            $stmt->bindValue($key, $val);
        }
        $stmt->bindValue(':limit', (int)$limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', (int)$offset, PDO::PARAM_INT);

        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Obtiene el total de registros de la App Móvil para la paginación.
     */
    public function getTotalConsultasApp($filtros)
    {
        $sql = "SELECT COUNT(*)
                FROM consulta c
                LEFT JOIN usuario u ON c.id_usuario = u.id_usuario
                WHERE (c.tipo_ubicacion = 'APP_MOVIL' OR u.username = 'app_movil' OR c.id_usuario = 3)
                  AND (c.id_tipo != 4 OR c.id_tipo IS NULL)";

        $params = [];

        if (!empty($filtros['fecha_inicio'])) {
            $sql .= " AND c.fecha_consulta >= :fecha_inicio";
            $params[':fecha_inicio'] = $filtros['fecha_inicio'];
        }

        if (!empty($filtros['fecha_fin'])) {
            $sql .= " AND c.fecha_consulta <= :fecha_fin";
            $params[':fecha_fin'] = $filtros['fecha_fin'];
        }

        if (!empty($filtros['id_tipo'])) {
            $sql .= " AND c.id_tipo = :id_tipo";
            $params[':id_tipo'] = $filtros['id_tipo'];
        }

        if (!empty($filtros['buscar'])) {
            $sql .= " AND (c.codigo_socio::text ILIKE :buscar OR c.nombres ILIKE :buscar OR c.telefono ILIKE :buscar)";
            $params[':buscar'] = '%' . $filtros['buscar'] . '%';
        }

        $stmt = $this->db()->prepare($sql);
        $stmt->execute($params);
        return (int)$stmt->fetchColumn();
    }

    /**
     * Obtiene todas las consultas de la App Móvil para exportar a CSV.
     */
    public function getAllConsultasAppExport($filtros)
    {
        $sql = "SELECT c.id_consulta, c.codigo_socio, c.nombres, c.telefono, c.tipo_ubicacion, c.fecha_consulta, c.hora_consulta, t.nombre as tipo, t.id_tipo, u.username
                FROM consulta c
                LEFT JOIN tipo_consulta t ON c.id_tipo = t.id_tipo
                LEFT JOIN usuario u ON c.id_usuario = u.id_usuario
                WHERE (c.tipo_ubicacion = 'APP_MOVIL' OR u.username = 'app_movil' OR c.id_usuario = 3)
                  AND (c.id_tipo != 4 OR c.id_tipo IS NULL)";

        $params = [];

        if (!empty($filtros['fecha_inicio'])) {
            $sql .= " AND c.fecha_consulta >= :fecha_inicio";
            $params[':fecha_inicio'] = $filtros['fecha_inicio'];
        }

        if (!empty($filtros['fecha_fin'])) {
            $sql .= " AND c.fecha_consulta <= :fecha_fin";
            $params[':fecha_fin'] = $filtros['fecha_fin'];
        }

        if (!empty($filtros['id_tipo'])) {
            $sql .= " AND c.id_tipo = :id_tipo";
            $params[':id_tipo'] = $filtros['id_tipo'];
        }

        if (!empty($filtros['buscar'])) {
            $sql .= " AND (c.codigo_socio::text ILIKE :buscar OR c.nombres ILIKE :buscar OR c.telefono ILIKE :buscar)";
            $params[':buscar'] = '%' . $filtros['buscar'] . '%';
        }

        $sql .= " ORDER BY c.id_consulta DESC";

        $stmt = $this->db()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Obtiene el total de números telefónicos únicos que han consultado al chatbot.
     *
     * @return int
     */
    public function getTotalNumerosUnicos()
    {
        try {
            $sql = "SELECT COUNT(DISTINCT telefono) FROM consulta WHERE telefono IS NOT NULL AND telefono <> ''";
            $stmt = $this->db()->query($sql);
            return (int)$stmt->fetchColumn();
        } catch (\Exception $e) {
            return 0;
        }
    }

    /**
     * Obtiene los números más activos para control de tráfico y detección de excesos.
     *
     * @param int $limit
     * @return array
     */
    public function getNumerosMasActivos($limit = 5)
    {
        try {
            $sql = "SELECT telefono, COUNT(*) as total_consultas, MAX(nombres) as ultimo_nombre, MAX(fecha_consulta) as ultima_fecha
                    FROM consulta
                    WHERE telefono IS NOT NULL AND telefono <> ''
                    GROUP BY telefono
                    ORDER BY total_consultas DESC
                    LIMIT :limit";
            $stmt = $this->db()->prepare($sql);
            $stmt->bindValue(':limit', (int)$limit, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (\Exception $e) {
            return [];
        }
    }
}
