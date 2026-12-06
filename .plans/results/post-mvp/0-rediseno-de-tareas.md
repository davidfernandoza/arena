# Bloque 0 — Rediseño de tareas

## 0. Plan utilizado

`.plans/context/post-mvp/plan.md`, bloque **0** (0.1 a 0.4), con las revisiones del auditor:
- TipTap v3 solo gratis;
- `symfony/html-sanitizer` ≥ 8.1.11 con lista blanca explícita;
- edición por campo con el `update` existente y reglas `sometimes`;
- un responsable con `is_responsible` (sin columna nueva);
- `users.preferences` JSON;
- cerrar sprint (manual o cron) no mueve tareas; botón aparte.

## 1. Qué se pidió, qué se hizo y por qué

**Crear tarea**
- Se abre en una **ventana centrada**.
- El orden de los campos es: **título** (grande y en negrita mientras se escribe), **descripción con formato**,
  luego estado, prioridad, responsable, fechas, horas, grupos, vinculados, teams y dependencias.
- Si se crea desde el **"+" de un grupo** (panel izquierdo) o desde el **"+" de un estado** (lista), ese grupo
  o estado ya viene elegido.
- Al crear **no** se pueden meter imágenes dentro de la descripción (la tarea aún no existe). Los archivos se
  suben después, en el detalle.

**Ver tarea**
- Se abre en un **modal grande** con enlace para compartir (`?task=ID`, botón "Copiar enlace").
- Se ve como un **documento, no como un formulario**: los datos parecen texto y se cambian haciendo clic.
  Cada cambio se guarda solo, sin botón Guardar.
- Cada guardado envía **solo ese campo**. Cambiar la prioridad nunca borra el título ni otra cosa.
- La **descripción** tiene formato: negrita, cursiva, subrayado, tachado, títulos, listas, checklist, citas,
  código, enlaces, tablas e **imágenes**. Las imágenes se pegan, se arrastran o se eligen con el botón.
- Se pueden **arrastrar archivos a cualquier parte** de la ventana, o usar "Adjuntar".
- A la derecha están **Comentarios** y **Actividad**. Si no hay actividad, sale "Sin actividad todavía".

**Responsable**
- Ahora es **uno solo**. Las demás personas son **"vinculadas"**.
- Ambos deben estar en los **teams del proyecto**. El servidor lo valida y las listas solo ofrecen esa gente.
- Las tareas viejas con varios responsables quedan con el más antiguo como responsable. Los demás pasan a
  vinculados, así nadie pierde acceso.

**Lista de tareas**
- Una sección **plegable por cada estado**, aunque esté vacía, en el orden del proyecto.
- Por defecto, los estados cerrados salen plegados.
- Muestra **todas las columnas**: título, estado, prioridad, responsable, vinculados, inicio, entrega, horas,
  grupos, teams, dependencias y creador. La descripción no se muestra.
- Menú **"Columnas"**: quitar, poner y reordenar columnas con flechas.
- Lo que se elige (columnas y estados plegados) **se guarda para cada persona** en la base de datos.

**Panel de áreas**
- Cada **área se pliega o despliega** y sus grupos aparecen indentados.
- **"+" en el área** crea un grupo nuevo (con permiso).
- En el área de sprints, el "+" es **"Nuevo sprint"**: cierra el actual y abre el siguiente.

**Sprints**
- Van del **más nuevo al más viejo**; el actual está arriba con la etiqueta "Actual".
- Las fechas se muestran para humanos ("1 – 15 dic 2026") y el actual dice "quedan N días".
- **Cerrar un sprint ya no mueve tareas**, ni a mano ni el cron automático.
- Los sprints cerrados con tareas sin cerrar muestran una **bombita roja**. Al elegir uno aparece el botón
  **"Pasar al siguiente sprint"**, que mueve esas tareas al sprint actual (las cerradas se quedan).

**Listas de selección:** todos los selectores múltiples tienen botón **"Listo"** para cerrarlos.

## 2. Archivos

**Creados**
- Backend:
  - `app/Support/RichText.php` (limpiador de HTML);
  - `app/Actions/Sprints/MoveOpenTasksToNextSprint.php`;
  - `app/Http/Controllers/PreferenceController.php`, `app/Http/Requests/PreferenceRequest.php`.
- Migraciones:
  - `2026_12_02_133107_add_preferences_to_users_table.php` (`users.preferences` JSON);
  - `2026_12_02_133108_keep_single_task_responsible.php` (datos: un responsable por tarea).
