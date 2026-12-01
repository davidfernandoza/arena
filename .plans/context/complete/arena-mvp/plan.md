# Plan: Arena MVP (reemplazo interno de ClickUp)

> Fuente de verdad: `AGENTS.md`, reglas en `.agents/rules/` y skills en `.agents/skills/`.
> Base ya hecha (no repetir): esquema completo del ER, Spatie, seeder Panthera/Desarrollo/admin.
> Reporte de la base: `.plans/results/small/esquema-base-datos-y-seeder.md`.
> Reportes de cada fase: `.plans/results/arena-mvp/fase-<n>-<nombre>.md`.
> Versión 2: incluye hallazgos del auditor y decisiones cerradas (ver sección 5).

## 1. Contexto (resumen del pedido del usuario)

- Multi empresa: un usuario pertenece a una empresa (`users.id_company`). Los datos **no** se cruzan
  entre empresas, salvo con el permiso `companies.view-all`.
- Empresa → proyectos y teams. Un usuario está en varios teams. Teams se asocian a proyectos y tareas.
- **Quién ve una tarea:** está vinculado en `task_has_user` (responsable, creador u otro) **o** está en
  un team vinculado a la tarea (`task_has_team`) **o** en un team vinculado al proyecto (`project_has_team`).
- Tareas agrupadas en **grupos**, grupos dentro de **áreas** de tipo `general`, `sprint` o `document`.
  - `general`: ej. "Backlog" con grupos "Todas las tareas", "Bugs".
  - `sprint`: `sprint_days`; cada grupo es un sprint con fecha inicio/cierre. Al cerrar se crea
    "Sprint N+1" (solo si el proyecto tiene área sprint).
  - `document`: grupos = carpetas de documentos.
- `group_dependencies`: tarea que entra al grupo *in* se copia (en `group_has_task`) a los grupos *out*
  (ej. todo lo del sprint queda registrado en el backlog).
- Tarea: estado (`is_closed` = cerrada), prioridad (urgente, alta, normal, baja, borrar), fechas,
  horas, dependencias entre tareas.
- Comentarios: respuestas, tags de usuarios que pueden ver la tarea, log de visto, archivos.
- Archivos: polimórficos (`model_has_file`), con `id_project` para listar documentos del proyecto.
- Formularios dinámicos: link por uuid, públicos o cerrados (lista de usuarios), crean una tarea en
  el grupo/estado configurado. Nombre: `<task_name_base>:<respuesta task_name><n°>`.
- Todo con CRUD, Spatie, soft delete, Laravel + Inertia + Vue + shadcn, MySQL InnoDB.

## 2. Principios de implementación (aplican a todas las fases)

- **Sin overengineering:** controladores resource delgados + Form Requests + Policies. Clase *Action*
  solo cuando hay lógica de negocio real o reutilizada (crear proyecto/tarea, agregar a grupos,
  cerrar sprint, enviar formulario). Nada de repositorios ni capas extra.
- **Nada hardcodeado:** opciones en `app/Enums`, configuración en `config/arena.php`, textos de UI
  en español con `__()` y `lang/es.json`.
- **Reutilizar:** un solo patrón de CRUD en backend y un solo set de componentes de tabla/formulario/
  diálogo en frontend. Cada módulo nuevo los usa.
- **Comentarios de métodos:** regla `.agents/rules/metodos-comentarios-claros.mdc`.
- **Rutas en frontend:** siempre Wayfinder (`@/actions`, `@/routes`), nunca URLs a mano.
- **Formularios Vue:** `<Form>` de Inertia v3 o `useForm` (skill `inertia-vue-development`).
- **Autorización:** `$user->can('<modulo>.<accion>')` dentro de Policies. Sin `Gate::before`: el rol
  administrador tiene todos los permisos por seeder. El frontend recibe permisos solo para mostrar/
  ocultar; la seguridad está en el backend.
- **Visibilidad en un solo sitio:** `Project::scopeVisibleTo(User)` y `Task::scopeVisibleTo(User)` son
  la regla. Listados **y** Policies usan ese scope (la Policy pregunta
  `Task::visibleTo($user)->whereKey($task->id)->exists()`). No se duplica la lógica.
