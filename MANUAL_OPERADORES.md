# Manual de Usuario — Módulo de Operadores de Terreno
## Cooperativa de Servicios Públicos Montero R.L. (COSMOL)

---

> **Módulo:** Operaciones de Terreno y Conclusión de Trabajos Técnicos  
> **Versión del Sistema:** 2.0  
> **Audiencia:** Operadores de Cuadrilla, Técnicos de Reconexión, Maestros de Alcantarillado y Cuadrillas de Agua Potable  
> **Fecha de Publicación:** Noviembre 2026  

---

## Tabla de Contenidos
1. [Introducción y Objetivos](#1-introducción-y-objetivos)
2. [Acceso al Sistema y Reconocimiento de Especialidad](#2-acceso-al-sistema-y-reconocimiento-de-especialidad)
3. [Bandeja de Trabajos Pendientes](#3-bandeja-de-trabajos-pendientes)
4. [Inspección y Detalle de la Orden de Trabajo](#4-inspección-y-detalle-de-la-orden-de-trabajo)
5. [Módulo de Ubicación Geográfica y Navegación GPS](#5-módulo-de-ubicación-geográfica-y-navegación-gps)
6. [Inspección de Fotografía de Respaldo](#6-inspección-de-fotografía-de-respaldo)
7. [Protocolo de Conclusión de Trabajos (Paso a Paso)](#7-protocolo-de-conclusión-de-trabajos-paso-a-paso)
   - [Caso A: Trabajo Concluido Satisfactoriamente](#caso-a-trabajo-concluido-satisfactoriamente-concluido)
   - [Caso B: Trabajo No Concluido por Contingencia](#caso-b-trabajo-no-concluido-por-contingencia-no-concluido)
   - [Caso C: Trabajo No Procedente o Falsa Alarma](#caso-c-trabajo-no-procedente-o-falsa-alarma-no-procedente)
8. [Historial Personal de Trabajos Realizados](#8-historial-personal-de-trabajos-realizados)
9. [Preguntas Frecuentes y Buenas Prácticas en Terreno](#9-preguntas-frecuentes-y-buenas-prácticas-en-terreno)

---

## 1. Introducción y Objetivos

El **Módulo de Operadores** de la plataforma COSMOL Reportes ha sido diseñado específicamente para los técnicos que realizan labores operativas en las calles y domicilios de Montero.

### ¿Qué soluciona esta plataforma?
- **Cero Papel:** Reemplaza las tradicionales órdenes de trabajo impresas por una interfaz digital accesible desde cualquier teléfono inteligente o tablet con conexión a internet.
- **Atención en Tiempo Real:** Las solicitudes generadas por los socios a través del **Chatbot de WhatsApp** y la **App Móvil de COSMOL** ingresan de forma directa al sistema para su despacho y ejecución.
- **Control de Plazos (SLA 24 Horas):** Notifica visualmente el tiempo disponible para solucionar los reclamos y reconexiones antes del vencimiento del plazo regulatorio de 24 horas.
- **Constancia Digital Inmediata:** Al concluir el trabajo en la plataforma, la base de datos central de COSMOL se actualiza en el acto, regularizando el estado del socio en el sistema comercial e informándole sobre la reposición o solución del servicio.

---

## 2. Acceso al Sistema y Reconocimiento de Especialidad

### 2.1. Inicio de Sesión
1. Abra el navegador web de su teléfono (Google Chrome, Firefox o Safari) e ingrese a la dirección asignada por la cooperativa:
   ```text
   http://chatbot.cosmol.com.bo:8081/login
   ```
2. Ingrese su **Nombre de Usuario** y **Contraseña** asignados por la Administración.
3. Presione el botón **Iniciar Sesión**.

> [!TIP]
> Puede añadir la página a la pantalla de inicio de su teléfono celular (en Chrome: menú `⋮` > *Añadir a la pantalla de inicio*) para acceder como si fuera una aplicación nativa.

```
+-------------------------------------------------------------+
|                     COSMOL - Iniciar Sesión                 |
|                                                             |
|  Usuario:     [ franco2                                   ] |
|  Contraseña:  [ **********                                ] |
|                                                             |
|               [       INICIAR SESIÓN        ]               |
+-------------------------------------------------------------+
```

### 2.2. Reconocimiento Automático de Especialidad
Al iniciar sesión, el sistema identifica automáticamente el rol técnico de su usuario y lo dirige a la bandeja que le corresponde según su área de trabajo:

| ID | Especialidad Asignada | Tipo de Órdenes Asignadas | Endpoint y API Externa |
|:---:|---|---|---|
| **1** | **Reconexión** | Órdenes de reposición de agua cortada por mora | API de Reconexiones (`/reconexiones`) |
| **2** | **Maestro de alcantarillado** | Reclamos de rebalse, obstrucciones y tapas de alcantarilla (`id_tipo_reclamo = 3`) | API de Reclamos (`/reclamos`) |
| **3** | **Agua Potable** | Reclamos de fugas en red, baja presión o rotura de matrices (`id_tipo_reclamo = 2`) | API de Reclamos (`/reclamos`) |

> [!WARNING]
> Si al ingresar visualiza el mensaje **"Sin Especialidad Asignada — No tienes una especialidad asignada en el sistema"**, debe comunicarse de inmediato con su supervisor o el Administrador del sistema para que vincule su cuenta con la especialidad correcta.

---

## 3. Bandeja de Trabajos Pendientes

Al ingresar al módulo (`/operador/trabajos`), verá la lista de tareas que requieren su intervención en la ciudad.

```
+-----------------------------------------------------------------------------------------+
| Reconexiones Pendientes [ 12 ]                                  [ Mi Historial ] [ ↻ ] |
+-----------------------------------------------------------------------------------------+
|                                                                                         |
| +-------------------------------------------------------------------------------------+ |
| | ORDEN #4128                                                   [ PENDIENTE ] [ 18h ] | |
| | ----------------------------------------------------------------------------------- | |
| | Socio: Juan Pérez Aguilera (Cód: 10425)                                             | |
| | Tipo: Corte normal (Sin retiro de medidor)                                          | |
| | Ubicación: Calle Bolívar #142 (Zona 2 Ruta 24)                                      | |
| | Llegada: 20/11/2026 08:30                                                           | |
| |                                                                                     | |
| | [                           CONCLUIR TRABAJO                            ]           | |
| +-------------------------------------------------------------------------------------+ |
|                                                                                         |
+-----------------------------------------------------------------------------------------+
```

### 3.1. Elementos Clave de Cada Tarjeta de Trabajo
1. **Número de Orden (`#ID`):** Identificador unívoco del trabajo registrado en el servidor central.
2. **Badge de Estado:** 
   - `PENDIENTE` (amarillo): Orden activa que espera ser atendida en terreno.
3. **Plazo Regulatorio SLA (24 Horas):**
   - El sistema calcula el tiempo transcurrido desde que el socio solicitó el servicio.
   - Si quedan horas disponibles, muestra las horas restantes en tono neutro/azul (ej. `Quedan 18h`).
   - Si se superaron las 24 horas, el indicador cambia a **rojo** señalando retraso en la atención (ej. `Vencido hace 3h`).
4. **Datos del Socio:** Nombre completo y código de socio titular.
5. **Tipo de Trabajo:**
   - Para reconexiones: *Corte normal*, *Con retiro de medidor*, *Con material* u *Otros*.
   - Para reclamos: *Agua Potable* (fuga de agua) o *Alcantarillado* (rebalse/cámara).
6. **Ubicación Rápida:** Dirección y la combinación técnica **Zona y Ruta** (ej. `Zona 2 Ruta 24`) para facilitar la localización en el recorrido de la camioneta o motocicleta.
7. **Botón Principal [CONCLUIR TRABAJO]:** Permite abrir la orden completa para ver los mapas, fotos y llenar el formulario de cierre.

### 3.2. Botones de la Cabecera
- **Actualizar Lista:** Vuelve a consultar la base de datos externa para traer órdenes recién creadas o verificar si alguna ya fue atendida.
- **Ver Mi Historial:** Lo dirige al registro de todos los trabajos que usted ha cerrado exitosamente en el sistema.

---

## 4. Inspección y Detalle de la Orden de Trabajo

Al presionar sobre una tarjeta de trabajo, el sistema abre la ficha técnica detallada:

```
+--------------------------------------------------------------------+
| Reconexión #4128        [ PENDIENTE ] [ Quedan 18h ]   [ < Volver ] |
| Llegada de solicitud: 20/11/2026 08:30                             |
+--------------------------------------------------------------------+
| [DATOS DE LA ORDEN]                 | [REGISTRAR CONCLUSIÓN]       |
| Socio: Juan Pérez Aguilera          | Estado del Trabajo:          |
| Código Socio: 10425                 | [ CONCLUIDO                v]|
| Tipo de Reconexión: Corte normal    |                              |
| Dirección: C. Bolívar #142          | Lecturación Medidor (m³):    |
| Zona y Ruta: Zona 2 Ruta 24         | [ 00482                    ] |
| Descripción Socio: Solicitud pagada |                              |
|                                     | Observación / Glosa Técnica: |
| [MAPA DE NAVEGACIÓN GPS]            | [ Servicio reconectado sin   |
| (-17.341250, -63.256840)            |   fugas. Medidor sellado.  ] |
| [ Abrir Google Maps ] [ Waze ]      |                              |
|                                     | [    CONCLUIR TRABAJO     ]  |
+--------------------------------------------------------------------+
```

La pantalla se organiza en dos columnas (o bloques verticales en teléfonos):
- **Bloque Izquierdo:** Información completa proporcionada por el socio y la cooperativa (datos, dirección, mapa satelital y fotos).
- **Bloque Derecho:** Formulario oficial para registrar el resultado de la visita técnica.

---

## 5. Módulo de Ubicación Geográfica y Navegación GPS

El sistema cuenta con un motor de geolocalización inteligente que distingue automáticamente dos tipos de ubicación:

### 5.1. Caso 1: El socio envió Coordenadas GPS (WhatsApp o App Móvil)
Si el socio compartió su ubicación en tiempo real mediante el teléfono móvil, el sistema detecta que son coordenadas válidas dentro del municipio de Montero:
1. Muestra las coordenadas exactas en formato decimal (ej. `-17.341250, -63.256840`).
2. Muestra un **mapa interactivo** embebido con el punto exacto de la vivienda.
3. Proporciona botones de acción inmediata para la cuadrilla:
   - **Abrir en Google Maps:** Inicia la navegación paso a paso con rutas para vehículos en Google Maps.
   - **Abrir en Waze:** Abre la ruta en Waze para evitar calles congestionadas o cerradas.
   - **Copiar Coordenadas:** Copia la latitud y longitud al portapapeles del teléfono para compartirlas por radio o WhatsApp con otro compañero de cuadrilla.

> [!NOTE]
> El sistema valida que las coordenadas se encuentren dentro del área de cobertura de Montero y zonas aledañas. Si un usuario envió accidentalmente una ubicación errónea de otra ciudad, el sistema lo alertará con una advertencia en pantalla.

### 5.2. Caso 2: El socio no envió GPS (Domicilio Registrado)
Si la solicitud no contiene coordenadas GPS (por ejemplo, consultas realizadas desde el teléfono fijo o sin permisos de geolocalización en el móvil):
1. El sistema señala claramente: `(Domicilio registrado)`.
2. Muestra la dirección alfanumérica registrada en el padrón de socios.
3. Resalta la **Zona y Ruta** oficial de la cooperativa (ej. `Zona 3 Ruta 12`), así como el código de unidad **U-Z-R** para guiar al técnico según la cartografía catastral de COSMOL.

---

## 6. Inspección de Fotografía de Respaldo

En los reclamos técnicos (especialmente en **Agua Potable** y **Alcantarillado**), los socios pueden adjuntar una fotografía del problema tomada con su celular al momento de registrar el reporte.

### Cómo visualizar la fotografía:
1. En la ficha de la orden, descienda hasta el panel **Fotografía del Reclamo**.
2. Podrá ver la vista previa de la imagen cargada por el socio (por ejemplo, fuga de agua en la acera, tubería rota o cámara de inspección colapsada).
3. **Ampliación:** Toque la fotografía para abrirla en una ventana modal a pantalla completa, permitiéndole hacer zoom para inspeccionar detalles antes de excavar o preparar repuestos.
4. Si el socio no adjuntó imagen, el sistema indicará: *"El socio no adjuntó fotografía en este reclamo"*.

---

## 7. Protocolo de Conclusión de Trabajos (Paso a Paso)

Una vez en el predio del socio y ejecutadas las labores, el operador debe registrar el resultado final. En el selector **Estado del Trabajo**, existen 3 opciones operativas:

---

### Caso A: Trabajo Concluido Satisfactoriamente (`CONCLUIDO`)

Se utiliza cuando la cuadrilla realizó con éxito la reposición de la llave o la reparación técnica del reclamo.

```
PASO A PASO:
1. Seleccione Estado: "Concluido / Reconectado" (o "CONCLUIDO (Solucionado)").
2. Si es Reconexión: Ingrese la Lecturación Física del Medidor (obligatorio, en m³).
3. Redacte la Observación / Glosa Técnica (mínimo 5 caracteres explicativos).
4. Presione el botón azul "Concluir Trabajo".
5. En la ventana modal de confirmación, verifique los datos.
6. Presione "Confirmar y Finalizar".
```

#### Requisitos Específicos según Especialidad:
- **Especialidad Reconexión:**
  - **Lecturación Física del Medidor (Obligatoria):** Debe anotar exactamente los números que marca el medidor en el momento de la reconexión (sin decimales rojos). Esto garantiza que no haya cobros indebidos posteriores al socio.
  - **Glosa Técnica:** Indique las condiciones del medidor (ej. *"Se procedió a retirar el precinto de corte y abrir la llave de paso. Medidor sin fugas, queda con servicio activo"*).
- **Especialidades Agua Potable y Alcantarillado:**
  - **Informe Técnico / Observación de Campo:** Detalle los trabajos ejecutados y accesorios reemplazados (ej. *"Se cambió unión de 3/4 por rotura en vereda. Presión normalizada, terreno compactado"* o *"Se procedió a desobstruir acometida domiciliaria con varilla flexible. Flujo normalizado"*).

---

### Caso B: Trabajo No Concluido por Contingencia (`NO CONCLUIDO`)

Se utiliza cuando la cuadrilla acudió a la dirección pero **un factor ajeno o impedimento físico impidió realizar el trabajo**.

#### Motivos habituales:
- Domicilio cerrado con candado y medidor dentro del predio privado.
- Presencia de perros agresivos sin resguardo de los propietarios.
- Socio ausente y falta de acceso al punto de corte/inspección.
- Excavación civil de terceros o pavimentación que cubre la tubería.

#### Procedimiento en la plataforma:
1. En el selector **Estado del Trabajo**, elija: **No Concluido / Pendiente de atención**.
2. **El campo de lecturación se ocultará automáticamente** (ya que no fue posible acceder al medidor).
3. En la **Glosa Técnica**, describa de forma clara y detallada el motivo del impedimento.
   *Ejemplo:* *"Se visitó el predio a las 10:15 am. Portón con candado, nadie atiende al llamado. Medidor no visible desde la acera. Se deja aviso de visita."*
4. Presione **Concluir Trabajo** y confirme en la ventana emergente.

> [!IMPORTANT]
> **¿Qué ocurre internamente?**  
> El sistema guarda el informe en la base de datos de contingencias (`trabajo_seguimiento`) con su nombre de usuario y fecha exacta. La orden **desaparece de su lista de pendientes** para que no entorpezca su jornada, y pasa automáticamente a la bandeja de **Trabajos No Concluidos** del Supervisor y Administrador para su reprogramación o contacto telefónico con el socio.

---

### Caso C: Trabajo No Procedente o Falsa Alarma (`NO PROCEDENTE`)

Se utiliza cuando la orden no corresponde a un trabajo real o ya fue solucionada previamente.

#### Motivos habituales:
- El socio solicitó reconexión pero su servicio ya se encontraba activo.
- Reclamo de fuga en predio privado (responsabilidad interna del socio).
- Reclamo duplicado ingresado dos veces por diferentes familiares.
- Dirección inexistente tras verificación exhaustiva con vecinos.

#### Procedimiento en la plataforma:
1. En el selector de estado, elija: **No Procedente / Falsa alarma**.
2. En la **Glosa Técnica**, justifique técnicamente por qué no procede la orden.
   *Ejemplo:* *"Inspección en sitio: la fuga se encuentra dentro de la cocina del domicilio (instalación interna particular). Se orienta al socio que debe contratar plomero particular. No afecta red de COSMOL."*
3. Presione **Concluir Trabajo** y confirme en la ventana emergente.

---

### 7.1. Ventana de Confirmación "Anti-Toques Accidentales"

Para evitar que el operador presione el botón de finalización por error mientras manipula el teléfono con guantes o en movimiento, la plataforma despliega una **ventana modal de seguridad**:

```
+-----------------------------------------------------------+
| [!] ¿Confirmar Conclusión de Trabajo?                 [X] |
+-----------------------------------------------------------+
| Verifique los datos ingresados antes de enviar al sistema:|
|                                                           |
| Orden:        #4128                                       |
| Socio:        Juan Pérez Aguilera                         |
| Estado:       CONCLUIDO                                   |
| Lecturación:  00482 m³                                    |
| Observación:  "Servicio reconectado sin fugas..."         |
|                                                           |
| [!] Esta acción registrará la conclusión de la orden de   |
|     forma definitiva en el servidor de COSMOL.            |
|                                                           |
| [ Cancelar / Modificar ]         [ Confirmar y Finalizar ]|
+-----------------------------------------------------------+
```

1. Revise que la lecturación y el estado sean los correctos.
2. Si nota un error, presione **Cancelar / Modificar** para corregirlo.
3. Si todo está correcto, presione **Confirmar y Finalizar**. El sistema enviará la petición al servidor central y mostrará un mensaje verde de confirmación: `"Trabajo concluido correctamente"`.

---

## 8. Historial Personal de Trabajos Realizados

Para revisar las tareas que usted ha concluido durante el turno o días anteriores:
1. Diríjase a la parte superior de la bandeja de trabajos y presione **Ver Mi Historial** (o acceda a `/operador/historial`).
2. Podrá visualizar la lista de todas las reconexiones o reclamos cerrados exclusivamente por su usuario.
3. Cada registro muestra:
   - Número de Orden y Código del Socio.
   - Fecha y hora exacta en la que usted registró la conclusión.
   - Lecturación ingresada (en reconexiones).
   - Glosa técnica completa guardada como respaldo.

> [!TIP]
> Este historial le sirve como constancia y respaldo técnico personal ante cualquier auditoría o consulta de su supervisor sobre las cuadrillas de turno.

---

## 9. Preguntas Frecuentes y Buenas Prácticas en Terreno

### ¿Qué hago si me quedo sin señal o megas en terreno?
Si se encuentra en una zona con baja cobertura móvil, ejecute el trabajo físico normalmente y anote la lectura y glosa en un borrador. En cuanto recupere señal 4G o Wi-Fi, abra la orden en el teléfono e ingrese los datos para que el sistema central se actualice.

### ¿Puedo modificar un trabajo después de haberlo concluido?
Una vez confirmado un trabajo como `CONCLUIDO` en la API externa, la orden queda cerrada de forma definitiva para resguardar la seguridad del sistema comercial. Si cometió una equivocación grave en la lectura, avise de inmediato a su **Supervisor** o **Administrador**, quienes tienen acceso al módulo de supervisión para regularizar la orden.

### ¿Por qué es importante registrar la lectura real del medidor?
La lecturación ingresada por el técnico de reconexión sirve como punto de partida para la próxima facturación mensual del socio. Una lectura incorrecta generará reclamos de cobro indebido o inconsistencias en los balances hídricos de la cooperativa.

### ¿Cómo cerrar la sesión de forma segura al finalizar el turno?
Toque su nombre de usuario en la esquina superior derecha de la barra de navegación y presione **Cerrar Sesión** (`/logout`). Esto protege su cuenta e impide que otra persona registre trabajos a su nombre.

---
*COSMOL R.L. — Sistema de Visualización de Reportes y Gestión de Trabajos Técnicos.*
