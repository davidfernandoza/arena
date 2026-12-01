# Fase 5 — Comentarios

## 0. Plan utilizado

`.plans/context/arena-mvp/plan.md`, sección "Fase 5" (decisión P9: sin campanita ni correo; P14: sin
tiempo real ni polling).

## 1. Qué se pidió, qué se hizo y por qué

- **Comentarios en cada tarea**, debajo del formulario del panel lateral.
- **Responder:** un solo nivel, como ClickUp (no se responde a una respuesta).
- **Etiquetar personas:** se eligen de una lista que solo trae a quienes pueden ver la tarea. El
  servidor vuelve a revisarlo: mencionar a alguien que no la ve da error.
- **Log de visto:** al abrir una tarea se registra que viste sus comentarios (una vez, sin repetir, y sin
  contar los tuyos). Cada comentario muestra "Visto por N" (pasando el mouse se ven los nombres).
- **Editar:** solo el autor (queda marcado "editado"). **Eliminar:** el autor o quien tenga permiso de
  eliminar comentarios.
- **Enlace directo a una tarea:** al abrir una tarea la URL queda con `?task=ID`; ese enlace se puede
  compartir y abre la tarea con sus comentarios (si quien lo abre puede verla). También abre tareas
  que no están en la lista actual (ej. antiguas).
- **Seguridad extra:** "¿puede ver esta tarea?" ahora también exige que la persona sea de la empresa del
  proyecto (sirve para revisar a otra persona, no solo al usuario logueado).

## 2. Archivos

**Creados**
- `app/Models/Comment.php` (autor, tarea, respuestas, menciones, visto).
- `app/Policies/CommentPolicy.php`, `app/Http/Requests/CommentRequest.php`,
  `app/Http/Resources/CommentResource.php`, `app/Http/Controllers/CommentController.php`.
- `app/Actions/Comments/RecordCommentViews.php`.
- Vue: `components/tasks/{TaskComments,CommentItem}.vue`.
- `tests/Feature/CommentTest.php`.

**Editados**
- `app/Models/Task.php`: `comments()`, `isVisibleTo()` (empresa del proyecto), `visibleUsers()`.
- `app/Http/Controllers/TaskController.php`: `?task=ID` → `openTask`, `comments`, `mentionOptions` y
  registro de visto.
- `app/Http/Requests/TaskFilterRequest.php`: filtro `task`.
- `app/Providers/AppServiceProvider.php`: alias `comment` en el morph map.
- `routes/web.php`: `projects.tasks.comments` (store/update/destroy).
- `resources/js/pages/tasks/Index.vue`: el panel se abre/cierra con `?task=ID`; incluye comentarios.
- `resources/js/types/models.ts`: `CommentRow`.

## 3. Rutas y reglas

| Ruta | Regla |
|---|---|
| `POST /projects/{p}/tasks/{t}/comments` | `comments.create` + ve la tarea; respuesta solo a comentario principal de la misma tarea; menciones ⊆ quienes ven la tarea |
| `PUT /projects/{p}/tasks/{t}/comments/{c}` | solo el autor + ve la tarea |
| `DELETE /projects/{p}/tasks/{t}/comments/{c}` | autor o `comments.delete` + ve la tarea |

Comentario de otra tarea en la URL → 404 (scoped bindings anidados).

## 4. Verificaciones

- `php artisan test`: 91 pasan, 2 saltados. Nuevos: 5 tests (mencionar a quien ve la tarea; no
  mencionar a quien no la ve; respuestas de un nivel; visto sin duplicados y sin el autor + listado al
  abrir; solo el autor edita).
- Fechas relativas en español ("hace 2 horas").
- `phpstan` 0, `pint` OK, `vue-tsc` OK, `vp lint` OK, `npm run build` OK.

## 5. Pendientes, riesgos y desde dónde seguir

- Las menciones se eligen en un selector (no escribiendo "@" dentro del texto con autocompletado).
- Sin notificaciones de menciones (P9). Quedan guardadas en `comment_has_user` para usarlas después.
- Adjuntar archivos a comentarios llega en la Fase 6.
- **Continuar desde:** Fase 6 (archivos y documentos).

## 6. Sección técnica

- `Task::isVisibleTo(User)`: `canAccessCompany(project.id_company)` (consulta sin scopes) + `visibleTo`.
- `Task::visibleUsers()`: usuarios de la empresa del proyecto que están vinculados, o en teams de la
  tarea/proyecto, o con `tasks.view-all` (scope `permission()` de Spatie). Se usa para opciones y para
  validar menciones con un solo `count()`.
- `RecordCommentViews`: inserción masiva en `comment_views` de los ids faltantes (sin índice nuevo, P del auditor).
- `CommentResource`: `can_update/can_delete` sin consultas extra (la tarea ya se validó al abrirla); las
  rutas re-validan con `CommentPolicy`. Respuestas anidadas con `replies` (eager loading de autor,
  menciones y visto en ambos niveles).
- Front: `sheetOpen` computado = creando || `openTask`; cerrar hace `visit({ task: null })`.