- **Misma empresa en cada vínculo:** todo Form Request que vincula registros valida que pertenecen a la
  empresa del registro destino (usuario–team, team–proyecto, team–tarea, usuario–tarea,
  usuario–formulario, grupo/estado del formulario con su proyecto). Las tareas no tienen `id_company`;
  sin esta validación se cruzan empresas. Regla reutilizable `App\Rules\BelongsToSameCompany`.
- **Tests (sin overtesting, PHPUnit como los existentes):** por módulo solo aislamiento entre empresas,
  autorización (puede/no puede) y reglas de negocio clave.
- **Sin tiempo real ni polling:** la pantalla se actualiza al guardar (redirect de Inertia).
- **Calidad en cada fase:** `pint`, `phpstan`, `php artisan test`, `npm run types:check`, `npm run build`.
- **Al terminar cada fase:** reporte según `.agents/rules/changes-report-rules.mdc` y preguntar al
  usuario antes de seguir.

---

## Fase 0 — Fundamentos transversales

**Objetivo:** las piezas que todos los CRUDs usan. Sin CRUD de muestra: Teams (Fase 1) es la prueba.

Backend
1. **Aislamiento por empresa** — trait `App\Models\Concerns\BelongsToCompany` (solo en `Team`,
   `Project`, `Form`; `User` no lo lleva porque el login busca por email):
   - Global scope **solo con usuario logueado**: filtra por su `id_company`, salvo
     `can('companies.view-all')`. Sin usuario (comando de sprints, seeder, colas) no filtra.
   - Al crear: si viene `id_company` se respeta; si no, se usa la del usuario logueado. Que venga otra
     empresa solo lo permite el Form Request cuando el usuario tiene `companies.view-all`.
   - Relación `company()`.
2. **Pivotes con soft delete** — trait `App\Models\Concerns\SyncsSoftDeletePivots`:
   - `attachWithoutDuplicating(BelongsToMany $relation, array $ids, array $attributes = [])`:
     restaura la fila borrada si existe, inserta solo las que no existen. Nunca duplica.
   - `syncPivot(BelongsToMany $relation, array $ids)`: usa el anterior para agregar y marca
     `deleted_at` en las que ya no vienen.
   - Todas las `belongsToMany` usan `withTimestamps()->wherePivotNull('deleted_at')`.
3. **Morph map** — `Relation::enforceMorphMap()` en `AppServiceProvider` (`task`, `comment`, `group`,
   `response`). El alias es lo que se guarda en `model_has_file.model_name`.
4. **Permisos nuevos** en `config/arena.php`: `projects.view-all`, `tasks.view-all` (ver todo dentro de
   su empresa). `companies.view-all` sigue siendo ver otras empresas. Re-correr `RolesAndPermissionsSeeder`.
5. **Props compartidas de Inertia** (`HandleInertiaRequests`): `auth.user` (con `full_name` y empresa),
   `auth.permissions` (nombres de permisos del usuario).
6. **Idioma español:** publicar `lang/es` (validation, auth, pagination, passwords) y `lang/es.json`.
7. **Búsqueda y paginación** — trait `Searchable` con scope `search(?string $term, array $columns)`:
   el OR de columnas va **dentro de `where(fn)`** para no romper el filtro de empresa; columnas
   definidas en el código, término enlazado (sin SQL crudo). Paginación
   `paginate(config('arena.per_page'))->withQueryString()`.

Frontend (solo lo que usa la Fase 1)
1. shadcn-vue: `table`, `alert-dialog`, `pagination`, `command` (+ `popover` que necesita).
2. Componentes en `resources/js/components/common/`: `DataTable.vue` (columnas por props, slots por
   celda, paginación Laravel, búsqueda con debounce por query string), `ConfirmDelete.vue`,
   `FormSheet.vue` (sheet lateral crear/editar), `MultiSelect.vue` (miembros del team).
3. Composable `usePermissions()` → `can('teams.create')` leyendo `auth.permissions`.
4. Sidebar en español, items según permisos; quitar links del starter kit.

Calendario, tabs, switch, scroll-area, textarea, date picker y badges entran en la fase que los use.

Tests: `BelongsToCompany` (A no ve team de B; con `companies.view-all` sí; sin usuario no filtra);
`attachWithoutDuplicating` restaura en vez de duplicar.

---

## Fase 1 — Empresas, usuarios, roles y teams

