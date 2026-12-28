# Manual de Usuario — Módulo de Administración, Supervisión y Reportes
## Cooperativa de Servicios Públicos Montero R.L. (COSMOL)

---

> **Módulo:** Panel de Control Ejecutivo, Supervisión Global de Terreno, Auditoría de Canales Digitales y Gestión RBAC  
> **Versión del Sistema:** 2.0  
> **Audiencia:** Administradores del Sistema, Supervisores de Operaciones, Jefatura Comercial, Auditores Internos y Técnicos de Soporte  
> **Fecha de Publicación:** Noviembre 2026  

---

## Tabla de Contenidos
1. [Arquitectura Operativa y Principio de Integridad de Datos](#1-arquitectura-operativa-y-principio-de-integridad-de-datos)
2. [Dashboard Ejecutivo y Centro de Comando en Tiempo Real](#2-dashboard-ejecutivo-y-centro-de-comando-en-tiempo-real)
3. [Supervisión Global de Trabajos en Terreno](#3-supervisión-global-de-trabajos-en-terreno)
4. [Bandeja de Contingencias: Trabajos No Concluidos y En Revisión](#4-bandeja-de-contingencias-trabajos-no-concluidos-y-en-revisión)
5. [Historial Maestro de Trabajos Concluidos](#5-historial-maestro-de-trabajos-concluidos)
6. [Módulo de Auditoría de Consultas — Chatbot WhatsApp](#6-módulo-de-auditoría-de-consultas--chatbot-whatsapp)
7. [Módulo de Auditoría de Consultas — App Móvil](#7-módulo-de-auditoría-de-consultas--app-móvil)
8. [Administración de Personal, Roles y Matriz de Permisos (RBAC)](#8-administración-de-personal-roles-y-matriz-de-permisos-rbac)
9. [Configuración de Infraestructura, Integración M2M y Mantenimiento](#9-configuración-de-infraestructura-integración-m2m-y-mantenimiento)

---

## 1. Arquitectura Operativa y Principio de Integridad de Datos

La plataforma COSMOL Reportes funciona como el centro neurálgico de inteligencia operativa de la cooperativa, consolidando la atención digital ciudadana y fiscalizando las cuadrillas de campo.

```
+---------------------------------------------------------------------------------------------------+
|                                  ARQUITECTURA DE INTEGRACIÓN                                      |
+---------------------------------------------------------------------------------------------------+
|                                                                                                   |
|  [ CANALES CIUDADANOS ]                                                                           |
|    * Chatbot WhatsApp (Baileys/Node.js) ---------\                                                |
|    * App Móvil Socios (FastAPI/Python) ----------+---> [ POST /api/consultas (X-Reportes-Token) ] |
|                                                                    |                              |
|                                                                    v                              |
|                                                    +-------------------------------+              |
|                                                    |     BD LOCAL (PostgreSQL)     |              |
|                                                    |  * usuario, rol, permisos     |              |
|                                                    |  * consulta, tipo_consulta    |              |
|                                                    |  * trabajo_seguimiento        |              |
|                                                    +-------------------------------+              |
|                                                                    ^                              |
|  [ TRABAJOS DE CUADRILLAS ]                                        |                              |
|    * Reconexiones por Mora                       [ Multi-cURL REST en tiempo real ]               |
|    * Reclamos Agua Potable                                         |                              |
|    * Reclamos Alcantarillado                                       v                              |
|                                                    +-------------------------------+              |
|                                                    |   SERVIDOR CENTRAL EXTERNO    |              |
|                                                    |     (Sistema Comercial / SAI) |              |
|                                                    +-------------------------------+              |
+---------------------------------------------------------------------------------------------------+
```

### Principio Fundamental de los Datos
1. **Trabajos de Terreno (Reconexiones y Reclamos) = 100% Externos:**
   - La plataforma **no duplica ni almacena trabajos externos en la base de datos local**.
   - Cada vez que un supervisor abre la lista de trabajos o el dashboard, el servidor ejecuta peticiones paralelas de alto rendimiento (**multi-cURL**) contra las APIs centrales de COSMOL (`/reconexiones` y `/reclamos`).
   - La conclusión de un trabajo (`PUT /reconexiones/{id}` o `PUT /reclamos/{id}`) impacta de forma directa e inmediata en el sistema central comercial de la cooperativa.
2. **Base de Datos Local (`cosmol_reportes`):**
   - **Seguridad RBAC:** Control de acceso granular por roles y permisos.
   - **Catálogo de Especialidades:** Asignación técnica de cuadrillas (1: Reconexión, 2: Alcantarillado, 3: Agua Potable).
   - **Auditoría de Eventos Digitales:** Bitácora histórica de todas las interacciones realizadas en WhatsApp y en la App Móvil.
   - **Contingencias Locales (`trabajo_seguimiento`):** Almacena de forma exclusiva las incidencias de terreno que no pudieron ser concluidas (`NO CONCLUIDO` o `NO PROCEDENTE`), permitiendo su fiscalización sin alterar indebidamente el estado comercial central hasta que el problema sea resuelto.

---

## 2. Dashboard Ejecutivo y Centro de Comando en Tiempo Real

El **Dashboard Principal** (`/dashboard`) proporciona a la Gerencia y Supervisores una vista consolidada en tiempo real de la demanda ciudadana y el rendimiento de las cuadrillas.

```
+---------------------------------------------------------------------------------------------------+
| PANEL DE CONTROL EJECUTIVO                                      [ Período: Últimos 7 días     v ] |
+---------------------------------------------------------------------------------------------------+
|  [ KPI 1: WhatsApp ]     [ KPI 2: App Móvil ]    [ KPI 3: Trabajos Pend. ]   [ KPI 4: Concluidos ]|
|      18.420 consultas          3.150 registros             18 pendientes                142 hechos|
+---------------------------------------------------------------------------------------------------+
|  [ GRÁFICO: DEMANDA POR CANAL ]                   |  [ TIEMPOS RESOLUCIÓN VS META SLA (24h) ]     |
|   (Lun a Dom: WhatsApp vs App Móvil)              |   * Reconexión: 4.2h  [En tiempo]             |
|                                                   |   * Agua Potable: 8.5h [En tiempo]            |
|                                                   |   * Alcantarillado: 14.1h [En tiempo]         |
+---------------------------------------------------------------------------------------------------+
|  [ RENDIMIENTO POR CUADRILLA ]                    |  [ SALUD DE MICROSERVICIOS ]                  |
|   1. franco2 (Reconexión): 45 trabajos (3.8h prom)|   * API Reconexiones: [ ONLINE  200 OK ]      |
|   2. eduardo (Agua Potable): 38 trab. (7.2h prom) |   * API Reclamos:     [ ONLINE  200 OK ]      |
|   3. carlos (Alcantarillado): 29 trab. (12h prom) |   * Servidor Fotos:   [ ONLINE  200 OK ]      |
+---------------------------------------------------------------------------------------------------+
```

### 2.1. Selector Dinámico de Período Temporal
En la parte superior, el selector de períodos permite filtrar todos los indicadores y gráficos al instante:
- **Histórico Completo:** Acumulado total de registros desde el inicio del sistema.
- **Hoy:** Datos registrados desde las 00:00 hasta la hora actual.
- **Últimos 7 días (Por defecto):** Vista de la última semana móvil.
- **Últimos 30 días:** Vista mensual corrida.
- **Este Mes:** Desde el primer día del mes corriente hasta el día actual.
- **Rango Personalizado:** Selector de fecha inicial (`YYYY-MM-DD`) y fecha final para auditorías específicas.

### 2.2. Tarjetas KPI Principales
1. **Consultas Chatbot WhatsApp:** Conteo consolidado de transacciones e interacciones ciudadanas vía WhatsApp.
2. **Registros en la App Móvil:** Conteo de accesos, solicitudes y descargas efectuadas desde la App Móvil.
3. **Trabajos Pendientes en Terreno:** Sumatoria de reconexiones pendientes y reclamos no resueltos en tiempo real.
4. **Trabajos Concluidos:** Cantidad de órdenes solucionadas exitosamente por las cuadrillas de campo.

### 2.3. Gráficos Analíticos de Rendimiento (Chart.js)
- **Comparativa Semanal por Canal:** Gráfico de barras que compara día por día la afluencia de usuarios en WhatsApp frente a la App Móvil.
- **Trámites Más Solicitados:** Gráfico de torta que expone la distribución porcentual de los requerimientos (consultas de deuda, descargas de factura, pagos QR, solicitudes de reconexión y reclamos).
- **Tiempos de Resolución de Trabajos Técnicos:** Barómetro de eficiencia que compara el tiempo promedio en horas de atención por servicio (**Reconexión**, **Agua Potable**, **Alcantarillado**) frente al límite de **24 horas (SLA)**.
- **Rendimiento Individual de Cuadrillas:** Ranking de técnicos con cantidad de trabajos concluidos y tiempo medio de resolución.
- **Monitor de Salud de Microservicios:** Indicador en vivo de latencia y conectividad con los tres servidores externos de COSMOL (Reconexiones, Reclamos y Servidor de Fotografías).

---

## 3. Supervisión Global de Trabajos en Terreno

Ubicación: Menú lateral > **Supervisión** > **Trabajos en Terreno** (`/administrador/trabajos`).

Este módulo permite a los supervisores auditar simultáneamente todas las órdenes operativas abiertas en Montero mediante consultas paralelas multi-cURL.

```
+---------------------------------------------------------------------------------------------------+
| SUPERVISIÓN GLOBAL DE TRABAJOS PENDIENTES                                                         |
+---------------------------------------------------------------------------------------------------+
|  [ PESTAÑA: RECONEXIONES (8) ]           |  [ PESTAÑA: RECLAMOS TÉCNICOS (10) ]                   |
+------------------------------------------+--------------------------------------------------------+
|  Filtro Orden: [ Más antiguos (Prioridad SLA) v ]                                                 |
|                                                                                                   |
|  #ID   | SOCIO                    | TIPO           | ZONA / RUTA   | TIEMPO SOLICITUD | ACCIÓN    |
|  ------+--------------------------+----------------+---------------+------------------+-----------|
|  4128  | Juan Pérez (Cód: 10425)  | Corte normal   | Z. 2 R. 24    | Hace 6 horas     | [ VER ]   |
|  4129  | Mario Gómez (Cód: 8931)  | Con medidor    | Z. 1 R. 05    | Hace 14 horas    | [ VER ]   |
|  4130  | Ana Ruiz (Cód: 14502)    | Corte normal   | Z. 3 R. 18    | Hace 25 horas [!]| [ VER ]   |
+---------------------------------------------------------------------------------------------------+
```

### 3.1. Gestión de Prioridades y SLA (24 Horas)
- El sistema cuenta con un control estricto de tiempos: el selector de ordenamiento de reclamos está predeterminado en **"Más antiguos primero (Prioridad SLA)"**.
- Esto garantiza que los reclamos con mayor tiempo de espera o en riesgo de superar las 24 horas encabecen la lista de supervisión para que el despacho de cuadrillas actúe con celeridad.
- Los trabajos que exceden las 24 horas se marcan con una etiqueta de advertencia roja `Vencido hace X horas`.

### 3.2. Ficha de Detalle y Conclusión Administrativa
Al presionar el botón **Ver** en cualquier orden (`/administrador/trabajos/detalle`):
1. **Inspección de Terreno:** Permite examinar la información completa proporcionada por el socio, incluyendo la geolocalización satelital en Google Maps/Waze y las fotografías adjuntas.
2. **Capacidad de Cierre Extraordinario:** Si un trabajo ya fue resuelto físicamente pero el operador no contaba con batería o internet, el supervisor puede registrar la conclusión administrativa ingresando la lecturación y glosa técnica correspondiente.

---

## 4. Bandeja de Contingencias: Trabajos No Concluidos y En Revisión

Ubicación: Menú lateral > **Supervisión** > **Trabajos No Concluidos** (`/administrador/trabajos-no-concluidos`).

```
+---------------------------------------------------------------------------------------------------+
| BANDEJA DE TRABAJOS NO CONCLUIDOS / EN REVISIÓN [ 5 Casos ]          [ Buscar socio/operador... ] |
+---------------------------------------------------------------------------------------------------+
|                                                                                                   |
| ORDEN #4110 — RECONEXIÓN                            [ NO CONCLUIDO ]   Fecha: 20/11/2026 10:15    |
| Socio: Carlos Montero Justiniano (Cód: 9321)        Operador Reporta: franco2                     |
| Dirección: Barrio El Recreo, C. Las Palmas #45      Zona / Ruta: Zona 4 Ruta 12                   |
| ------------------------------------------------------------------------------------------------- |
| INFORME DE CAMPO DEL OPERADOR:                                                                    |
| "Predio cerrado con candado. Portón alto sin visibilidad al medidor. Perros sueltos en el patio.  |
|  Se tocó bocina reiteradas veces sin respuesta. Se deja aviso de visita."                         |
|                                                                                                   |
| [                         VER DETALLE / GESTIONAR REAPERTURA                           ]           |
+---------------------------------------------------------------------------------------------------+
```

### 4.1. Importancia del Módulo de Contingencias
En los sistemas comerciales convencionales, cuando un operador no puede ingresar a una vivienda, la orden suele perderse en papeles o rebotar sin trazabilidad.  
En COSMOL Reportes:
- Los trabajos marcados como `NO CONCLUIDO` o `NO PROCEDENTE` se retiran de la vista del operador pero **se conservan de forma permanente en esta bandeja**.
- La auditoría registra con precisión qué operador acudió, en qué fecha y hora, y el motivo detallado de la imposibilidad de atención.

### 4.2. Flujo de Resolución de la Contingencia
1. El personal de supervisión o atención al cliente toma el caso de la bandeja.
2. Llama al número del socio registrado en el sistema para coordinar el acceso (ej. solicitar que encadenen a las mascotas o dejen la llave al vecino).
3. Una vez coordinado, el supervisor puede reenviar la cuadrilla o, si el socio acudió a regularizar en oficinas, resolver el caso definitivamente. Al solucionarse, la contingencia se limpia de forma automática de la base de datos local.

---

## 5. Historial Maestro de Trabajos Concluidos

Ubicación: Menú lateral > **Supervisión** > **Historial Global** (`/administrador/historial`).

Centraliza la totalidad de los trabajos ejecutados con éxito en la ciudad por todas las cuadrillas.

### 5.1. Herramientas de Auditoría Histórica
- **Buscador Multicriterio:** Permite encontrar trabajos por código de socio, nombre, número de orden o nombre del operador que lo concluyó.
- **Filtro de Fechas:** Permite consultar cierres entre fechas específicas o períodos rápidos (`Hoy`, `7 días`, `30 días`, `Este mes`).
- **Detalle de Inspección:** Cada fila muestra la fecha y hora de solución, el técnico responsable, la lectura del medidor (en reconexiones) y la glosa técnica completa guardada como fe pública del trabajo ejecutado.

---

## 6. Módulo de Auditoría de Consultas — Chatbot WhatsApp

Ubicación: Menú lateral > **Reportes** > **Chatbot WhatsApp** (`/reportes/chatbot`).

Fiscaliza todas las gestiones ciudadanas recibidas mediante el canal oficial de WhatsApp de COSMOL.

```
+---------------------------------------------------------------------------------------------------+
| CONSULTAS DEL CHATBOT WHATSAPP                                    [ Exportar CSV ] [ Filtros v ]  |
+---------------------------------------------------------------------------------------------------+
|  [ Autenticación ]  [ Consulta Deuda ]  [ Historial Consumo ]  [ Reclamos ]  [ Reconexiones ] ... |
|       3.420               8.910                 2.150               480             290           |
+---------------------------------------------------------------------------------------------------+
|  [ PESTAÑA: RESUMEN POR SOCIO ]                |  [ PESTAÑA: ACCIONES INDIVIDUALES ]              |
|                                                                                                   |
|  #   | CÓD. SOCIO | TITULAR               | TELÉFONO WHATSAPP | TOTAL CONSULTAS | ÚLTIMA FECHA    |
|  ----+------------+-----------------------+-------------------+-----------------+-----------------|
|  1   | 10425      | Juan Pérez Aguilera   | 59170012345       | 14 consultas    | 20/11/2026 11:20|
|  2   | 8931       | Mario Gómez Roca      | 59171234567       | 8 consultas     | 20/11/2026 10:45|
+---------------------------------------------------------------------------------------------------+
```

### 6.1. Las 8 Tarjetas KPI Interactivas (Filtros Toggle)
Al hacer clic en cualquiera de las tarjetas superiores, la tabla se filtra automáticamente para mostrar únicamente los eventos de esa categoría:
1. **Autenticación / Acceso (ID 1):** Verificación de identidad y validación del código de socio.
2. **Consulta de Deuda (ID 2):** Solicitudes de saldo pendiente y facturas vencidas.
3. **Historial de Consumo (ID 3):** Consultas de los últimos metros cúbicos ($m^3$) consumidos.
4. **Registro de Reclamo (ID 4):** Reclamos técnicos ingresados por agua o alcantarillado.
5. **Solicitud de Reconexión (ID 5):** Solicitudes de reposición de servicio tras pago de deuda.
6. **Descarga de Factura PDF (ID 9):** Enlaces generados para descarga de factura fiscal digital.
7. **Pagos Digitales Multipago / Pago al Paso (IDs 10 y 11):** Notificaciones de pago online.
8. **Pago Código QR (ID 12):** Generación de cobros mediante QR interbancario.

### 6.2. Modos de Vista
- **Modo Socios (Predeterminado):** Agrupa los eventos por usuario único de WhatsApp, resumiendo cuántas veces interactuó con la cooperativa y el desglose de sus trámites.
- **Modo Acciones:** Bitácora cronológica individual (segundo a segundo) con ID de consulta, fecha, hora, tipo de trámite y usuario de atención.

### 6.3. Exportación a Excel / CSV
Al presionar **Exportar CSV**, el sistema genera un archivo estructurado con codificación **UTF-8 con BOM**, asegurando que las tildes, nombres y caracteres especiales en español se abran correctamente en Microsoft Excel sin configuraciones adicionales.

---

## 7. Módulo de Auditoría de Consultas — App Móvil

Ubicación: Menú lateral > **Reportes** > **App Móvil** (`/reportes/app-movil`).

Fiscaliza de forma exclusiva la actividad generada desde los teléfonos de los socios que tienen instalada la aplicación móvil de COSMOL (iOS y Android).

```
+---------------------------------------------------------------------------------------------------+
| CONSULTAS DE LA APP MÓVIL                                         [ Exportar CSV ] [ Filtros v ]  |
+---------------------------------------------------------------------------------------------------+
|  [ Autenticación / Acceso ]  [ Solicitud Reconexión ]  [ Descarga Factura ]  [ Pago Multipago ]   |
|            2.150                       180                     740                   80           |
+---------------------------------------------------------------------------------------------------+
|  Vista activa: Resumen por Socios (Total Socios Únicos: 940 | Total Eventos: 3.150)              |
+---------------------------------------------------------------------------------------------------+
```

### 7.1. Los 4 KPIs Consolidados de la App Móvil
Para garantizar una auditoría ejecutiva sin sobrecarga de eventos técnicos automatizados de fondo, la App Móvil reporta 4 métricas directas:
1. **Autenticación / Acceso (ID 1):** Inicios de sesión de los socios en sus dispositivos móviles y sincronizaciones automáticas de sesión en segundo plano.
2. **Solicitud de Reconexión (ID 5):** Trámites de reconexión generados desde la aplicación tras haber cancelado sus facturas pendientes.
3. **Descarga de Factura PDF (ID 9):** Documentos fiscales y avisos de cobranza descargados al almacenamiento del celular.
4. **Pago: Multipago (ID 10):** Transacciones bancarias concretadas mediante la pasarela de pagos Multipago integrada en la aplicación.

### 7.2. Trazabilidad de Socios y Exportación
- Identifica el código de socio, nombre del titular y teléfono vinculado al teléfono celular.
- Permite exportar tanto el consolidado de usuarios únicos como la bitácora pormenorizada de eventos en formato CSV compatible con Excel.

---

## 8. Administración de Personal, Roles y Matriz de Permisos (RBAC)

Ubicación: Menú lateral > **Configuración** > **Usuarios** (`/administrador/usuarios`) y **Roles y Permisos** (`/seguridad/roles`).

```
+---------------------------------------------------------------------------------------------------+
| GESTIÓN DE PERSONAL Y USUARIOS                                           [ + Nuevo Usuario ]      |
+---------------------------------------------------------------------------------------------------+
|  USUARIO   | NOMBRE COMPLETO        | ROL           | ESPECIALIDAD TÉCNICA       | ESTADO         |
|  ----------+------------------------+---------------+----------------------------+----------------|
|  admin     | Administrador General  | Administrador | —                          | [ ACTIVO ]     |
|  supervisor| Sup. Carlos Gutiérrez  | Supervisor    | —                          | [ ACTIVO ]     |
|  franco2   | Franco Operador        | Operador      | 1 - Reconexión             | [ ACTIVO ]     |
|  carlos    | Carlos Cuadrilla       | Operador      | 2 - Maestro alcantarillado | [ ACTIVO ]     |
|  eduardo   | Eduardo Redes          | Operador      | 3 - Agua Potable           | [ ACTIVO ]     |
+---------------------------------------------------------------------------------------------------+
```

### 8.1. Creación y Edición de Usuarios
Al dar de alta un usuario (`POST /administrador/usuarios/crear`):
1. **Nombre de Usuario y Contraseña:** Credenciales seguras para inicio de sesión.
2. **Rol del Sistema:**
   - **Administrador:** Control total sobre todos los módulos, gestión de usuarios, roles y seguridad.
   - **Supervisor:** Acceso completo al Dashboard, Supervisión de trabajos, Bandeja de no concluidos y Auditoría de Reportes.
   - **Operador:** Acceso restringido exclusivamente a su bandeja de trabajos de terreno y su historial personal.
3. **Especialidad Técnica (Mandatoria para Operadores):**
   - Determina qué API externa y qué tipo de órdenes consumirá el usuario:
     - `1: Reconexión`
     - `2: Maestro de alcantarillado`
     - `3: Agua Potable`
4. **Estado (Activo / Inactivo):** Permite suspender temporalmente a un funcionario sin borrar su historial ni sus auditorías pasadas.

### 8.2. Matriz de Permisos Granulares (RBAC)
En `/seguridad/permisos`, los permisos se encuentran segmentados por capacidades operativas:

| Módulo | Clave de Permiso | Descripción Operativa |
|---|---|---|
| **Reportes** | `reportes.ver` | Visualizar Dashboard, Reportes de WhatsApp y App Móvil |
| **Reportes** | `reportes.exportar` | Descargar reportes consolidados en formato CSV/Excel |
| **Trabajos** | `trabajos.ver` | Ver órdenes pendientes, supervisión global y no concluidos |
| **Trabajos** | `trabajos.concluir` | Ejecutar el cierre formal de trabajos (`PUT` a API externa) |
| **Usuarios** | `usuarios.ver` | Consultar la lista de funcionarios de la cooperativa |
| **Usuarios** | `usuarios.crear` / `editar` | Dar de alta y modificar cuentas de usuario |
| **Usuarios** | `usuarios.estado` | Activar o suspender cuentas de usuario |
| **Seguridad**| `roles.ver` / `crear` / `permisos` | Administrar los roles y la matriz RBAC del sistema |

---

## 9. Configuración de Infraestructura, Integración M2M y Mantenimiento

### 9.1. Ingesta Automática de Consultas (M2M REST API)
Los sistemas externos (Chatbot WhatsApp y App Móvil) reportan sus interacciones consumiendo el endpoint:
- **Método y URL:** `POST http://chatbot.cosmol.com.bo:8081/api/consultas`
- **Cabecera Requerida:** `X-Reportes-Token: <REPORTES_API_TOKEN>`
- **Estructura del Payload JSON:**
  ```json
  {
    "id_tipo_consulta": 1,
    "tipo_ubicacion": "APP_MOVIL",
    "cod_socio": 10425,
    "nombres": "Juan Pérez Aguilera",
    "telefono": "70012345",
    "datos_adicionales": {
      "evento": "LOGIN",
      "origen": "APP_MOVIL"
    }
  }
  ```
- **Mapeo Interno de Canales:**
  - `tipo_ubicacion = 'WHATSAPP'` ➔ Registra automáticamente bajo el usuario del sistema `chatbot_whatsapp`.
  - `tipo_ubicacion = 'APP_MOVIL'` ➔ Registra automáticamente bajo el usuario del sistema `app_movil`.

### 9.2. Variables de Entorno del Sistema (`.env`)
El archivo de configuración principal en el servidor (`c:\Proyectos\Cosmol_reportes\.env` o `/var/www/html/.env`) contiene los parámetros de conexión:

```env
# Entorno y Depuración
APP_ENV=production
APP_DEBUG=false
APP_URL=http://chatbot.cosmol.com.bo:8081

# Base de Datos Local PostgreSQL (Docker)
DB_HOST=db
DB_PORT=5432
DB_DATABASE=cosmol_reportes
DB_USERNAME=postgres
DB_PASSWORD=cosmol_secret

# Token Secreto para Ingesta M2M
REPORTES_API_TOKEN=c0sm0l_r3p0rt3s_s3cr3t_t0k3n_2026

# APIs Externas de Trabajos y Fotografías (Servidor Central COSMOL)
API_RECONEXIONES_URL=http://api.cosmol.com.bo
API_RECLAMOS_URL=http://api.cosmol.com.bo
API_FOTOS_URL=http://api.cosmol.com.bo
```

> [!CAUTION]
> En entornos Docker, la directiva `DB_HOST` debe ser siempre `db` (el nombre del servicio en el archivo `docker-compose.yml`), nunca `localhost`, ya que dentro del contenedor `localhost` hace referencia al propio contenedor de Apache/PHP y provocará fallas de conexión.

### 9.3. Comandos Útiles de Mantenimiento (Docker)
Si requiere verificar el estado o reiniciar los servicios en el servidor Linux:

```bash
# 1. Ver estado de los contenedores
sudo docker compose ps

# 2. Reiniciar los contenedores de forma segura
sudo docker compose restart

# 3. Ver los logs en vivo del sistema de reportes
sudo docker logs -f cosmol_reportes_app

# 4. Verificar conexión a la base de datos local
sudo docker exec -it cosmol_reportes_db psql -U postgres -d cosmol_reportes -c "\dt"
```

---
*COSMOL R.L. — Sistema de Visualización de Reportes y Gestión de Trabajos Técnicos.*
