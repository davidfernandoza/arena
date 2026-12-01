# Fase 6 — Archivos y módulo de Documentos

## 0. Plan utilizado

`.plans/context/arena-mvp/plan.md`, sección "Fase 6" (hallazgos del auditor: `belongsToMany` +
`withPivotValue` en vez de `morphToMany`, `projectId()` en cada dueño, validar tamaño/extensión/MIME,
`Content-Disposition` y sin URL pública).

## 1. Qué se pidió, qué se hizo y por qué

- **Adjuntar archivos** a tareas (sección "Archivos" del panel de la tarea), a comentarios (al escribirlos)
  y a carpetas de documentos. Arrastrar y soltar o elegir; barra de progreso.
- **Seguridad:** los archivos se guardan en un disco privado con nombre aleatorio. No hay enlace
  público: para abrirlos la app revisa que puedas ver la tarea/comentario/carpeta. Imágenes y PDF se
  abren en el navegador; lo demás se descarga. Se revisa tamaño, extensión y tipo real (HTML/SVG no se
  permiten porque pueden ejecutar código). A un comentario solo su autor le adjunta archivos.
- **Módulo Documentos** (pestaña del proyecto): todos los archivos del proyecto (de carpetas, tareas y
  comentarios) con buscador, filtro por origen y navegación por carpetas. Desde un documento de una
  tarea o comentario se salta a esa tarea. Solo ves documentos de tareas que puedes ver.
- **Carpetas:** son los grupos de las áreas tipo "Documentos". Se crean desde la misma página.
- **Pestañas del proyecto:** Tareas · Documentos · Configuración, arriba de cada página del proyecto.

## 2. Archivos

**Creados**
- `app/Models/Contracts/FileOwner.php`, `app/Models/Concerns/HasFiles.php`, `app/Models/File.php`,
  `app/Models/FileLink.php`.
- `app/Support/FileRules.php` (reglas únicas de subida).
- `app/Actions/Files/StoreFiles.php`.
- `app/Policies/FilePolicy.php`.
- `app/Http/Requests/{FileUploadRequest,DocumentFilterRequest}.php`.
- `app/Http/Resources/{FileResource,DocumentResource}.php`.
- `app/Http/Controllers/{FileController,DocumentController}.php`.
- Vue: `components/files/{FileDropInput,FileList,FileUploader}.vue`,
  `components/projects/ProjectTabs.vue`, `pages/documents/Index.vue`.
- `tests/Feature/FileTest.php`.

**Editados**
- `app/Models/{Task,Comment,Group}.php`: implementan `FileOwner` + `HasFiles`.
- `app/Providers/AppServiceProvider.php`: alias `group` en el morph map.
- `app/Http/Middleware/HandleInertiaRequests.php`: prop compartida `fileRules`.
- `app/Http/Requests/CommentRequest.php` + `CommentController::store()`: adjuntos al comentar.
- `app/Http/Resources/{TaskResource,CommentResource}.php`: `files`.
- `app/Http/Controllers/TaskController.php`: carga archivos de la tarea abierta y de sus comentarios.
- `config/arena.php`: bloque `files` (disco, carpeta, tamaño, cantidad, extensiones, inline).
- `routes/web.php`: `POST projects/{project}/files`, `GET projects/{project}/documents`, `GET|DELETE files/{file}`.
- Vue: `pages/tasks/Index.vue` (archivos + pestañas), `pages/projects/Show.vue` (pestañas),
  `components/tasks/{CommentItem,TaskComments}.vue`, `types/{models,global.d}.ts`.

## 3. Rutas y reglas

| Ruta | Regla |
|---|---|
| `POST /projects/{p}/files` (`owner_type`: task/comment/group, `owner_id`, `files[]`) | `files.create` + ver al dueño; comentario: solo autor; carpeta: grupo de área "document" del proyecto; dueño de otro proyecto → 404 |
| `GET /files/{file}` | `files.view` + ver a algún dueño; `inline` (imágenes/PDF) o `attachment`; `X-Content-Type-Options: nosniff` |
| `DELETE /files/{file}` | `files.delete` + ver a algún dueño; soft delete de archivo y vínculos |
| `GET /projects/{p}/documents` | ver el proyecto + `files.view`; tareas/comentarios filtrados por `Task::visibleTo` |

Config `.env`: `ARENA_FILES_DISK` (local/s3), `ARENA_FILES_MAX_KB` (20480), `ARENA_FILES_MAX_PER_UPLOAD` (10).

## 4. Verificaciones

- `php artisan test`: 98 pasan, 2 saltados. Nuevos: 7 tests (subida privada + `model_name`/`id_project`
  automáticos; HTML rechazado; descarga 403/200; adjuntar a comentario solo el autor; comentario con
  adjunto; Documentos: carpeta visible y tarea no visible oculta + filtro por origen; eliminar).
- `phpstan` 0, `pint` OK, `vue-tsc` OK, `vp lint` OK, `npm run build` OK.

## 5. Pendientes, riesgos y desde dónde seguir

- Borrar es soft delete (regla del usuario para todo el sistema): el archivo físico se conserva para
  poder restaurarlo. **Decisión del usuario: no hay limpieza automática de archivos borrados.**
  Excepciones fuera de nuestro control: asignaciones de roles/permisos (Spatie), passkeys y sesiones.
- Antivirus: plan aparte en `.plans/context/antivirus/plan.md`.
- Previsualización solo de imágenes (miniatura) y apertura en navegador de PDF/imagen.
- **Continuar desde:** Fase 7 (formularios dinámicos), que reutiliza `StoreFiles` para respuestas tipo archivo.

## 6. Sección técnica

- `HasFiles::files()`: `belongsToMany(File, 'model_has_file', 'id_model', 'id_file')->withPivotValue('model_name', getMorphClass())->withPivot('id_project')`; `attachFile()` agrega `id_project = projectId()`.
- `FileLink` (modelo del pivote) con `morphTo('owner', 'model_name', 'id_model')` para listar con eager loading;
  `scopeVisibleInProject` filtra tareas/comentarios por `Task::visibleTo` (subconsultas `whereIn`).
- `File::owners()` resuelve alias → clase con `Relation::getMorphedModel`; `isVisibleTo` = algún dueño visible.
- `StoreFiles`: `storeAs("{dir}/Y/m", uuid.ext)`; transacción para `files` + pivote; si falla, borra del disco lo guardado.
- `FileRules::many()` = `array|max:N` + `file|max:KB|extensions:..|mimes:..`.
- `FileUploadRequest` resuelve el dueño una vez (`owner()` memoizado) para `authorize()` y el controlador.
- Front: `FileDropInput` sincroniza la selección con `DataTransfer` para que `<Form>` envíe `files[]`.