Backend (resource controllers + Form Requests + Policies)
- **Empresas** (`CompanyController`): solo con `companies.view-all`.
- **Roles** (`RoleController`): CRUD de roles y permisos **solo con `companies.view-all`** (los roles son
  globales; si un admin de empresa los editara, cambiaría el rol de todas las empresas). Permisos en
  checkboxes agrupados por módulo, generados desde `config/arena.permissions`. El rol administrador no
  se borra.
- **Usuarios** (`UserController`): CRUD dentro de la empresa. El admin escribe la contraseña inicial
  usando las reglas de `App\Concerns\PasswordValidationRules` (las de Fortify). Asigna roles **ya
  creados** y teams de **su** empresa. No puede borrarse a sí mismo ni quitarse el último rol
  administrador. Restaurar usuarios borrados.
  - `User` no lleva `BelongsToCompany`: el controlador guarda el `id_company` del usuario logueado;
    otra empresa solo con `companies.view-all` (validado en el Form Request). El listado filtra por
    empresa explícitamente.
  - **Roles de plataforma:** poner o quitar un rol que incluya `companies.view-all` (ej. administrador)
    solo lo puede hacer quien tiene `companies.view-all`. El resto asigna los demás roles. Evita que un
    admin de empresa se dé acceso a todas las empresas.
- **Teams** (`TeamController`): CRUD + miembros (`user_in_team` con `syncPivot`), solo usuarios de la
  misma empresa.

Frontend: páginas `companies/`, `roles/`, `users/`, `teams/` con `DataTable` + `FormSheet`.

Tests: aislamiento usuarios/teams entre empresas; sin permiso → 403; vincular usuario/team de otra
empresa → 422; admin de empresa sin `companies.view-all` no edita roles ni asigna un rol con
`companies.view-all` (422/403); no borrarse a sí mismo.

---

## Fase 2 — Proyectos, estados, áreas y grupos

Migración nueva: `status.color` (string, default desde config) y `status.position` (unsigned int).

Backend
- **Proyectos**: CRUD + teams del proyecto (`project_has_team`, misma empresa). Action `CreateProject`
  (transacción) crea:
  - Estados por defecto desde `config/arena.default_statuses` (nombre, color, `is_closed`, orden).
  - Área general y grupo por defecto desde `config/arena.default_backlog` ("Backlog" / "Todas las tareas").
- **Visibilidad**: `Project::scopeVisibleTo(User)` = misma empresa (o `companies.view-all`) **y**
  (usuario en un team del proyecto **o** `projects.view-all`).
- **Estados**: CRUD dentro del proyecto; orden por `position`. Si el estado tiene tareas, borrar
  responde 422 (sin pantalla para moverlas).
- **Áreas**: CRUD dentro del proyecto. Tipo `sprint` exige `sprint_days` (`Rule::when`). **Una sola área
  sprint por proyecto**, validado en el Form Request.
- **Grupos**: CRUD dentro del área. En área sprint no se crean a mano (los crea el sistema, Fase 4).
- **Dependencias de grupos**: al editar un grupo se eligen grupos *out* del mismo proyecto. Se rechazan
  ciclos (422).

Frontend: sidebar proyectos → áreas → grupos; configuración del proyecto (teams, estados con color y
orden, áreas, dependencias). Entran `textarea`, `switch`, `tabs` y selector de color simple.

Tests: visibilidad por team y por `projects.view-all`; `CreateProject` crea estados/backlog; ciclo de
dependencias → 422; segunda área sprint → 422; borrar estado con tareas → 422.

---

## Fase 3 — Tareas

Backend
- **Tareas**: CRUD dentro del proyecto. Campos: nombre, descripción, estado, prioridad, fechas, horas,
  grupos, teams, responsables, vinculados, dependencias. Todo vínculo validado con misma empresa/proyecto.
- Action `CreateTask` (transacción): recibe el proyecto, grupo(s) y estado **ya resueltos** (no los
  vuelve a leer con scope) y el creador como `?User` → crea tarea → `task_has_user` con `is_creator`
  si hay creador → responsables → `AddTaskToGroups` → teams. El controlador resuelve todo con scope y
  Policy; `SubmitForm` (Fase 7) lo resuelve desde el formulario.
- Action `AddTaskToGroups` (reutilizada por crear, editar, sprints y formularios): usa
  `attachWithoutDuplicating` sobre `group_has_task` (restaura si estaba borrado) para el grupo y,
  recorriendo `group_dependencies` con conjunto de visitados, para todos los grupos *out*. **Solo
  agrega.** Quitar la tarea del grupo *in* no la quita del *out* (el backlog es el registro).
