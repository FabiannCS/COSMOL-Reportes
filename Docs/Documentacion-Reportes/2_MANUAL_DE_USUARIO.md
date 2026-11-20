# Manual de Usuario y Operaciones — Sistema COSMOL Reportes
## Guía Oficial de Uso para Operadores de Terreno, Supervisores y Administradores

> **Institución:** Cooperativa de Servicios Públicos Montero "COSMOL" R.L.  
> **Sistema:** COSMOL Reportes  
> **Versión del Manual:** 2.0.0 (Producción)  
> **Destinatarios:** Cuadrillas operativas de terreno, Jefatura Técnica, Supervisores de Servicios y Administradores del Sistema.  
> **Formato:** Guía paso a paso con tablas operativas, cajas de proceso y semáforos de control.

---

## Índice del Manual

1. [Módulo 1: Acceso, Navegación y Perfil](#1-módulo-1-acceso-navegación-y-perfil)
   - 1.1 [Inicio de Sesión y Redirección Inteligente](#11-inicio-de-sesión-y-redirección-inteligente)
   - 1.2 [Gestión de Perfil y Cierre de Sesión](#12-gestión-de-perfil-y-cierre-de-sesión)
2. [Módulo 2: Manual del Operador de Terreno](#2-módulo-2-manual-del-operador-de-terreno)
   - 2.1 [Especialidades Técnicas y Enrutamiento Automático](#21-especialidades-técnicas-y-enrutamiento-automático)
   - 2.2 [Bandeja de Trabajos Pendientes y Semáforo de 24 Horas](#22-bandeja-de-trabajos-pendientes-y-semáforo-de-24-horas)
   - 2.3 [Ficha de Detalle: Datos Técnicos, Fotos y Navegación GPS](#23-ficha-de-detalle-datos-técnicos-fotos-y-navegación-gps)
   - 2.4 [Procedimiento A: Conclusión Exitosa del Trabajo](#24-procedimiento-a-conclusión-exitosa-del-trabajo)
   - 2.5 [Procedimiento B: Registro de Contingencias (No Concluido / No Procedente)](#25-procedimiento-b-registro-de-contingencias-no-concluido--no-procedente)
   - 2.6 [Historial de Trabajos Atendidos](#26-historial-de-trabajos-atendidos)
3. [Módulo 3: Manual del Supervisor y Administrador](#3-módulo-3-manual-del-supervisor-y-administrador)
   - 3.1 [Interpretación del Tablero de Control (Dashboard)](#31-interpretación-del-tablero-de-control-dashboard)
   - 3.2 [Supervisión de Trabajos en Vivo](#32-supervisión-de-trabajos-en-vivo)
   - 3.3 [Bandeja de Contingencias (Trabajos No Concluidos)](#33-bandeja-de-contingencias-trabajos-no-concluidos)
   - 3.4 [Gestión de Personal y Control de Acceso (RBAC)](#34-gestión-de-personal-y-control-de-acceso-rbac)
   - 3.5 [Auditoría de Canales Digitales y Exportación a Excel](#35-auditoría-de-canales-digitales-y-exportación-a-excel)

---

## 1. Módulo 1: Acceso, Navegación y Perfil

### 1.1 Inicio de Sesión y Redirección Inteligente

Para acceder a la plataforma, el usuario debe ingresar al navegador web corporativo en la dirección asignada (ejemplo: `http://servidor-reportes:8080/login`).

```text
┌────────────────────────────────────────────────────────┐
│                   PANTALLA DE ACCESO                   │
│   Usuario:    [ nombre_usuario                      ]  │
│   Contraseña: [ ••••••••••••                        ]  │
│               [   BOTÓN: INICIAR SESIÓN   ]            │
└───────────────────────────┬────────────────────────────┘
                            │
              ¿Cuál es el rol del usuario?
              ┌─────────────┴─────────────┐
              ▼                           ▼
    [ Rol: Operador ]           [ Rol: Administrador/Supervisor ]
              │                           │
              ▼                           ▼
 Redirección inmediata a:    Redirección inmediata a:
   /operador/trabajos                 /dashboard
```

> [!NOTE]
> **Redirección de Seguridad:** El sistema detecta el rol del usuario en la base de datos. Si un usuario con rol `Operador` intenta acceder manualmente al Dashboard o a las vistas administrativas, el sistema lo reconduce de forma automática a su módulo operativo (`/operador/trabajos`).

### 1.2 Gestión de Perfil y Cierre de Sesión

1. **Consulta de Perfil (`/perfil`):**  
   Haciendo clic en el nombre de usuario (esquina superior derecha de la barra de navegación), el colaborador puede visualizar:
   - Nombre de usuario y rol activo.
   - Especialidad técnica asignada (en caso de ser Operador).
   - Fecha de creación de la cuenta.
2. **Cierre de Sesión (`/logout`):**  
   Al presionar el botón rojo **"Cerrar Sesión"**, el sistema destruye la sesión activa y elimina las cookies criptográficas, requiriendo nuevas credenciales para volver a operar.

---

## 2. Módulo 2: Manual del Operador de Terreno

El módulo del Operador está diseñado para cuadrillas que trabajan con teléfonos inteligentes, tablets o terminales en terreno.

### 2.1 Especialidades Técnicas y Enrutamiento Automático

Cada operador cuenta con una **Especialidad Técnica** asignada por el Administrador. Al ingresar al sistema, este filtra de forma automática las órdenes pendientes correspondientes:

| Especialidad | Tipo de Trabajos Asignados | Origen de Datos |
|---|---|---|
| **1. Reconexión** | Rehabilitación de servicio de agua tras regularización de pago. | API Central `/reconexiones?estado=PENDIENTE` |
| **2. Maestro de Alcantarillado** | Reclamos de alcantarillado sanitario (rebalses de cámaras, obstrucción de colector). | API Central `/reclamos?estado=PENDIENTE` (Filtro: Tipo 3) |
| **3. Agua Potable** | Reclamos de red de agua potable (fugas de matriz, rotura de acometidas, baja presión). | API Central `/reclamos?estado=PENDIENTE` (Filtro: Tipo 2) |

> [!IMPORTANT]
> Si al ingresar visualiza la pantalla **"Sin Especialidad Asignada"**, debe comunicarse de inmediato con su supervisor o el administrador del sistema para que configure su especialidad en el panel de usuarios.

---

### 2.2 Bandeja de Trabajos Pendientes y Semáforo de 24 Horas

En la pantalla **"Mis Trabajos"** (`/operador/trabajos`), el operador observa una cuadrícula de tarjetas de trabajo con los datos esenciales de cada orden:

```text
┌────────────────────────────────────────────────────────┐
│ TARJETA DE TRABAJO #1042 — RECONEXIÓN                  │
│ Socio: 23807 - CARLOS MENDOZA SUAREZ                   │
│ Dirección: B/ San José, Calle 3 #142                   │
│ Fecha Solicitud: 20/11/2026 09:15                      │
│ ┌────────────────────────────────────────────────────┐ │
│ │  [!] SEMÁFORO SLA: Quedan 14h 45m (A TIEMPO)       │ │
│ └────────────────────────────────────────────────────┘ │
│                  [ VER DETALLE Y ATENDER ]             │
└────────────────────────────────────────────────────────┘
```

#### Semáforo de Plazo Regulatorio (SLA 24 Horas)
Cada orden de trabajo cuenta con una cuenta regresiva estricta de 24 horas desde que fue registrada por el socio:

| Estado Visual de la Insignia | Condición de Tiempo | Acción Requerida |
|---|---|---|
| **Verde (`A tiempo`)** | Quedan 6 horas o más para cumplir el plazo. | Atención normal de la cuadrilla según ruta planificada. |
| **Amarillo (`Por vencer`)** | Quedan menos de 6 horas para el vencimiento. | **Prioridad alta:** Desplazamiento urgente de la cuadrilla. |
| **Rojo (`Vencido`)** | El plazo de 24 horas ha expirado. | **Urgencia crítica:** Atención inmediata e informe al supervisor. |

---

### 2.3 Ficha de Detalle: Datos Técnicos, Fotos y Navegación GPS

Al presionar el botón **"Ver Detalle y Atender"**, el operador ingresa a la ficha técnica completa del trabajo (`/operador/detalle?id={ID}`), la cual incluye:

1. **Datos del Socio:** Código fijo, nombre completo, teléfono de contacto y dirección del predio.
2. **Fotografía de Evidencia:**  
   - En **Reconexiones:** Foto del medidor o boleta de pago subida por el socio.
   - En **Reclamos:** Foto del problema (fuga o desborde) enviada a través de WhatsApp o la App Móvil.  
   *Al pulsar sobre la imagen, se abre un visor ampliado para examinar fugas o lecturas.*
3. **Navegación GPS Asistida:**  
   - El sistema valida las coordenadas registradas.
   - Al pulsar el botón azul **"Abrir en Google Maps"**, el teléfono abre la aplicación de mapas con la ruta óptima de navegación hacia el predio del socio. Si el socio no proporcionó GPS válido, el sistema traza la ruta utilizando la dirección textual.

---

### 2.4 Procedimiento A: Conclusión Exitosa del Trabajo

Cuando la cuadrilla soluciona satisfactoriamente el trabajo en campo:

```text
[ 1. Ejecutar arreglo en terreno ] ➔ [ 2. Registrar lectura / glosa ] ➔ [ 3. Enviar a Servidor Central ]
```

#### Paso a paso según especialidad:

* **Para Especialidad Reconexión:**
  1. En el formulario de cierre, seleccione el estado **`CONCLUIDO`**.
  2. Ingrese obligatoriamente la **Lectura Actual del Medidor** (número entero marcado en el hidrómetro al momento de rehabilitar el paso de agua).
  3. Ingrese una **Glosa Explicativa** (ejemplo: *"Se retira tapón de seguridad, se verifica presión normal y precinto colocado"*).
  4. Presione el botón **"Guardar y Concluir Trabajo"**.
  5. El sistema enviará la petición `PUT /reconexiones/{id}` al servidor central de COSMOL y el trabajo se marcará como concluido.

* **Para Especialidad Reclamos (Alcantarillado o Agua Potable):**
  1. Seleccione el estado **`CONCLUIDO`**.
  2. Ingrese la **Observación Técnica de Conclusión** (ejemplo: *"Se desobstruye acometida de alcantarillado con varilla; flujo restituido"* o *"Se repara rotura en tubería PVC 1/2 pulgada"*).
  3. Presione **"Guardar y Concluir Trabajo"**.
  4. El sistema notificará al servidor central SAI y el ticket quedará cerrado.

---

### 2.5 Procedimiento B: Registro de Contingencias (No Concluido / No Procedente)

Si la cuadrilla acude al predio pero **no es posible realizar el trabajo**, NUNCA debe marcarse como concluido falsamente. Debe usarse el protocolo de contingencia:

```text
┌────────────────────────────────────────────────────────┐
│             SELECCIÓN DE ESTADO DE CONTINGENCIA        │
│                                                        │
│  ( ) CONCLUIDO (Trabajo realizado)                     │
│  (•) NO CONCLUIDO (Hubo impedimento para ejecutar)     │
│  ( ) NO PROCEDENTE (Falsa alarma o no corresponde)     │
│                                                        │
│  Glosa de Justificación (Obligatoria):                 │
│  [ Portón cerrado con candado, perro bravo en patio.  ]│
│  [ Se llamó al número del socio pero no contesta.     ]│
│                                                        │
│             [ REGISTRAR CONTINGENCIA LOCAL ]           │
└────────────────────────────────────────────────────────┘
```

#### Motivos habituales para cada estado:
- **`NO CONCLUIDO`:** Predio cerrado, propietario ausente, presencia de animales peligrosos, fuga interna dentro de la vivienda (responsabilidad del socio), lluvia torrencial.
- **`NO PROCEDENTE`:** Falsa alarma, el socio reportó sin tener corte, la dirección no existe tras verificación exhaustiva.

> [!NOTE]
> **Efecto Inmediato:** Al guardar una contingencia, el sistema **no envía la orden al servidor central** para evitar corrupciones de estado. El registro se almacena en la tabla local `trabajo_seguimiento`, se remueve de la bandeja del operador y se eleva a la bandeja de supervisión administrativa para su seguimiento.

---

### 2.6 Historial de Trabajos Atendidos

En el menú lateral, la opción **"Historial"** (`/operador/historial`) permite a cada operador revisar todos los trabajos que ha concluido en el turno o fechas anteriores, sirviendo como respaldo personal ante cualquier reclamo o auditoría técnica.

---

## 3. Módulo 3: Manual del Supervisor y Administrador

Este módulo está reservado para jefaturas técnicas, coordinadores de servicio y administradores de sistemas.

### 3.1 Interpretación del Tablero de Control (Dashboard)

El Dashboard (`/dashboard`) proporciona la visión panorámica de la cooperativa en tiempo real:

```text
┌────────────────────────────────────────────────────────────────────────┐
│                        TARJETAS KPI PRINCIPALES                        │
│ ┌──────────────────┐ ┌──────────────────┐ ┌──────────────────────────┐ │
│ │ PENDIENTES TOTAL │ │ CONCLUIDOS TOTAL │ │ TASA DE RESOLUCIÓN (%)   │ │
│ │       18         │ │       142        │ │         88.7%            │ │
│ └──────────────────┘ └──────────────────┘ └──────────────────────────┘ │
│ ┌───────────────────────────────────────┐ ┌──────────────────────────┐ │
│ │ CONSULTAS CHATBOT: 1.450              │ │ CONSULTAS APP: 890       │ │
│ └───────────────────────────────────────┘ └──────────────────────────┘ │
└────────────────────────────────────────────────────────────────────────┘
```

#### Componentes clave del Dashboard:
1. **Filtro Temporal Dinámico:** Selector en la barra superior que permite filtrar los indicadores por: *Hoy*, *Últimos 7 días*, *Últimos 30 días*, *Mes actual* o *Rango personalizado*.
2. **Gráfico de Tendencia Diaria:** Línea temporal que compara la demanda de atención ciudadana entre el **Chatbot de WhatsApp** (canal masivo) y la **App Móvil de Socios**.
3. **Distribución Operativa:** Gráfico de dona con la cantidad de operadores asignados por especialidad.

---

### 3.2 Supervisión de Trabajos en Vivo

En la sección **"Trabajos en Vivo"** (`/administrador/trabajos`), el supervisor monitorea las órdenes activas en el terreno:

- **Doble Tabla Apilada:**
  - **Tabla 1:** Reconexiones de Agua Pendientes.
  - **Tabla 2:** Reclamos Pendientes (con insignias diferenciadas en azul para Agua Potable y marrón/ámbar para Alcantarillado).
- **Semáforo Centralizado:** Monitoreo visual de cuántas órdenes se encuentran en riesgo de superar el plazo de 24 horas.
- **Modo Inspección:** El supervisor puede pulsar **"Ver Detalle"** en cualquier orden para auditar la información, fotos y coordenadas GPS en **modo solo lectura** (sin riesgo de cerrar la orden por error).

---

### 3.3 Bandeja de Contingencias (Trabajos No Concluidos)

En la ruta `/administrador/trabajos-no-concluidos`, el supervisor gestiona los trabajos que los operadores no pudieron completar en campo:

```text
┌────────────────────────────────────────────────────────────────────────┐
│ BANDEJA DE TRABAJOS NO CONCLUIDOS Y CONTINGENCIAS                      │
├───────┬────────────┬──────────────────┬─────────────────┬──────────────┤
│ ID    │ Tipo       │ Operador         │ Estado Interno  │ Glosa        │
├───────┼────────────┼──────────────────┼─────────────────┼──────────────┤
│ #1042 │ Reconexión │ juan_operador    │ NO CONCLUIDO    │ Portón con   │
│       │            │                  │                 │ candado      │
├───────┼────────────┼──────────────────┼─────────────────┼──────────────┤
│ #582  │ Reclamo    │ mario_alcant     │ NO PROCEDENTE   │ Falsa alarma │
└───────┴────────────┴──────────────────┴─────────────────┴──────────────┘
```

#### Protocolo de Actuación para el Supervisor:
1. Leer la glosa técnica ingresada por el operador.
2. Si fue **NO CONCLUIDO** por portón cerrado: contactar al socio por teléfono para coordinar el acceso y reasignar la orden a una cuadrilla.
3. Si el trabajo se atiende posteriormente y se concluye con éxito, el sistema limpia de forma automática el registro de contingencia de esta bandeja.

---

### 3.4 Gestión de Personal y Control de Acceso (RBAC)

Ubicada en `/administrador/usuarios`, esta pantalla permite la administración del recurso humano técnico y administrativo:

```text
[ + REGISTRAR NUEVO USUARIO ]
```

#### Pasos para Crear un Colaborador:
1. Presione el botón **"Nuevo Usuario"** para abrir el modal.
2. Complete los campos requeridos:
   - **Nombre Completo:** Identificación del funcionario.
   - **Nombre de Usuario (Username):** Identificador de acceso al sistema (único).
   - **Contraseña Inicial:** Clave de primer acceso.
   - **Rol en el Sistema:**
     - `Administrador`: Acceso absoluto y configuración.
     - `Supervisor`: Supervisión técnica, contingencias y reportes.
     - `Operador`: Ejecución en terreno.
   - **Especialidad:** *(Obligatorio si el rol es Operador)* Seleccionar entre Reconexión, Maestro de Alcantarillado o Agua Potable.
3. Presione **"Guardar Usuario"**.

#### Control de Estados y Bloqueos de Seguridad:
- **Activar / Desactivar:** Permite revocar el acceso a un colaborador temporal o definitivamente con un solo clic.
- **Protección Anti-Bloqueo:** El sistema prohíbe que el administrador en sesión desactive su propia cuenta, previniendo bloqueos accidentales de administración.

---

### 3.5 Auditoría de Canales Digitales y Exportación a Excel

COSMOL Reportes cuenta con dos submódulos de auditoría ciudadana:

#### A. Auditoría del Chatbot de WhatsApp (`/reportes/chatbot`)
- Permite alternar entre dos modos de vista:
  - **Modo Socios:** Agrupa las consultas por socio único, resumiendo cuántas veces interactuó y qué servicios solicitó.
  - **Modo Acciones:** Lista cronológica detallada de cada evento recibido desde WhatsApp.
- **Filtros Disponibles:** Rango de fechas (desde/hasta), tipo de consulta (Deuda, Reclamo, Reconexión, Ubicación, Asesor humano) y buscador por código de socio o nombre.

#### B. Auditoría de la App Móvil de Socios (`/reportes/app-movil`)
- Monitorea los 4 eventos de alto impacto registrados desde la aplicación móvil:
  1. *Autenticación / Acceso* (Inicios de sesión).
  2. *Solicitud de Reconexión* (Trámites solicitados desde la app).
  3. *Descarga de Factura PDF* (Emisión de duplicados digitales).
  4. *Pago Multipago* (Redirecciones efectivas a la pasarela de pago).

#### C. Descarga y Compatibilidad con Microsoft Excel
En cualquiera de los dos reportes, el botón verde **"Exportar CSV"** genera de inmediato la descarga de los datos filtrados:

> [!TIP]
> **Compatibilidad Garantizada con Excel:** El archivo CSV generado por COSMOL Reportes incluye la cabecera binaria **UTF-8 BOM** (`\xEF\xBB\xBF`). Esto garantiza que caracteres especiales del español (como tildes, la letra "ñ" y acentos) se abran correctamente en Microsoft Excel sin símbolos extraños ni necesidad de asistentes de importación.
