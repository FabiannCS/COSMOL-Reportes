# Plan de Análisis y Limpieza de Archivos — COSMOL-Reportes

> **Ubicación:** `Docs/plan_limpieza_archivos.md`  
> **Fecha:** 16 de noviembre de 2026  
> **Objetivo:** Identificar, documentar y planificar la depuración de archivos innecesarios, código muerto, duplicados y desorganizaciones para optimizar el repositorio y evitar confusiones operativas.

---

## 1. Resumen Ejecutivo del Diagnóstico

Tras la auditoría integral de los 1,847 archivos del repositorio (excluyendo el directorio `vendor/` y librerías en `public/assets/vendor/`), se determinó que la arquitectura MVC y la lógica de negocio central son sólidas. No obstante, existen **6 categorías de archivos** que ensucian el proyecto o representan riesgos de desorden:

| # | Categoría | Archivos Afectados | Nivel de Riesgo | Acción Principal |
|---|---|:---:|:---:|---|
| **1** | Código Muerto / Huérfano | 1 | Nulo | Eliminar archivo |
| **2** | Assets Multimedia Duplicados | 2 | Nulo | Eliminar duplicados |
| **3** | Scripts de Prueba Temporales | 10 | Bajo | Eliminar o aislar (.gitignore) |
| **4** | Desorganización de Documentación | 4 | Nulo | Reubicar y renombrar |
| **5** | Contenedor Docker sin `.dockerignore` | 1 | Nulo / Mejora | Crear `.dockerignore` |
| **6** | Inconsistencia de Nomenclatura | 1 | Bajo | Normalizar a minúsculas |

---

## 2. Detalle Exhaustivo de Archivos Identificados

### 2.1. Código Muerto / Vista Huérfana
* **Archivo:** `app/Views/layouts/partials/stat_card.php`
* **Diagnóstico:** Plantilla preliminar genérica para métricas (37 líneas). Fue reemplazada por las implementaciones modulares de `app/Views/dashboard/partials/tarjetas_kpi.php` y `app/Views/reportes/partials/tarjetas_kpi.php`.
* **Impacto:** Ningún archivo del proyecto lo incluye (`include`/`require`).
* **Acción recomendada:** **Eliminar**.

---

### 2.2. Activos Multimedia Duplicados
* **Ubicación:** `public/assets/img/`
* **Diagnóstico:** Existen imágenes con el nombre original descargado de WhatsApp que son duplicados idénticos (mismo hash SHA-256) de los archivos oficiales:
  * `public/assets/img/WhatsApp Image 2026-09-08 at 14.26.28.jpeg` (6,939 bytes)  
    ➔ **Idéntico a:** `public/assets/img/logo.jpeg`
  * `public/assets/img/WhatsApp Image 2026-09-08 at 14.26.28 (1).jpeg` (73,719 bytes)  
    ➔ **Idéntico a:** `public/assets/img/favicon.jpeg`
* **Impacto:** Ninguna vista ni hoja de estilo referencia estos nombres de archivo.
* **Acción recomendada:** **Eliminar ambos archivos**.
  > *Nota:* `public/favicon.ico` se conserva, ya que los navegadores lo solicitan por convención en la raíz pública.

---

### 2.3. Scripts de Prueba Temporales
* **En la raíz:**
  * `test_chatbot_reportes.php`: Archivo temporal creado durante pruebas locales para simular el desglose de teléfonos múltiples. No está bajo seguimiento de Git.
* **En el directorio `scratch/` (9 archivos):**
  * `scratch/check_legacy.php`
  * `scratch/migrate.sql` *(la creación de la tabla `especialidad` ya está integrada en `database/init.sql`)*
  * `scratch/test_api.php`
  * `scratch/test_api_endpoints.php`
  * `scratch/test_db.php`
  * `scratch/test_endpoints.php`
  * `scratch/test_local_db.php`
  * `scratch/test_patch.php`
  * `scratch/test_states.php`
* **Acción recomendada:**
  1. Eliminar `test_chatbot_reportes.php` de la raíz.
  2. Si `scratch/` no se necesita más, **eliminar la carpeta**. Si se desea preservar para pruebas manuales, **agregar `scratch/` y `test_*.php` a `.gitignore` y `.dockerignore`**.

---

### 2.4. Organización de Documentación
* **`Integracion_COSMOL_Reportes.md` (en la raíz):**
  * Es la especificación técnica de integración del Chatbot de WhatsApp. Debería estar unificada dentro de la carpeta `Docs/`.
  * **Acción:** Mover a `Docs/integracion_chatbot_whatsapp.md`.