- **Visibilidad**: `Task::scopeVisibleTo(User)` = proyecto de la empresa (o `companies.view-all`) **y**
  (vinculado en `task_has_user` **o** team en `task_has_team` **o** team en `project_has_team` **o**
  `tasks.view-all`).
- Filtros: estado, abiertas/cerradas (`status.is_closed`), prioridad, responsable, grupo, fechas, búsqueda.
- Dependencias entre tareas: solo mismo proyecto, sin ciclos.

Frontend
- Vista **Lista** por grupo (agrupada por estado) y **Tablero** kanban por estado, ordenado por
  `position`. Arrastrar **solo cambia el estado**.
- Detalle de tarea en panel lateral con edición en línea. Entran `calendar`/date picker y badges de
  prioridad/estado.

Tests: visibilidad (vinculado / team de tarea / team de proyecto / `tasks.view-all` / ajeno no ve);
copia por dependencias (incluye ciclo y restaurar pivote borrado); creador queda en `task_has_user`;
team de otra empresa → 422.

---

## Fase 4 — Sprints automáticos

Backend
- Al crear un área `sprint`: Action `StartSprint` crea "Sprint 1" (`sprint_number=1`,
  `start_date=hoy`, `end_date=hoy + sprint_days`). Nombre desde `config/arena.sprint_name`
  (`"Sprint :number"`).
- Comando `arena:rollover-sprints` en `routes/console.php`: cada hora, `withoutOverlapping()->onOneServer()`
  (basta con `CACHE_STORE=database`; no se suma otro `Cache::lock`). **Solo** procesa las áreas sprint
  cuyo último sprint tiene `end_date <= now()`; si no, cada hora nacería un sprint nuevo.
- Action `CloseSprint`, **una sola transacción** por área:
  1. `lockForUpdate` sobre el área.
  2. Si ya existe el sprint N+1, no hace nada (idempotente).
  3. Crea "Sprint N+1" con `start_date = end_date anterior`, `end_date = start + sprint_days`.
  4. Por cada tarea **abierta** del sprint viejo: soft delete del pivote en el sprint viejo y luego
     `AddTaskToGroups` al nuevo (sigue en el backlog por dependencias).
  5. Si algo falla, rollback completo: no queda un sprint a medias.
- Cada ejecución cierra **un** sprint por área; si el cron estuvo apagado, cada hora siguiente avanza uno.
- Botón "Cerrar sprint ahora" (permiso `groups.update`) que llama a la misma Action **sin** mirar la fecha.

Tests: cierre crea N+1 con fechas correctas; idempotencia; abiertas pasan y cerradas no; la tarea sigue
en el backlog; con `end_date` futuro el comando **no** crea N+1.

Producción: requiere el scheduler (`* * * * * php artisan schedule:run`).

---

## Fase 5 — Comentarios

Backend
- CRUD de comentarios de una tarea (solo quien la ve). Editar/borrar: el autor o `comments.delete`.
- Respuestas de **un solo nivel**: si el padre ya tiene `id_comment_response`, se rechaza (422).
- Menciones: llegan como **ids** del autocompletado; cada usuario debe poder ver la tarea
  (`Task::visibleTo`), si no 422. Se guardan en `comment_has_user` con `syncPivot`. Sin campanita ni correo.
- Visto: al abrir la tarea se buscan los `comment_views` existentes del usuario y se insertan solo los
  que faltan (una inserción masiva). No se agrega índice nuevo.

Frontend: lista de comentarios en el detalle, caja con autocompletado `@`, responder, "visto por".
Adjuntos cuando exista la Fase 6.

Tests: mención a quien no ve la tarea → 422; responder a una respuesta → 422; visto sin duplicados.

---

## Fase 6 — Archivos y módulo de Documentos

Backend
- Modelo `File` + trait `HasFiles` con **`belongsToMany`** (no `morphToMany`: en Laravel 13 ese método
  fuerza la columna `{nombre}_type` y la tabla usa `model_name`/`id_model`):
  `belongsToMany(File::class, 'model_has_file', 'id_model', 'id_file')->withPivotValue('model_name', $this->getMorphClass())->withPivot('id_project')->withTimestamps()->wherePivotNull('deleted_at')`.
  `withPivotValue` filtra **y** llena `model_name` al adjuntar (`wherePivot` solo filtra).