- Frontend:
  - `components/editor/RichTextEditor.vue` (TipTap), `components/editor/RichTextView.vue`;
  - `components/tasks/TaskCreateForm.vue`, `TaskDetail.vue`, `TaskAreasPanel.vue`, `TaskColumnsMenu.vue`,
    `taskColumns.ts`;
  - `composables/useTaskInlineEdit.ts`, `lib/dates.ts`.

**Editados**
- `composer.json` (`symfony/html-sanitizer` ~8.1.11 → 8.1.13). `package.json`, todos en 3.34.0 exacto:
  `@tiptap/vue-3`, `starter-kit`, `extension-list`, `extension-image`, `extension-table`, `extensions`, `pm`.
- `app/Http/Requests/TaskRequest.php`:
  - reglas `sometimes` al editar;
  - `id_responsible` (uno solo) y `watchers` validados contra los teams del proyecto;
  - fechas comparadas contra lo guardado;
  - descripción sanitizada.
- `app/Actions/Tasks/SaveTaskRelations.php` (responsable/vinculados por separado), `CreateTask.php` (docs).
- `app/Http/Controllers/TaskController.php`:
  - `memberOptions`, `preferences`, `allColumns`;
  - conteo de tareas abiertas por grupo;
  - `inline` sin aviso.
- `app/Http/Resources/TaskResource.php` (`responsible` único; descripción solo en el detalle),
  `GroupResource.php` (`open_tasks_count`).
- `app/Models/Project.php` (`members()`), `User.php` (`preferences` cast), `Area.php` (sprints desc).
- `app/Actions/Sprints/CloseSprint.php` (ya no mueve tareas), `app/Http/Controllers/AreaController.php`
  (`moveOpenTasks`).
- `config/arena.php` (`task_columns`; `preferences` oculto en actividad), `routes/web.php`
  (`preferences.update`, `projects.areas.sprints.move-open-tasks`).
- Frontend:
  - `pages/tasks/Index.vue` (reescrito);
  - `components/tasks/TaskList.vue` (acordeón + columnas), `TaskCard.vue`;
  - `components/common/MultiSelect.vue` ("Listo", modo `ghost`, evento `close`);
  - `types/models.ts`, `types/pagination.ts`, `resources/css/app.css` (estilos `.rich-text`).
- **Eliminado:** `components/tasks/TaskForm.vue` (reemplazado por `TaskCreateForm` + `TaskDetail`).
- Tests: `tests/Feature/TaskManagementTest.php`, `tests/Feature/SprintTest.php`.

## 3. Rutas y reglas

| Ruta | Quién | Qué hace |
|---|---|---|
| `PUT /projects/{p}/tasks/{t}` | `tasks.update` | Ahora acepta **un solo campo** (`sometimes`); `inline=1` = sin aviso |
| `PATCH /preferences` | con sesión | `key` ∈ `tasks.columns` / `tasks.collapsed_statuses`, `value` lista validada |
| `POST /projects/{p}/areas/{a}/sprints/{g}/move-open-tasks` | `groups.update` | Pasa tareas sin cerrar al sprint actual |
| `POST /projects/{p}/areas/{a}/sprints/{g}/close` | `groups.update` | "Nuevo sprint": cierra y abre el siguiente, **sin mover tareas** |

- Responsable y vinculados ∈ `Project::members()` (personas de los teams activos del proyecto).
- Descripción: lista blanca `p, br, hr, strong, em, u, s, h1–h6, ul[data-type], ol, li[data-type][data-checked],
  blockquote, pre, code, a[href], table, thead, tbody, tr, th/td[colspan,rowspan], img[src][alt]`.
  - Sin `style`, `on*`, `srcset`, `javascript:` ni `data:`.
  - Los enlaces salen con `rel="noopener noreferrer nofollow" target="_blank"`.
  - `<img>` solo si `src="/files/{id}"` de un archivo **de esa tarea**.

## 4. Verificaciones

- `php artisan test`: **144 pasan** (140 + 4 nuevos; uno de sprints reescrito):
  - guardar un solo campo (prioridad) no vacía título, descripción, fechas, grupos ni personas;
  - fecha de inicio posterior a la entrega guardada → error;
  - un solo responsable; responsable y vinculados fuera de los teams del proyecto → error;
  - el HTML se limpia (script, onclick, style, javascript:, imagen ajena y cualquier imagen al crear);
  - preferencias se guardan y se rechazan claves/columnas desconocidas;
  - cerrar sprint (cron) no mueve tareas; bombita = 1; el botón mueve solo las abiertas; en el sprint actual no
    hace nada.