* **Carpeta `Docs/fabian/`:**
  * Contiene documentación técnica vital para cualquier desarrollador o sysadmin:
    * `despliegue_produccion.md`
    * `guia_desarrollo_en_produccion.md`
    * `sin_conexion.md`
  * Tener una carpeta con el nombre de un desarrollador genera confusión en el equipo.
  * **Acción:** Mover estos archivos a una carpeta estándar como `Docs/despliegue/` u `Docs/operaciones/` y eliminar la carpeta `Docs/fabian/`.

---

### 2.5. Optimización Docker (`.dockerignore`)
* **Problema:** En `Dockerfile.prod`, la directiva `COPY . /var/www/html` copia todos los archivos del directorio raíz hacia el contenedor de producción.
* **Diagnóstico:** Al no existir un archivo `.dockerignore`, Docker empaqueta dentro de la imagen de producción:
  * Historial de control de versiones (`.git/`).
  * Documentación completa (`Docs/`, `*.md`).
  * Pruebas y scratch (`scratch/`, `test_*.php`).
  * Archivos de configuración de agentes (`.agents/`).
  * Archivos de variables de entorno locales (`.env`).
* **Acción recomendada:** Crear `.dockerignore` en la raíz del proyecto excluyendo todo lo que no sea requerido estrictamente para la ejecución de la aplicación.

---

### 2.6. Normalización de Nombres en Vistas
* **Archivo:** `app/Views/reportes/Reportes_chatbot.php`
* **Diagnóstico:** Es la única vista en todo el proyecto que inicia con mayúscula. Todas las demás siguen la convención `snake_case` o minúsculas (`app_movil.php`, `reconexiones.php`, etc.).
* **Acción recomendada:** Renombrar a `app/Views/reportes/reportes_chatbot.php` y actualizar la llamada en `ReporteController.php` (`$this->view('reportes/reportes_chatbot', ...)`).

---

## 3. Lista de Verificación y Plan de Ejecución (Checklist)

Sigue este orden secuencial para ejecutar la limpieza de manera controlada:

### Fase 1: Limpieza de Archivos Obsoletos y Duplicados
- [x] Eliminar `app/Views/layouts/partials/stat_card.php`
- [x] Eliminar `public/assets/img/WhatsApp Image 2026-09-08 at 14.26.28.jpeg`
- [x] Eliminar `public/assets/img/WhatsApp Image 2026-09-08 at 14.26.28 (1).jpeg`
- [x] Eliminar script temporal de la raíz `test_chatbot_reportes.php`

### Fase 2: Gestión de Scripts de Prueba (`scratch/`)
- [x] **Opción A (Recomendada):** Eliminar la carpeta `scratch/` completa si ya no se requiere. (Eliminada de git y disco)
- [x] Proteger en `.gitignore`:
  ```gitignore
  scratch/
  test_*.php
  *.log
  ```

### Fase 3: Reorganización Documental
- [x] Mover `Integracion_COSMOL_Reportes.md` a `Docs/integracion_chatbot_whatsapp.md`
- [x] Crear la carpeta `Docs/despliegue/`
- [x] Mover los archivos de `Docs/fabian/` a `Docs/despliegue/`
- [x] Eliminar la carpeta vacía `Docs/fabian/`
- [x] Actualizar referencias cruzadas en `PRODUCT.md` y `Docs/roadmap.md`

### Fase 4: Optimización del Entorno Docker
- [x] Crear el archivo `.dockerignore` en la raíz del proyecto con el siguiente contenido mínimo:
  ```dockerignore
  .git/
  .gitignore
  .dockerignore
  .env
  .agents/
  .skills/
  skills/
  Docs/
  scratch/
  test_*.php
  *.md
  *.log
  ```

### Fase 5: Normalización de Nombres
- [x] Renombrar `app/Views/reportes/Reportes_chatbot.php` a `app/Views/reportes/reportes_chatbot.php`
- [x] Actualizar línea 91 en `app/Controllers/ReporteController.php`:
  ```php
  $this->view('reportes/reportes_chatbot', [...]);
  ```
- [x] Actualizar referencias en `AGENTS.md` y docblocks de vistas

### Fase 6: Validación Final
- [x] Verificar sintaxis PHP con `php -l` en todos los archivos modificados.
- [x] Comprobar que los contenedores levantan correctamente con `docker compose up -d`.
- [x] Verificar navegación en Dashboard, Reportes y Trabajos en `http://localhost:8082`.