- Cada dueño (tarea, comentario, respuesta, grupo) implementa `projectId(): int`; `HasFiles` lo usa para
  llenar `id_project` al adjuntar.
- Subida: disco privado configurable por `.env` (local o S3), nombre en servidor = UUID, validación de
  tamaño, extensión **y** MIME desde `config/arena.files`.
- Descarga por controlador con Policy (quien ve el dueño), `Content-Disposition: attachment` salvo
  imágenes (inline). Sin URL pública.
- **Documentos del proyecto**: listado de `model_has_file` con ese `id_project` (tareas, comentarios,
  respuestas y carpetas), filtros por origen, tipo y fecha.
- Carpetas: área `document` + sus grupos; subir archivos directo a una carpeta.

Frontend: `FileUploader.vue` (arrastrar y soltar, progreso), `FileList.vue`, página "Documentos".

Tests: sin acceso al proyecto no descarga (403); `id_project` y `model_name` se llenan solos; MIME no
permitido → 422.

---

## Fase 7 — Formularios dinámicos

Migración nueva: `forms.task_counter` (unsigned int, default 0).

Backend
- **Constructor** (CRUD `forms` en la empresa): nombre, descripción, público/cerrado, grupo y estado
  destino (mismo proyecto), `task_name_base`, usuarios permitidos (misma empresa, si es cerrado),
  campos con tipo, requerido, orden y opciones.
- Validaciones: máximo **un** campo `task_name`; `options` exige opciones; `model_attribute` exige
  `id_model_attribute` y **solo se permite en formularios cerrados**.
- **Catálogo `model_attributes`**: sembrado desde lista blanca `config/arena.form_model_attributes`
  (ej. `users.full_name`, `teams.name`, `projects.name`). Nunca columnas sensibles. Las opciones se
  listan con el aislamiento de la empresa del formulario.
- **Página** `GET /f/{uuid}` y `POST /f/{uuid}` (sin layout de la app):
  - El formulario se busca por uuid **sin el scope de empresa**
    (`Form::withoutGlobalScope(...)`), porque un usuario logueado de otra empresa también puede llenar
    un formulario público.
  - Público: sin login, `throttle` y honeypot.
  - Cerrado: requiere login y estar en `user_has_form`.
  - El campo `task_name` se ve como un campo normal.
- Action `SubmitForm` (una transacción):
  1. Valida respuestas según tipo/requerido (reglas armadas desde `AttributeType`).
  2. `lockForUpdate` sobre el formulario, incrementa `task_counter`.
  3. Nombre `Base:Respuesta1` (sin ceros); si no hay campo `task_name`, `Base:1`.
  4. `CreateTask` en el grupo y estado del formulario. El proyecto sale del grupo del formulario ya
     cargado, **sin volver a filtrar** por la empresa de quien llena (el scope de `Project` escondería el
     proyecto a un usuario logueado de otra empresa). Por eso `CreateTask` recibe el proyecto/grupo/estado
     resueltos y el creador como parámetro opcional, en vez de leerlos con scope.
     Creador en `task_has_user` **solo** si el usuario logueado es de la misma empresa del formulario;
     invitado o usuario de otra empresa → tarea sin creador (si no, el vínculo le daría acceso a la tarea).
  5. Guarda `responses` (texto, `id_option` o id del registro para `model_attribute`); archivos `bin`
     con `HasFiles` sobre la respuesta.
- Las respuestas se ven en el detalle de la tarea.

Frontend: constructor (lista de campos ordenable), vista previa, copiar link, página pública responsive.

Tests: consecutivo y nombre correctos (con y sin `task_name`); cerrado rechaza usuario no permitido;
usuario logueado de otra empresa envía formulario público → tarea creada **sin** creador;
`model_attribute` en público → 422; `bin` crea archivo; tarea en grupo/estado configurado.

---

## Fase 8 — Dashboard

- "Mis tareas" (responsable, abiertas), vencidas, próximas a vencer, sprint actual por proyecto.
- Solo consultas con los scopes `visibleTo`; sin gráficos complejos.

---

## Fase 9 — Logs y envío de errores a Sentry (pedido del usuario)

