# Documentación Técnica Oficial — Sistema COSMOL Reportes
## Arquitectura de Software, Seguridad RBAC, Infraestructura Docker y Despliegue

> **Institución:** Cooperativa de Servicios Públicos Montero "COSMOL" R.L.  
> **Sistema:** COSMOL Reportes  
> **Versión:** 2.0.0 (Producción)  
> **Clasificación:** Documento Técnico Maestro para Desarrolladores y Administradores de Infraestructura  
> **Estado:** Validado y Operativo

---

## Índice General

1. [Materia 1: Especificaciones del Stack Tecnológico](#1-materia-1-especificaciones-del-stack-tecnológico)
   - 1.1 [Backend: PHP 7.3 Estricto (Vanilla MVC)](#11-backend-php-73-estricto-vanilla-mvc)
   - 1.2 [Base de Datos: PostgreSQL 16 Alpine](#12-base-de-datos-postgresql-16-alpine)
   - 1.3 [Frontend: Bootstrap 5.3 y Localización de Assets](#13-frontend-bootstrap-53-y-localización-de-assets)
2. [Materia 2: Infraestructura y Topología Docker](#2-materia-2-infraestructura-y-topología-docker)
   - 2.1 [Topología de Contenedores y Red Interna](#21-topología-de-contenedores-y-red-interna)
   - 2.2 [Variables de Entorno (.env)](#22-variables-de-entorno-env)
   - 2.3 [Volúmenes Persistentes de Datos](#23-volúmenes-persistentes-de-datos)
3. [Materia 3: Arquitectura Backend (MVC Artesanal Ligero)](#3-materia-3-arquitectura-backend-mvc-artesanal-ligero)
   - 3.1 [Flujo de Entrada y Front Controller](#31-flujo-de-entrada-y-front-controller)
   - 3.2 [Enrutador Centralizado y Declaración de Rutas](#32-enrutador-centralizado-y-declaración-de-rutas)
   - 3.3 [Controladores y Arquitectura de Vistas en Partials](#33-controladores-y-arquitectura-de-vistas-en-partials)
   - 3.4 [Capa de Modelos y Patrón Singleton PDO](#34-capa-de-modelos-y-patrón-singleton-pdo)
   - 3.5 [Funciones Auxiliares Globales (Helpers)](#35-funciones-auxiliares-globales-helpers)
4. [Materia 4: Seguridad y Control de Acceso (RBAC)](#4-materia-4-seguridad-y-control-de-acceso-rbac)
   - 4.1 [Cadena de Middlewares de Seguridad](#41-cadena-de-middlewares-de-seguridad)
   - 4.2 [Catálogo de 14 Permisos Granulares y Roles](#42-catálogo-de-14-permisos-granulares-y-roles)
   - 4.3 [Protección contra Ataques CSRF](#43-protección-contra-ataques-csrf)
   - 4.4 [Blindaje de Contraseñas y Protección Anti-Autobloqueo](#44-blindaje-de-contraseñas-y-protección-anti-autobloqueo)
5. [Materia 5: Optimizaciones de Rendimiento y Velocidad](#5-materia-5-optimizaciones-de-rendimiento-y-velocidad)
   - 5.1 [Peticiones HTTP Concurrentes (curl_multi)](#51-peticiones-http-concurrentes-curl_multi)
   - 5.2 [Aceleración con OPcache Precompilado](#52-aceleración-con-opcache-precompilado)
   - 5.3 [Compresión GZIP y Caché en Servidor (.htaccess)](#53-compresión-gzip-y-caché-en-servidor-htaccess)
   - 5.4 [Estrategia de Índices en PostgreSQL](#54-estrategia-de-índices-en-postgresql)
6. [Materia 6: Guía de Despliegue en Servidor de Producción](#6-materia-6-guía-de-despliegue-en-servidor-de-producción)
   - 6.1 [Requisitos del Servidor Host](#61-requisitos-del-servidor-host)
   - 6.2 [Procedimiento de Despliegue Paso a Paso](#62-procedimiento-de-despliegue-paso-a-paso)
   - 6.3 [Inicialización del Esquema y Datos Semilla](#63-inicialización-del-esquema-y-datos-semilla)
   - 6.4 [Checklist de Verificación Final](#64-checklist-de-verificación-final)

---

## 1. Materia 1: Especificaciones del Stack Tecnológico

### 1.1 Backend: PHP 7.3 Estricto (Vanilla MVC)

El backend de COSMOL Reportes fue diseñado bajo un patrón **MVC artesanal ligero**, sin frameworks pesados (como Laravel o Symfony), lo que garantiza un consumo mínimo de memoria RAM y arranque inmediato en servidores modestos.

> [!IMPORTANT]
> **Regla Mandatoria de Compatibilidad (PHP 7.3):**  
> Todo el código debe ser 100% compatible con **PHP 7.3**. Está terminantemente prohibido utilizar sintaxis de versiones superiores:
> * ❌ Prohibido el uso de arrow functions (`fn()`). Usar funciones anónimas estándar `function() use (...)`.
> * ❌ Prohibido el uso de tipos de unión (`int|string`).
> * ❌ Prohibido el operador nullsafe (`?->`) y constructor property promotion.
> * ❌ Prohibido el uso de `str_contains()`, `str_starts_with()` o expresiones `match`. Usar `strpos()` y `switch`.

### 1.2 Base de Datos: PostgreSQL 16 Alpine
La persistencia local reside en un contenedor optimizado `postgres:16-alpine`. La base de datos local almacena exclusivamente:
- Seguridad y RBAC (`usuario`, `rol`, `permiso`, `rol_permiso`).
- Catálogo de especialidades de cuadrilla (`especialidad`).
- Auditoría de consultas de WhatsApp y App Móvil (`consulta`, `tipo_consulta`).
- Registro interno de contingencias de terreno (`trabajo_seguimiento`).

### 1.3 Frontend: Bootstrap 5.3 y Localización de Assets
- **Renderizado Server-Side:** Las vistas se procesan en el servidor PHP y se entregan como HTML puro.
- **Cero Dependencia de CDNs Externos:** Todos los componentes CSS y JS residen localmente en `public/assets/vendor/` (Bootstrap 5.3, Bootstrap Icons y Chart.js). Esto asegura que el sistema funcione aun si el servidor pierde conexión a internet público.
- **JavaScript Plano (Vanilla JS):** Se prescinde de librerías como React, Vue o Angular. Las interacciones (modales, filtrados dinámicos) utilizan JavaScript nativo manipulando el DOM.

---

## 2. Materia 2: Infraestructura y Topología Docker

### 2.1 Topología de Contenedores y Red Interna

El sistema se compone de dos contenedores orquestados mediante `docker-compose.yml`:

```text
┌────────────────────────────────────────────────────────────────────────┐
│                   RED INTERNA DOCKER (cosmol_network)                  │
│                                                                        │
│   ┌──────────────────────────────┐    ┌─────────────────────────────┐  │
│   │ CONTENEDOR WEB               │    │ CONTENEDOR DB               │  │
│   │ Servicio: web                │    │ Servicio: db                │  │
│   │ Imagen: php:7.3-apache       │    │ Imagen: postgres:16-alpine  │  │
│   │ Puerto Host: 8080:80         │    │ Puerto Host: 5434:5432      │  │
│   │ Módulos: rewrite, deflate,   │    │ Volumen: cosmol_pgdata      │  │
│   │          expires, opcache    │    │                             │  │
│   └──────────────┬───────────────┘    └──────────────┬──────────────┘  │
│                  │                                   │                 │
│                  └─────── Conexión PDO: db:5432 ─────┘                 │
└────────────────────────────────────────────────────────────────────────┘
```

> [!WARNING]
> **Nombre de Host de Base de Datos:** Dentro de la red de Docker, el host de la base de datos es **`db`** (el nombre del servicio). NUNCA utilizar `localhost` ni `127.0.0.1` en la variable `DB_HOST`, ya que apuntaría al contenedor web y la conexión fallará.

---

### 2.2 Variables de Entorno (.env)

El archivo `.env` en la raíz gobierna las credenciales y las integraciones:

```ini
# Configuración General del Entorno
APP_ENV=production
APP_DEBUG=false
APP_URL=http://10.129.1.105:8080

# Base de Datos Local PostgreSQL (Docker)
DB_HOST=db
DB_PORT=5432
DB_NAME=cosmol_reportes
DB_USER=cosmol_user
DB_PASSWORD=clave_segura_postgresql_2026

# Token Secreto para Ingesta M2M (/api/consultas)
REPORTES_API_TOKEN=cosmol_reportes_secret_token_m2m_2026

# Restricción de Origen Opcional (true para exigir red privada)
API_RESTRICT_PRIVATE_NETWORK=false
API_ALLOWED_IPS=127.0.0.1,10.129.1.105

# URLs de APIs Externas del Servidor Central SAI
API_RECONEXIONES_URL=http://api.cosmol.com.bo/api-consultas
API_RECLAMOS_URL=http://api.cosmol.com.bo/api-consultas
API_FOTOS_URL=https://chatbot.cosmol.com.bo
```

---

### 2.3 Volúmenes Persistentes de Datos

Para evitar la pérdida de información ante actualizaciones o reinicios de contenedores, la base de datos monta un volumen persistente nombrado en Docker:

```yaml
volumes:
  cosmol_reportes_pgdata:
    driver: local
```

El directorio físico de datos `/var/lib/postgresql/data` queda resguardado de forma permanente en el almacenamiento del sistema operativo anfitrión.

---

## 3. Materia 3: Arquitectura Backend (MVC Artesanal Ligero)

### 3.1 Flujo de Entrada y Front Controller

Todas las solicitudes HTTP entrantes son interceptadas por `public/index.php` gracias a la reescritura de URLs de Apache (`public/.htaccess`).

```text
[ Petición HTTP ] ➔ [.htaccess] ➔ [public/index.php] ➔ [Core/Router.php] ➔ [Controlador]
```

El archivo `index.php` ejecuta de forma secuencial:
1. Definición de la constante `BASE_PATH`.
2. Carga del cargador de clases (`spl_autoload_register`) mapeando los espacios de nombres `App\` al directorio `app/`.
3. Inclusión del archivo de funciones auxiliares `app/Core/helpers.php`.
4. Inicialización del enrutador y despacho de la petición actual (`$router->dispatch()`).

---

### 3.2 Enrutador Centralizado y Declaración de Rutas

El enrutamiento no está disperso en anotaciones; se centraliza limpiamente en un array asociativo en `app/Config/routes.php`. Cada ruta define:
`'Ruta'` => `['NombreControlador', 'NombreMetodo', [ArrayDeMiddlewares]]`

Ejemplo de definición oficial:
```php
// En app/Config/routes.php
'GET' => [
    '/dashboard' => ['AuthController', 'dashboard', ['auth', 'role:Administrador,Supervisor']],
    '/operador/trabajos' => ['OperadorController', 'trabajos', ['auth', 'permission:trabajos.ver']],
],
'POST' => [
    '/operador/concluir' => ['OperadorController', 'concluir', ['auth', 'permission:trabajos.concluir', 'csrf']],
    '/api/consultas'     => ['ConsultaApiController', 'registrar', []],
]
```

---

### 3.3 Controladores y Arquitectura de Vistas en Partials

La clase base `App\Core\Controller` proporciona los métodos fundamentales:
- `view($view, $data, $layout = 'main')`: Extrae las variables del array `$data`, captura el contenido de la vista en un búfer de salida (`ob_start()`) y lo inyecta dentro del layout base.
- `redirect($url)`: Envía la cabecera `Location:` y finaliza el script.
- `json($data, $statusCode = 200)`: Emite respuestas con cabecera `Content-Type: application/json`.

#### Modularización de Vistas en Partials:
Para evitar archivos PHP monolíticos de miles de líneas, las vistas complejas se dividen en subcomponentes ubicados en carpetas `partials/`:
- `app/Views/dashboard/partials/`: `tarjetas_kpi.php`, `graficos_tiempos_resolucion.php`, `scripts_charts.php`.
- `app/Views/operador/partials/`: `trabajo_card.php`.
- `app/Views/administrador/partials/trabajo_historial_detalle/`: `reconexion_info.php`, `reconexion_conclusion.php`, `fotografia.php`, `ubicacion_gps.php`.

---

### 3.4 Capa de Modelos y Patrón Singleton PDO

- **Conexión Singleton (`App\Core\Database`):** Garantiza que durante toda la petición HTTP exista una **única instancia de la conexión PDO** a PostgreSQL, evitando sobrecargar el servidor con conexiones huérfanas.
- **Modelo Base (`App\Core\Model`):** Expone la propiedad `$this->db` a todos los modelos hijos.
- **Consultas Preparadas Obligatorias:** Cada interacción con la base de datos ejecuta `$stmt->prepare()` y `$stmt->execute()`, blindando el sistema contra ataques de Inyección SQL.

---

### 3.5 Funciones Auxiliares Globales (Helpers)

El archivo `app/Core/helpers.php` encapsula la lógica operativa transversal del sistema:

| Función Helper | Propósito Técnico |
|---|---|
| `hasPermission($clave)` | Comprueba en la sesión si el usuario posee un permiso granular específico. |
| `hasRole($rol)` | Verifica si el usuario autenticado pertenece a un rol determinado. |
| `csrfField()` | Genera el campo oculto `<input type="hidden" name="csrf_token" ...>` para formularios. |
| `calcularPlazo24h($fecha)` | Calcula las horas restantes del SLA de 24 horas y retorna las clases de badge para el semáforo. |
| `determinarEstadoTrabajo($item)` | Analiza el estado oficial y las anotaciones en la glosa (`[NO CONCLUIDO]`, `[NO PROCEDENTE]`). |
| `normalizarYValidarGps($coords)` | Valida coordenadas geográficas; genera fallback a la dirección textual si están vacías o son inválidas. |

---

## 4. Materia 4: Seguridad y Control de Acceso (RBAC)

### 4.1 Cadena de Middlewares de Seguridad

El enrutador ejecuta los middlewares en tubería antes de transferir el control al método del controlador:

```text
[Petición] ➔ [AuthMiddleware] ➔ [RoleMiddleware] ➔ [PermissionMiddleware] ➔ [CsrfMiddleware] ➔ [Controlador]
```

1. **`AuthMiddleware`:** Valida que exista `$_SESSION['usuario']`. Si no hay sesión, almacena la URL de origen y redirige a `/login`.
2. **`RoleMiddleware`:** Verifica que el rol del usuario esté dentro de los roles admitidos para la ruta (ej. `role:Administrador,Supervisor`).
3. **`PermissionMiddleware`:** Consulta la matriz de permisos del usuario; si carece del permiso, renderiza un error HTTP 403 amigable sin romper la plantilla.
4. **`CsrfMiddleware`:** Exigido en peticiones POST. Valida que el token enviado coincida con el generado en la sesión activa.

---

### 4.2 Catálogo de 14 Permisos Granulares y Roles

La base de datos inicializa 14 permisos divididos en 4 módulos de gobernanza:

```text
┌─────────────────┬──────────────────────────────────────────────────────┐
│ MÓDULO          │ PERMISOS GRANULARES                                  │
├─────────────────┼──────────────────────────────────────────────────────┤
│ 1. Seguridad    │ • usuarios.ver       • roles.ver                     │
│                 │ • usuarios.crear     • roles.crear                   │
│                 │ • usuarios.editar    • roles.editar                  │
│                 │ • usuarios.estado    • roles.permisos                │
├─────────────────┼──────────────────────────────────────────────────────┤
│ 2. Operaciones  │ • trabajos.ver       • trabajos.concluir             │
│                 │ • trabajos.crear                                     │
├─────────────────┼──────────────────────────────────────────────────────┤
│ 3. Admin        │ • estados.gestionar                                  │
├─────────────────┼──────────────────────────────────────────────────────┤
│ 4. Reportes     │ • reportes.ver       • reportes.exportar             │
└─────────────────┴──────────────────────────────────────────────────────┘
```

- **Rol Administrador (`id_rol = 1`):** Posee los 14 permisos vinculados de forma predeterminada.
- **Rol Supervisor (`id_rol = 2`):** Permisos para visualización de trabajos, reportes y exportación.
- **Rol Operador (`id_rol = 3`):** Permisos acotados a `trabajos.ver` y `trabajos.concluir`.

---

### 4.3 Protección contra Ataques CSRF

Para evitar ataques de falsificación de peticiones en sitios cruzados (Cross-Site Request Forgery):
- Cada sesión activa genera un token criptográfico pseudoaleatorio de 64 caracteres hexadecimales: `bin2hex(random_bytes(32))`.
- Todo formulario POST incluye obligatoriamente `<?= csrfField() ?>`.
- El middleware `CsrfMiddleware` evalúa el token utilizando `hash_equals()` antes de permitir la ejecución de cualquier mutación de datos.

### 4.4 Blindaje de Contraseñas y Protección Anti-Autobloqueo

- **Algoritmo Bcrypt:** Las contraseñas de los usuarios se almacenan utilizando `password_hash($password, PASSWORD_BCRYPT)`.
- **Protección Anti-Autobloqueo:** En `UsuarioController::toggleEstado()`, el sistema evalúa si el ID del usuario a desactivar coincide con el usuario en sesión (`$idUsuario === $_SESSION['usuario']['id_usuario']`). Si coincide, la operación se bloquea con un mensaje de alerta, impidiendo que el administrador cierre su propia puerta de entrada al sistema.

---

## 5. Materia 5: Optimizaciones de Rendimiento y Velocidad

Para asegurar una navegación fluida sin tiempos de espera perceptibles, se implementaron cinco capas de optimización:

### 5.1 Peticiones HTTP Concurrentes (curl_multi)
El cliente `ApiClient` ejecuta consultas concurrentes en una única ronda de red mediante `curl_multi_exec()`, reduciendo los tiempos de respuesta del Dashboard en más de un **75%**.

### 5.2 Aceleración con OPcache Precompilado
En el contenedor de Apache se encuentra configurado el módulo nativo de OPcache (`/usr/local/etc/php/conf.d/opcache-recommended.ini`):
- `opcache.enable=1`
- `opcache.memory_consumption=128`
- `opcache.interned_strings_buffer=8`
- `opcache.max_accelerated_files=10000`
- `opcache.validate_timestamps=1` y `opcache.revalidate_freq=2`: El código PHP se compila en memoria RAM compartida pero verifica modificaciones en disco cada 2 segundos, eliminando la necesidad de reiniciar contenedores al realizar cambios.

### 5.3 Compresión GZIP y Caché en Servidor (.htaccess)
El archivo `public/.htaccess` activa:
- **`mod_deflate`:** Compresión automática GZIP para respuestas de texto plano, HTML, CSS, JavaScript, JSON y XML.
- **`mod_expires`:** Cabeceras `Cache-Control` y `Expires` de 7 días a 1 mes para archivos estáticos (imágenes, fuentes, hojas de estilo), evitando recargas innecesarias en el navegador del usuario.

### 5.4 Estrategia de Índices en PostgreSQL
Para garantizar que las consultas de auditoría y los filtros de fechas en el Dashboard respondan en milisegundos aun con cientos de miles de registros, se aplican índices B-Tree específicos:
- `idx_consulta_fecha` en `consulta(fecha_consulta)`
- `idx_consulta_id_tipo` en `consulta(id_tipo)`
- `idx_consulta_codigo_socio` en `consulta(codigo_socio)`
- `idx_consulta_id_usuario` en `consulta(id_usuario)`
- `idx_usuario_id_rol` en `usuario(id_rol)`
- `idx_usuario_id_especialidad` en `usuario(id_especialidad)`

---

## 6. Materia 6: Guía de Despliegue en Servidor de Producción

### 6.1 Requisitos del Servidor Host
- **Sistema Operativo:** Ubuntu Server 22.04 LTS o superior.
- **Recursos Mínimos:** 2 núcleos CPU, 2 GB de memoria RAM, 20 GB de almacenamiento en disco SSD.
- **Software Base:** Docker Engine 24.x+ y Docker Compose v2.x+.

---

### 6.2 Procedimiento de Despliegue Paso a Paso

```bash
# 1. Clonar el repositorio oficial
git clone https://github.com/FabiannCS/COSMOL-Reportes.git
cd COSMOL-Reportes

# 2. Configurar el archivo de entorno
cp .env.example .env
nano .env   # Ajustar credenciales de base de datos y token secreto

# 3. Construir y levantar los contenedores en segundo plano
docker compose up -d --build

# 4. Verificar el estado operativo de los contenedores
docker compose ps
```

---

### 6.3 Inicialización del Esquema y Datos Semilla

Al levantarse por primera vez, el contenedor de base de datos ejecuta automáticamente los scripts presentes en el directorio `database/`. Si se requiere aplicar la semilla de forma manual:

```bash
# Ejecutar inicialización de tablas, roles y permisos
docker compose exec db psql -U cosmol_user -d cosmol_reportes -f /docker-entrypoint-initdb.d/init.sql
```

---

### 6.4 Checklist de Verificación Final

Antes de abrir el acceso a los usuarios finales en producción, verifique:

```text
[✓] 1. Contenedores 'web' y 'db' reportan estado 'Up' en docker compose ps.
[✓] 2. Acceso web funcional en http://IP_SERVIDOR:8080/login.
[✓] 3. Inicio de sesión exitoso con cuenta administradora inicial.
[✓] 4. Conectividad confirmada con APIs del Servidor Central SAI (reconexiones y reclamos).
[✓] 5. Envío exitoso de prueba hacia POST /api/consultas con cabecera X-Reportes-Token.
[✓] 6. Verificación de exportación de reportes a archivo CSV y apertura sin errores en Excel.
```