- Sanitizador probado además con HTML malicioso a mano (script, onclick, style, javascript:, imagen externa,
  `data:`, `srcset`, input del checklist).
- `phpstan` 0, `pint` OK, `vue-tsc` OK, `vp lint` OK, `vp fmt` aplicado, `npm run build` OK.
  - El editor se carga aparte (441 KB) solo al crear o editar.
- `composer audit` y `npm install`: sin vulnerabilidades.
- **Versiones:** TipTap 3.35.x y html-sanitizer 8.2.0 tenían menos de 2 semanas. Se fijaron TipTap **3.34.0** y
  sanitizer **8.1.13**, que cumple ≥ 8.1.11.
- **Sin probar en navegador real** (no hay pruebas de navegador). Revisar a mano:
  - crear tarea;
  - editar campos en el detalle;
  - pegar y arrastrar imágenes en la descripción;
  - arrastrar archivos;
  - acordeón y menú de columnas;
  - "Nuevo sprint" y "Pasar al siguiente sprint".
- **Base de datos local NO migrada** (MySQL apagado).

## 5. Pendientes, riesgos y desde dónde seguir

- Correr `composer install`, `npm install` y `php artisan migrate`. La migración de datos de responsables **no
  se puede deshacer**: los responsables extra quedan como vinculados.
- Tareas que hoy tienen responsable o vinculados **fuera** de los teams del proyecto: siguen así hasta que
  alguien cambie ese campo. Al guardarlo se valida la regla nueva.
- Al crear, la ventana se cierra pero no abre la tarea nueva. Para adjuntar archivos hay que abrirla en la lista.
- El enlace del editor se pide con una ventanita del navegador (`prompt`). Se puede mejorar con un popover.
- Imágenes de la descripción: si se borra el archivo de la tarea, la imagen deja de verse. El HTML guarda
  `/files/{id}` y la ruta responde 404.
- El tablero (vista Tablero) no cambió, salvo el responsable único.
- Siguiente bloque según 3.1: **U** (copiar configuración de otro proyecto + pestaña formularios).

## 6. Sección técnica

- **Sanitizer:** `RichText::sanitize($html, $allowedFileIds)`.
  - `HtmlSanitizerConfig` sin `allowSafeElements()`.
  - `blockElement(div, span, label, colgroup)`; lo no permitido se descarta con su contenido.
  - `withMaxInputLength(50000)`; `allowMediaSchemes([])` + `allowRelativeMedias()`.
  - Luego un `preg_replace_callback` deja `<img>` solo si `src="/files/{id}"` e id ∈ archivos de la tarea.
  - Si queda sin texto ni imagen → `null`.
- **TaskRequest:** `$editing ? ['sometimes','required'] : ['required']`.
  - `relations()` solo incluye claves presentes en `validated()`; `id_responsible` → `responsible` (int|null).
  - Validación de fechas en `after()` con valores guardados como respaldo.
- **SaveTaskRelations:** si llega solo `responsible` o solo `watchers`, el otro se lee de `task_has_user`
  (`currentPeople()`). El responsable se quita de vinculados.
  - `Task::syncLinkedUsers()` sigue siendo el único que escribe el pivote.
- **TaskResource:** `responsible` = primer `is_responsible` con `toRef()`.
  - `description` va con `whenLoaded('files')`: solo el detalle carga `files`.
- **Sprints:**
  - `Area::groups()` = `orderByDesc('sprint_number')->orderBy('id')`.
  - `open_tasks_count` con `withCount(['tasks as open_tasks_count' => status.is_closed=false])`.
  - `MoveOpenTasksToNextSprint`: `lockForUpdate` sobre el sprint actual; `softDetach` + `AddTaskToGroups`.
- **Preferencias:** `users.preferences` JSON (cast array).
  - El controlador mezcla la clave sin borrar otras.
  - El frontend guarda con `router.patch(..., { only: ['preferences'] })`.
- **Frontend:**
  - `useTaskInlineEdit`: `router.put(update, {campo, inline:1})` y `router.post(files.store, forceFormData)`;
    `uploadImage` devuelve `/files/{id}` del archivo nuevo.
  - `TaskDetail` usa `Dialog` propio (no `FormDialog`).
  - `RichTextEditor` y `TaskCreateForm` cargan TipTap con `defineAsyncComponent`.