**Objetivo:** que cada error quede registrado con contexto suficiente para entenderlo y que llegue a
Sentry para enterarse sin revisar archivos del servidor.

Backend
- **Sentry:** paquete oficial `sentry/sentry-laravel`. Integración en `bootstrap/app.php` con
  `Integration::handles($exceptions)` (patrón actual de `withExceptions`). Configuración solo por `.env`:
  `SENTRY_LARAVEL_DSN`, `SENTRY_ENVIRONMENT`, `SENTRY_TRACES_SAMPLE_RATE` (0 por defecto, sin tracing en
  el MVP), `SENTRY_SEND_DEFAULT_PII=false`. Sin DSN no envía nada (local y tests quedan limpios).
- **Contexto sin datos sensibles:** middleware que agrega al `Context` de Laravel el `user_id`, `company_id`
  y un `request_id` (UUID por request, también en header `X-Request-Id`). Ese contexto viaja a los logs y
  a Sentry (`Sentry\configureScope` con `id` de usuario y tag `company_id`; **sin email ni nombre**).
- **No reportar ruido:** 404, 403, validación (422), `TokenMismatch` y throttling ya no se reportan por
  defecto en Laravel; se verifica y se agrega `throttle` de reportes para no saturar la cuota.
- **Logs:** canal `stack` con `daily` (rotación `LOG_DAILY_DAYS=14`) + canal `sentry_logs` para nivel
  `error` en adelante. JSON formatter en producción para poder buscar por `request_id`.
- **Errores de comandos y colas:** el comando `arena:rollover-sprints` (Fase 4) y jobs reportan con
  `report()` y contexto del área/sprint; el scheduler usa `onFailure` para reportar.
- **Página de error en español** (`resources/js/pages/Error.vue` con Inertia) que muestra el `request_id`
  para que el usuario lo comparta con soporte.

Frontend
- `@sentry/vue` inicializado en `app.ts` solo si existe `VITE_SENTRY_DSN`; mismo `environment`; sin
  session replay ni PII. Usuario identificado solo por `id`.
- Subida de sourcemaps: opcional, solo si se define `SENTRY_AUTH_TOKEN` en CI (ver pregunta P16).

Tests: con `Sentry` falso/sin DSN no rompe; el middleware agrega `request_id` al `Context` y al header;
una excepción no controlada genera log con `user_id` y `company_id`.

Producción: configurar `SENTRY_LARAVEL_DSN`, `VITE_SENTRY_DSN` y `SENTRY_ENVIRONMENT` en el servidor.

---

## 3. Decisiones cerradas

| # | Decisión |
|---|---|
| P1 | `projects.view-all` y `tasks.view-all` ven todo dentro de su empresa. `companies.view-all` ve otras empresas. |
| P2 | Roles globales; su CRUD solo con `companies.view-all`. |
| P3 | El admin escribe la contraseña inicial con las reglas de Fortify. Sin correo en el MVP. |
| P4 | Tareas abiertas pasan al sprint nuevo y siguen en el backlog. |
| P5 | Una sola área sprint por proyecto. |
| P6 | Quitar del sprint no quita del backlog. |
| P7 | Dependencias de tareas solo dentro del mismo proyecto. |
| P8 | Lista y tablero; arrastrar solo cambia el estado. |
| P9 | Sin campanita ni correo; la mención queda en `comment_has_user`. |
| P10 | `Base:Respuesta1`, columna `forms.task_counter`. Sin `task_name`: `Base:1`. |
| P11 | `model_attribute` solo en formularios cerrados. |
| P12 | `status.color` y `status.position` en la Fase 2. |
| P13 | PHPUnit (como los tests existentes). No se pasa a Pest. |
| P14 | Sin tiempo real ni polling. |
| T1 | Toda la interfaz visible en español (no rutas ni código). Hecho como ajuste de la Fase 0. |

| P15 | Sí a auditoría (quién creó/editó/borró qué) → **Fase 10** aparte. |
| P16 | Sí: sourcemaps del frontend a Sentry, solo en CI con `SENTRY_AUTH_TOKEN`. |
| P17 | No: sin performance/tracing (`traces_sample_rate=0`). |

## Fase 10 — Auditoría de cambios (P15)

