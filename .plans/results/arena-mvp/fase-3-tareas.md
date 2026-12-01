# Fase 3 — Tareas

## 0. Plan utilizado

`.plans/context/arena-mvp/plan.md`, sección "Fase 3" (con ajustes de la segunda auditoría:
`CreateTask` recibe proyecto/estado resueltos y creador opcional).

## 1. Qué se pidió, qué se hizo y por qué

- **Pantalla de tareas por proyecto** (clic en el nombre del proyecto):
  - A la izquierda, las áreas y sus grupos (Backlog → "Todas las tareas", etc.) para filtrar.
  - Filtros: texto, abiertas/cerradas, estado, prioridad y responsable (quedan en la URL).
  - Dos vistas: **Lista** (agrupada por estado) y **Tablero** (columnas por estado; arrastrar una
    tarjeta solo cambia su estado).
  - Crear/editar en panel lateral: nombre, estado, prioridad, fechas, horas, grupos, responsables,
    personas vinculadas, teams, "depende de" y descripción. Se muestra quién la creó.
- **Quién ve una tarea** (una sola regla para listado y permisos): está vinculado a ella, o está en un
  team de la tarea, o en un team del proyecto, o tiene "ver todas las tareas". Siempre dentro de su empresa.
- **Copia automática entre grupos:** si un grupo copia a otro (ej. Sprint → Backlog), la tarea queda en
  ambos. Quitarla del sprint no la saca del backlog. Volver a meterla no crea filas repetidas.
- **Protecciones:** no se puede vincular gente/teams de otra empresa, ni un estado/grupo/tarea de otro
  proyecto, ni hacer dependencias en círculo.
- **Corrección de la Fase 2:** los datos sueltos (un proyecto, una lista de estados) llegaban al
  navegador envueltos en `{ data: ... }` y la página de configuración del proyecto los esperaba planos.
  Se arregló para toda la app (`JsonResource::withoutWrapping()`); las listas paginadas no cambian.

## 2. Archivos

**Creados**
- `app/Support/DependencyGraph.php`: recorrido en cadena y detección de ciclos (grupos y tareas).
- `app/Actions/Tasks/{AddTaskToGroups,SaveTaskRelations,CreateTask}.php`.
- `app/Policies/TaskPolicy.php`.
- `app/Http/Requests/{TaskRequest,TaskStatusRequest,TaskFilterRequest}.php`.
- `app/Http/Resources/TaskResource.php`, `app/Http/Controllers/TaskController.php`.
- `database/factories/TaskFactory.php`, `lang/es/tasks.php`.
- Vue: `pages/tasks/Index.vue`, `components/tasks/{TaskForm,TaskList,TaskBoard,TaskCard,PriorityBadge}.vue`,
  `composables/useUrlQuery.ts`.
- `tests/Feature/TaskManagementTest.php`.

**Editados**
- `app/Models/Task.php`: relaciones (users con banderas, teams, groups, dependencies), `scopeVisibleTo`,
  `isVisibleTo`, `scopeFilter`, `wouldCreateCycle`, `syncLinkedUsers`.
- `app/Models/Group.php`: usa `DependencyGraph` (`DEPENDENCIES_TABLE`).
- `app/Enums/TaskPriority.php`: `label()` y `options()`.
- `app/Providers/AppServiceProvider.php`: alias `task` en el morph map; `JsonResource::withoutWrapping()`.
- `config/arena.php`: `tasks_view_limit` (500, `.env` `ARENA_TASKS_VIEW_LIMIT`).
- `routes/web.php`: `projects.tasks` (index/store/update/destroy) + `PATCH .../tasks/{task}/status`.
- `resources/js/components/common/{DataTable,ConfirmDelete}.vue`: usa `useUrlQuery`; evento `deleted`.
- `resources/js/pages/projects/{Index,Show}.vue`: enlaces a tareas.
- `resources/js/types/models.ts`: `TaskRow`, `TaskFilters`, `TaskPriority`, `UserRef`.
- `tests/Feature/ProjectManagementTest.php`: props sin `data` tras el cambio de wrapping.

## 3. Rutas y reglas

| Ruta | Regla |
|---|---|
| `GET /projects/{project}/tasks` | `tasks.view` + ve el proyecto o alguna tarea suya en él |
| `POST /projects/{project}/tasks` | `tasks.create` + ve el proyecto |
| `PUT/DELETE /projects/{project}/tasks/{task}` | `tasks.update/delete` + ve la tarea |
| `PATCH /projects/{project}/tasks/{task}/status` | `tasks.update` + ve la tarea; estado del mismo proyecto |

- Tarea de otro proyecto en la URL → 404 (scoped binding).
- Crear exige al menos un grupo. Responsables/vinculados/teams: misma empresa del proyecto (422).
- Estado y dependencias: del mismo proyecto (422). Ciclo de dependencias (422).
- Si hay más de 500 tareas con el filtro, se muestran 500 y un aviso.

## 4. Verificaciones

- `php artisan test`: 80 pasan, 2 saltados. Nuevos: 7 tests (creador, copia a grupos out, quitar del
  sprint mantiene backlog y restaura sin duplicar, 5 caminos de visibilidad + otra empresa, página de un
  usuario vinculado, vínculos de otra empresa/proyecto, ciclo, tablero).
- `phpstan` 0, `pint` OK, `vue-tsc` OK, `vp lint` OK, `npm run build` OK.

## 5. Pendientes, riesgos y desde dónde seguir

- ~~El tablero no permite ordenar tarjetas dentro de una columna~~ → resuelto en la Fase 4 (`tasks.position`).
- ~~Tope de 500 por filtro~~ → resuelto en la Fase 4: las más viejas pasan a "Tareas antiguas" (paginado).
- Las fechas usan el selector nativo del navegador.
- No se probó manualmente en navegador; sí con tests HTTP que renderizan las props.
- **Continuar desde:** Fase 4 (sprints automáticos), que usará `AddTaskToGroups`.

## 6. Sección técnica

- `Task::scopeVisibleTo`: `whereHas('project')` (aplica `CompanyScope` de Project con usuario logueado) +
  OR (`users` vinculado | `teams` ∩ teams del usuario | `project.teams` ∩ teams del usuario), salvo `tasks.view-all`.
- `task_dependencies`: fila (in, out) = "out depende de in". `Task::dependencies()` = belongsToMany(self,
  id_task_out → id_task_in). Ciclo si alguna dependencia nueva es alcanzable desde la tarea siguiendo in→out.
- `Task::syncLinkedUsers()`: conserva siempre al creador (`is_creator`), soft-delete de los quitados,
  `attachWithoutDuplicating` y reescritura de `is_responsible`. `TaskResource` separa responsables,
  vinculados (no responsables y no creador) y creador.
- `SaveTaskRelations`: clave ausente = no tocar esa relación; grupos: soft-delete de los desmarcados +
  `AddTaskToGroups` (agrega in + alcanzables).
- `CreateTask::handle(Project, Status, attributes, relations, ?User)`: no consulta con scopes; listo para `SubmitForm` (Fase 7).
- `TaskFilterRequest::filters()` tipa los filtros para `Task::scopeFilter()` (reutilizable en el dashboard).
- `JsonResource::withoutWrapping()`: recursos sueltos y colecciones planas; paginados conservan `data/links/meta`.
- Front: `useUrlQuery().visit()` elimina claves vacías y hace `router.get` con `preserveState`.
- Bash heredoc del entorno a veces pierde `\\` en scripts Python: usar scripts escritos con Write en el scratchpad.
