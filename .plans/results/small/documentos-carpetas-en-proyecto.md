# Documentos: crear carpetas desde el proyecto y llamar "carpetas" a las áreas

## 0. Prompt inicial

> "se puede crear carpetas (area) en la seccion de documentos de un proyecto no necesariamente en la configuracion"
> "en documentos no le llames areas, llamale carpetas"

Cambio pequeño, sin plan previo.

## 1. Qué se pidió, qué se hizo y por qué

- **Crear carpetas desde el proyecto:** en la pestaña Documentos de un proyecto ahora hay un formulario "Nueva
  carpeta". Ya no hace falta ir a la configuración del proyecto.
  - Requiere el permiso `areas.create`.
- **Nombres en Documentos:** en el proyecto y en el módulo Documentos de la empresa:
  - lo que antes era "área" se llama **carpeta**;
  - lo que antes era "carpeta" (el grupo dentro del área) se llama **subcarpeta**.
- Los mensajes de confirmación también cambiaron: "Carpeta creada.", "Subcarpeta creada.", etc.
- En la configuración del proyecto se siguen llamando "áreas" y "grupos".

## 2. Archivos

| Archivo | Estado | Propósito |
|---|---|---|
| `resources/js/pages/documents/Index.vue` | editado | Formulario "Nueva carpeta" y textos con carpeta/subcarpeta. |
| `resources/js/pages/documents/Company.vue` | editado | Textos con carpeta/subcarpeta. |
| `app/Http/Controllers/AreaController.php` | editado | `store`: "Carpeta creada." si el área es tipo `document`. |
| `app/Http/Controllers/GroupController.php` | editado | `store`: "Subcarpeta creada." si el área del grupo es tipo `document`. |
| `app/Http/Controllers/CompanyAreaController.php` | editado | Mensajes "Carpeta ...". |
| `app/Http/Controllers/CompanyFolderController.php` | editado | Mensajes "Subcarpeta ...". |
| `tests/Feature/FileTest.php` | editado | Crear carpeta y subcarpeta desde Documentos: vuelve a la página, muestra el mensaje y aparecen las dos. |

## 3. Comportamiento relevante

- Al crear una carpeta, queda elegida en "Nueva subcarpeta" para crear la primera enseguida.
- Una carpeta sin subcarpetas no permite subir archivos. Los archivos siempre van en una subcarpeta.

## 4. Pruebas y verificaciones

- `php artisan test` completo: **212 pasan**.
- `types:check`, `vp check`, `pint` y `vite build`: OK.
- No se revisó en el navegador.

## 5. Pendientes, limitaciones y riesgos

- Desde la pestaña Documentos del proyecto todavía no se puede renombrar ni eliminar una carpeta. Eso sigue en la
  configuración del proyecto.

## 6. Detalle técnico (para agentes)

- El formulario usa `AreaController.store.form(project.id)` con un input oculto `type=document`. `AreaController::store`
  hace `back()`.
- `onAreaCreated` elige el área con el id más alto en `newFolderArea`.
- El mensaje de confirmación depende de `AreaType::Document`, tanto en `AreaController` como en `GroupController`.
- Los modelos y rutas no cambiaron: carpeta = `Area` y subcarpeta = `Group`.