- Paquete `spatie/laravel-activitylog` (estándar, se integra con Spatie Permission que ya usamos).
- Trait `LogsActivity` en modelos de negocio (Company, User, Team, Project, Status, Area, Group, Task,
  Comment, Form): registra creado/editado/borrado/restaurado con valores antes/después (`logOnlyDirty`),
  quién lo hizo y la empresa (propiedad `id_company` en el log para filtrar por empresa).
- Nunca se registran contraseñas ni tokens (`logExcept`).
- Vínculos (teams, responsables, grupos) se registran como evento en el modelo padre desde
  `syncPivot`/`attachWithoutDuplicating` (un solo punto).
- Pantalla "Actividad" (permiso nuevo `activity.view`) filtrada por empresa, y pestaña "Actividad" en el
  detalle de la tarea (como ClickUp).
- Limpieza programada `activitylog:clean` con días desde `.env` (`ACTIVITY_LOG_DAYS`, por defecto 365).
- Tests: un cambio queda registrado con usuario y empresa; usuario de otra empresa no ve ese log;
  la contraseña no aparece en el log.

## 4. Orden y entregables

Fase 0 → 1 → 2 → 3 → 4 → 5 → 6 → 7 → 8 → 9 → 10. Cada fase termina con checks verdes, reporte en
`.plans/results/arena-mvp/fase-<n>-<nombre>.md`, explicación simple al usuario y pregunta para seguir.
Al terminar todo, mover `.plans/context/arena-mvp/` a `.plans/context/complete/`.

## 5. Hallazgos del auditor: qué se aplicó y qué se ajustó

Aplicados tal cual: aislamiento solo con usuario logueado; `id_company` del request solo con
`companies.view-all`; archivos con `belongsToMany` (verificado en
`vendor/.../MorphToMany.php`: `$this->morphType = $name.'_type'`); `projectId()` en cada dueño;
validar MIME y `Content-Disposition`; cierre de sprint en una transacción con `lockForUpdate`, uno por
ejecución, sin `Cache::lock` extra; mover tarea = soft delete del pivote + `AddTaskToGroups`;
`attachWithoutDuplicating` compartido; validación de misma empresa en cada vínculo (test 422 en Fase 1);
CRUD de roles solo con `companies.view-all`; visibilidad en un solo scope usado por listado y Policy;
Fase 0 de Vue reducida a lo que usa la Fase 1; búsqueda dentro de `where(fn)`; estados con
`color`/`position` y 422 al borrar con tareas; una sola área sprint en el Form Request; comentarios de
un nivel, menciones por ids, visto sin índice nuevo; formularios con `task_counter` + `lockForUpdate`,
`Base:Respuesta1`, `Base:1`; todas las decisiones P1–P14.

Ajustados (con justificación):
1. **`withPivotValue` en vez de `wherePivot`** para `model_name`: `wherePivot` solo filtra; al adjuntar
   habría que pasar `model_name` a mano en cada llamada. `withPivotValue` filtra y lo llena solo
   (verificado en `BelongsToMany::withPivotValue`).
2. **Formulario público sin global scope**: con el scope "solo con usuario logueado", un usuario
   logueado de **otra** empresa recibiría 404 en un formulario público. La ruta `/f/{uuid}` resuelve el
   formulario con `withoutGlobalScope` y la autorización (público/cerrado) la hace la Policy.
3. **Regla reutilizable `BelongsToSameCompany`**: el auditor pide validar misma empresa en cada vínculo;
   para no repetir la consulta en cada Form Request se centraliza en una sola regla de validación.

No se descartó ningún hallazgo.

### Segunda auditoría (aplicada completa)

El auditor confirmó los 3 ajustes anteriores (`withPivotValue` escribe la columna al adjuntar vía
`baseAttachRecord`). Huecos cerrados:
1. **Fase 4:** el comando solo cierra áreas con último sprint `end_date <= now()`; el botón manual no
   mira la fecha. Test con `end_date` futuro. (La versión 1 del plan lo tenía y la versión 2 lo perdió.)
2. **Fase 7:** `SubmitForm` no re-lee el proyecto con scope; `CreateTask` recibe proyecto/grupo/estado ya
   resueltos. Creador solo si es de la misma empresa del formulario. Test con usuario de otra empresa.
3. **Fase 1:** solo `companies.view-all` pone/quita roles que contienen `companies.view-all`; `User` sin
   trait, `id_company` del logueado salvo `companies.view-all`. Test de escalamiento.
