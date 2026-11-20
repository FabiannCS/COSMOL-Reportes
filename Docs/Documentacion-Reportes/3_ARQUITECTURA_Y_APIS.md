# Arquitectura de Integraciones y Catálogo de APIs — COSMOL Reportes
## Especificación de Contratos de Datos, Endpoints REST y Diagramas de Flujo

> **Institución:** Cooperativa de Servicios Públicos Montero "COSMOL" R.L.  
> **Sistema:** COSMOL Reportes  
> **Versión:** 2.0.0 (Producción)  
> **Clasificación:** Documento Técnico de Arquitectura y Especificación de Interfaces  
> **Estado:** Implementado y Validado

---

## Índice del Documento

1. [Topología General del Ecosistema de Datos](#1-topología-general-del-ecosistema-de-datos)
2. [APIs Externas Consumidas (Sistema Central SAI)](#2-apis-externas-consumidas-sistema-central-sai)
   - 2.1 [Configuración Base y Cliente Http](#21-configuración-base-y-cliente-http)
   - 2.2 [Módulo de Reconexiones (GET y PUT)](#22-módulo-de-reconexiones-get-y-put)
   - 2.3 [Módulo de Reclamos Técnicos (GET y PUT)](#23-módulo-de-reclamos-técnicos-get-y-put)
   - 2.4 [Mecanismo Concurrente Multi-cURL](#24-mecanismo-concurrente-multi-curl)
3. [API Propia de Ingesta M2M (`POST /api/consultas`)](#3-api-propia-de-ingesta-m2m-post-apiconsultas)
   - 3.1 [Seguridad y Blindaje Perimetral](#31-seguridad-y-blindaje-perimetral)
   - 3.2 [Catálogo Oficial de Tipos de Consulta](#32-catálogo-oficial-de-tipos-de-consulta)
   - 3.3 [Especificación del Contrato JSON (Request / Response)](#33-especificación-del-contrato-json-request--response)
   - 3.4 [Matriz de Códigos de Estado HTTP](#34-matriz-de-códigos-de-estado-http)
4. [Diagramas de Flujo y Ciclos de Vida](#4-diagramas-de-flujo-y-ciclos-de-vida)
   - 4.1 [Ciclo de Vida del Trabajo Técnico en Terreno](#41-ciclo-de-vida-del-trabajo-técnico-en-terreno)
   - 4.2 [Pipeline de Ingesta Asíncrona de Auditoría](#42-pipeline-de-ingesta-asíncrona-de-auditoría)

---

## 1. Topología General del Ecosistema de Datos

COSMOL Reportes opera como el nodo de articulación entre los canales digitales de atención al socio, el sistema central comercial (SAI) y el personal operativo de cuadrillas:

```text
┌────────────────────────────────────────────────────────────────────────┐
│                        CANALES DIGITALES DEL SOCIO                     │
│  Chatbot WhatsApp (Meta Cloud API)       App Móvil (Flutter / FastAPI) │
└──────────────────┬─────────────────────────────────┬───────────────────┘
                   │                                 │
                   │ Envío de eventos en background  │
                   ▼                                 ▼
┌────────────────────────────────────────────────────────────────────────┐
│                    COSMOL REPORTES (SISTEMA CENTRAL)                   │
│  • Endpoint Ingesta: POST /api/consultas (Token X-Reportes-Token)      │
│  • Base de Datos Local (PostgreSQL):                                   │
│    - Tablas: usuario, rol, permiso, consulta, trabajo_seguimiento      │
│  • Frontend Web Server-Side: PHP 7.3 Apache + Bootstrap 5.3           │
└──────────────┬─────────────────────────────────────────┬───────────────┘
               │                                         │
               │ Consultas y Conclusiones en Tiempo Real │ Consulta de Fotos
               ▼                                         ▼
┌────────────────────────────────────────┐  ┌────────────────────────────┐
│ SERVIDOR CENTRAL SAI (COSMOL)          │  │ SERVIDOR MULTIMEDIA        │
│ • GET /reconexiones, GET /reclamos     │  │ Ficheros de evidencia      │
│ • PUT /reconexiones, PUT /reclamos     │  │ (Fotos de medidores/fugas) │
└────────────────────────────────────────┘  └────────────────────────────┘
```

---

## 2. APIs Externas Consumidas (Sistema Central SAI)

El sistema **no duplica trabajos de terreno en su base de datos local**. Consume en tiempo real los servicios web REST del sistema central SAI.

### 2.1 Configuración Base y Cliente Http

Las URLs base se configuran centralizadamente en `app/Config/api.php` mediante variables de entorno:

| Servicio | Variable de Entorno | Valor Predeterminado (Fallback) |
|---|---|---|
| **Reconexiones** | `API_RECONEXIONES_URL` | `http://api.cosmol.com.bo/api-consultas` |
| **Reclamos** | `API_RECLAMOS_URL` | `http://api.cosmol.com.bo/api-consultas` |
| **Fotografías** | `API_FOTOS_URL` | `https://chatbot.cosmol.com.bo` |

El cliente HTTP [`App\Services\ApiClient`](file:///c:/Users/Lenovo/Desktop/Cosmol_Reporte/app/Services/ApiClient.php) implementa cURL optimizado para PHP 7.3 con resolución forzada a IPv4 (`CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4`), compresión gzip automática y timeouts precisos (conexión: 3s, total: 6s).

---

### 2.2 Módulo de Reconexiones (GET y PUT)

#### A. Consulta de Reconexiones Pendientes
- **Método:** `GET`
- **Endpoint:** `/reconexiones?estado=PENDIENTE`
- **Estructura de Respuesta Exitosa:**
```json
{
  "estado": "exito",
  "datos": [
    {
      "id_reconexion": 1042,
      "codigo_socio": 23807,
      "nombre_socio": "CARLOS MENDOZA SUAREZ",
      "direccion": "B/ San José, Calle 3 #142",
      "telefono": "77606122",
      "fecha_registro": "2026-11-20 09:15:00",
      "estado": "PENDIENTE",
      "coordenadas_gps": "-17.3412,-63.2541",
      "foto_evidencia": "/uploads/reconexion_1042.jpg"
    }
  ]
}
```

#### B. Conclusión de Reconexión en Terreno
- **Método:** `PUT`
- **Endpoint:** `/reconexiones/{id_reconexion}`
- **Cabecera:** `Content-Type: application/json`
- **Cuerpo de la Petición (Payload):**
```json
{
  "usuario_reconexion": 14,
  "lectura_reconexion": 1284,
  "glosa": "[CONCLUIDO] Se retira tapón de corte, lectura verificada, precinto azul instalado."
}
```
*Donde `usuario_reconexion` es el ID local del operador en sesión, `lectura_reconexion` es el número entero del hidrómetro y `glosa` describe el trabajo efectuado.*

---

### 2.3 Módulo de Reclamos Técnicos (GET y PUT)

#### A. Consulta de Reclamos Pendientes
- **Método:** `GET`
- **Endpoint:** `/reclamos?estado=PENDIENTE`
- **Filtro en Memoria por Especialidad:**  
  La API retorna todos los reclamos pendientes. El sistema filtra en memoria según la especialidad del usuario:
  - **Maestro de Alcantarillado:** `id_tipo_reclamo === 3`
  - **Agua Potable:** `id_tipo_reclamo === 2`

#### B. Conclusión de Reclamo Técnico
- **Método:** `PUT`
- **Endpoint:** `/reclamos/{id_reclamo}`
- **Cabecera:** `Content-Type: application/json`
- **Cuerpo de la Petición (Payload):**
```json
{
  "usuario_conclucion": 8,
  "usuario_reclamo": 8,
  "glosa": "[CONCLUIDO] Se realiza desobstrucción de colector principal con varilla flexible. Flujo normal."
}
```

---

### 2.4 Mecanismo Concurrente Multi-cURL

Para garantizar que el **Dashboard** y las vistas de supervisión carguen de forma instantánea, el sistema utiliza el método `ApiClient::getMultiFromClients()` basado en `curl_multi`.

En lugar de consultar las APIs de forma secuencial (lo que sumaría de 4 a 8 segundos de espera), se ejecutan **4 peticiones en paralelo en una sola ronda de red**:

```text
               INICIO DE LA PETICIÓN EN EL DASHBOARD
                                 │
           ┌─────────────────────┼─────────────────────┐
           ▼                     ▼                     ▼
┌────────────────────┐ ┌────────────────────┐ ┌────────────────────┐
│  rec_pend (GET)    │ │  recl_pend (GET)   │ │   rec_con (GET)    │
│  Reconexiones      │ │  Reclamos          │ │   Reconexiones     │
│  Pendientes        │ │  Pendientes        │ │   Concluidas       │
└────────────────────┘ └────────────────────┘ └────────────────────┘
                                 │
                                 ▼
                     CONVERGENCIA SIMULTÁNEA
                 Tiempo total = Máximo (petición más lenta)
                 Promedio de respuesta: ~350 milisegundos
```

---

## 3. API Propia de Ingesta M2M (`POST /api/consultas`)

COSMOL Reportes expone un endpoint REST centralizado para la recepción de eventos de auditoría desde el Chatbot de WhatsApp y el backend de la App Móvil.

### 3.1 Seguridad y Blindaje Perimetral

1. **Autenticación por Token Secreto M2M:**  
   Requiere la cabecera `X-Reportes-Token: <REPORTES_API_TOKEN>`.  
   La validación utiliza la función `hash_equals()` de PHP para prevenir ataques basados en análisis de tiempo (*Timing Attacks*).
2. **Mitigación de DoS por Memoria:**  
   Verificación estricta de carga útil: si el cuerpo de la petición excede los **64 KB** (`strlen($rawBody) > 65536`), el sistema aborta de inmediato con código `413 Payload Too Large`.
3. **Restricción de Red Opcional (`API_RESTRICT_PRIVATE_NETWORK`):**  
   Si se activa en el archivo `.env`, valida que la IP de origen pertenezca a rangos locales/privados o a una lista blanca explícita (`API_ALLOWED_IPS`).
4. **Mapeo Determinístico de Identidades:**  
   Para preservar la integridad referencial en PostgreSQL:
   - Eventos con `tipo_ubicacion = 'WHATSAPP'` ➔ Se vinculan a `id_usuario = 2` (`chatbot_whatsapp`).
   - Eventos con `tipo_ubicacion = 'APP_MOVIL'` ➔ Se vinculan a `id_usuario = 3` (`app_movil`).

---

### 3.2 Catálogo Oficial de Tipos de Consulta

La tabla `tipo_consulta` en la base de datos local define los 12 eventos oficiales del ecosistema:

| ID | Nombre Oficial | Canal Emisor | Descripción del Evento |
|:---:|---|:---:|---|
| **1** | Autenticación / Acceso | Ambos | Socio valida su Código Fijo en WhatsApp o inicia sesión en la App. |
| **2** | Consulta de Deuda | Ambos | Solicitud de desglose de facturas pendientes y saldo total. |
| **3** | Historial de Consumo | Ambos | Consulta de consumo histórico en metros cúbicos ($m^3$). |
| **4** | Registro de Reclamo | Ambos | Ticket de emergencia por fuga de agua o desborde de alcantarillado. |
| **5** | Solicitud de Reconexión | Ambos | Registro de trámite de rehabilitación de servicio cortado. |
| **6** | Información de Oficinas | Chatbot | Consulta de horarios y ubicación geográfica de oficinas centrales. |
| **7** | Derivación a Agente | Chatbot | Solicitud de transferencia para atención con un operador humano. |
| **8** | Estado de Solicitudes | Ambos | Consulta del estado de avance de un reclamo o reconexión en curso. |
| **9** | Descarga de Factura PDF | App Móvil | Descarga o visualización de duplicado de factura con valor fiscal. |
| **10**| Pago: Multipago | App Móvil | Redirección hacia la pasarela web de cobranza Multipago. |
| **11**| Pago: Pago al Paso | App Móvil | Redirección hacia la pasarela Pago al Paso 24/7. |
| **12**| Pago: Código QR | Ambos | Generación o solicitud de cobro mediante Código QR interbancario. |

---

### 3.3 Especificación del Contrato JSON (Request / Response)

#### A. Petición Entrante (HTTP POST)
- **URL:** `http://servidor-reportes:8080/api/consultas`
- **Cabeceras Obligatorias:**
  - `Content-Type: application/json; charset=utf-8`
  - `X-Reportes-Token: cosmol_token_secreto_2026`
- **Ejemplo de Payload JSON (Request):**
```json
{
  "codigo_socio": 23807,
  "nombres": "CARLOS MENDOZA SUAREZ",
  "telefono": "77606122",
  "tipo_ubicacion": "APP_MOVIL",
  "id_tipo": 9
}
```

#### B. Respuesta Exitosa (HTTP 200 OK)
```json
{
  "status": "success",
  "message": "Consulta registrada correctamente",
  "id_consulta": 4821
}
```

#### C. Respuesta de Error de Validación (HTTP 400 Bad Request)
```json
{
  "status": "error",
  "message": "Campos obligatorios incompletos o inválidos: codigo_socio, nombres e id_tipo son requeridos"
}
```

---

### 3.4 Matriz de Códigos de Estado HTTP

| Código | Significado | Causa Habitual |
|:---:|---|---|
| **`200 OK`** | Ingesta exitosa | Evento validado y guardado en la tabla `consulta`. |
| **`400 Bad Request`** | Error en carga | JSON malformado o ausencia de campos obligatorios. |
| **`401 Unauthorized`** | No autorizado | Token en cabecera `X-Reportes-Token` inexistente o incorrecto. |
| **`403 Forbidden`** | Origen denegado | IP emisora no permitida (cuando `API_RESTRICT_PRIVATE_NETWORK=true`). |
| **`413 Payload Too Large`** | Carga excedida | Cuerpo de la petición supera los 64 KB permitidos. |
| **`500 Internal Error`** | Error de servidor | Falla de conexión con la base de datos local PostgreSQL. |

---

## 4. Diagramas de Flujo y Ciclos de Vida

### 4.1 Ciclo de Vida del Trabajo Técnico en Terreno

Representación del flujo completo desde que una orden nace en el sistema central hasta su conclusión o contingencia:

```text
┌────────────────────────────────────────────────────────────────────────┐
│ 1. INGRESO Y ASIGNACIÓN                                                │
│    El socio solicita reconexión o reporta reclamo.                     │
│    La orden se registra en el Servidor Central SAI (Estado: PENDIENTE).│
└───────────────────────────────────┬────────────────────────────────────┘
                                    │
                                    ▼
┌────────────────────────────────────────────────────────────────────────┐
│ 2. ENRUTAMIENTO EN COSMOL REPORTES                                     │
│    Operador inicia sesión con su especialidad técnica asignada:        │
│    • Reconexión ➔ Consume /reconexiones                                │
│    • Alcantarillado / Agua Potable ➔ Consume /reclamos (Filtro Tipo)   │
└───────────────────────────────────┬────────────────────────────────────┘
                                    │
                                    ▼
┌────────────────────────────────────────────────────────────────────────┐
│ 3. INSPECCIÓN Y NAVEGACIÓN EN TERRENO                                  │
│    Operador abre la ficha del trabajo, visualiza foto de evidencia     │
│    y navega hacia el predio pulsando el botón de Google Maps.          │
└───────────────────────────────────┬────────────────────────────────────┘
                                    │
                      ¿Pudo ejecutarse el trabajo?
                      ┌─────────────┴─────────────┐
                     SÍ                           NO
                      │                           │
                      ▼                           ▼
┌───────────────────────────────────┐ ┌──────────────────────────────────┐
│ 4A. CONCLUSIÓN EXITOSA            │ │ 4B. PROTOCOLO DE CONTINGENCIA    │
│ • Reconexión: Ingresa lectura     │ │ • Marca: NO CONCLUIDO o          │
│   obligatoria del medidor.        │ │   NO PROCEDENTE.                 │
│ • Reclamo: Ingresa glosa técnica. │ │ • Ingresa glosa justificativa.   │
│ • Envía PUT a API Central SAI.    │ │ • Se guarda en BD local          │
│ • Estado Central: CONCLUIDO.      │ │   (trabajo_seguimiento).         │
│ • Si existía contingencia local   │ │ • No toca la API Central.        │
│   previa, se elimina.             │ │ • Se eleva al Supervisor.        │
└───────────────────────────────────┘ └──────────────────────────────────┘
```

---

### 4.2 Pipeline de Ingesta Asíncrona de Auditoría

Flujo de eventos en segundo plano para no demorar la experiencia del socio:

```text
┌────────────────────────────────────────────────────────────────────────┐
│ ASOCIADO REALIZA ACCIÓN EN APP MÓVIL O WHATSAPP                        │
│ (Inicia sesión, consulta deuda, descarga PDF o realiza pago)           │
└───────────────────────────────────┬────────────────────────────────────┘
                                    │
                                    ▼
┌────────────────────────────────────────────────────────────────────────┐
│ BACKEND DEL CANAL (FastAPI en App Móvil / Webhook en Chatbot)          │
│ 1. Responde de inmediato al celular del socio (< 200 ms).              │
│ 2. Genera tarea en segundo plano (BackgroundTask no bloqueante).       │
└───────────────────────────────────┬────────────────────────────────────┘
                                    │
                                    │ HTTP POST /api/consultas
                                    │ Header: X-Reportes-Token
                                    ▼
┌────────────────────────────────────────────────────────────────────────┐
│ COSMOL REPORTES (ConsultaApiController)                                │
│ 1. Verifica token con hash_equals().                                   │
│ 2. Asigna id_usuario de sistema (2: Chatbot, 3: App Móvil).            │
│ 3. Inserta registro en tabla local `consulta`.                         │
└───────────────────────────────────┬────────────────────────────────────┘
                                    │
                                    ▼
┌────────────────────────────────────────────────────────────────────────┐
│ PANEL DE SUPERVISIÓN Y DASHBOARD                                       │
│ • Contadores actualizados al instante en tarjetas de métricas.         │
│ • Gráficas de tendencia y tablas de auditoría disponibles para CSV.    │
└────────────────────────────────────────────────────────────────────────┘
```
