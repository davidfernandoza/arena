# Fase 2 — Proyectos, estados, áreas y grupos (+ rol administrador de empresa)

## 0. Plan utilizado

`.plans/context/arena-mvp/plan.md`, sección "Fase 2". Pedido adicional del usuario antes de la fase:
"quiero que el role de las empresas sea otro… el administrador es el que puede hacer todo en el sistema".

## 1. Qué se pidió, qué se hizo y por qué

- **Rol nuevo "administrador de empresa":** tiene todos los permisos menos "ver y administrar todas
  las empresas". "administrador" sigue siendo quien hace todo en el sistema. El nombre se puede
  cambiar en `.env` (`ARENA_COMPANY_ADMIN_ROLE`). El seeder lo crea una sola vez; después se edita
  desde la pantalla Roles sin que el seeder lo pise.
- **Proyectos:** lista (solo los de tus teams, o todos si tienes "ver todos los proyectos"), crear con
  teams, editar, eliminar. Al crear, el proyecto ya trae 3 estados (Por hacer, En progreso, Cerrado) y
  un área "Backlog" con el grupo "Todas las tareas".
- **Página del proyecto** con dos pestañas:
  - **Estados:** nombre, color, orden, si significa "cerrado" y descripción. No se borra un estado con
    tareas ni el último estado.
  - **Áreas y grupos:** áreas general / sprints / documentos. Un proyecto solo puede tener un área de
    sprints (con sus días). El tipo no se cambia después. En cada grupo se elige "copiar sus tareas a"
    otros grupos (dependencias), y el sistema rechaza ciclos (A→B→A).
- **Menú:** nuevo item "Proyectos".

## 2. Archivos

**Creados**
- Migración `2026_11_30_164802_add_color_and_position_to_status_table.php` (color, position + índice).
- Modelos `Project`, `Status`, `Area`, `Group`, `Task` (Task mínimo; se completa en Fase 3).
- `app/Actions/Projects/CreateProject.php`.
- Policies `ProjectPolicy`, `ProjectChildPolicy` (base), `StatusPolicy`, `AreaPolicy`, `GroupPolicy`.
- Requests `ProjectRequest`, `StatusRequest`, `AreaRequest`, `GroupRequest` y trait
  `Concerns/AuthorizesProjectChild.php`.
- Resources `Project`, `Status`, `Area`, `Group`.
- Controladores `ProjectController`, `StatusController`, `AreaController`, `GroupController`.
- `database/factories/ProjectFactory.php`, `lang/es/areas.php`.
- Vue: `pages/projects/{Index,Show}.vue`, `components/projects/{StatusesPanel,AreasPanel}.vue`,
  shadcn `ui/tabs`, `ui/textarea`.
- `tests/Feature/ProjectManagementTest.php`.

**Editados**
- `config/arena.php`: `company_admin_role`, `default_statuses`, `default_backlog`, `sprint_days_max`.
- `database/seeders/RolesAndPermissionsSeeder.php`: crea el rol administrador de empresa.
- `tests/Concerns/CreatesUsersWithRoles.php`: `companyAdmin()` usa el rol sembrado.
- `app/Http/Controllers/Controller.php`: `redirectWithSuccess()`.
- `routes/web.php`: `projects` + anidados `projects.statuses|areas|groups` con `scopeBindings()`.
- `resources/js/types/models.ts`, `composables/useMainNavigation.ts`.

**Base de datos local:** migración aplicada; seeder de roles re-corrido (rol "administrador de empresa" con 50 permisos).

## 3. Rutas y reglas

- `GET /projects`, `POST /projects`, `GET|PUT|DELETE /projects/{project}`.
- `POST|PUT|DELETE /projects/{project}/statuses/{status}`, `/areas/{area}`, `/groups/{group}`.
  Un estado/área/grupo de otro proyecto en la URL → **404** (scoped bindings).
- Visibilidad única: `Project::scopeVisibleTo()` (listado) y `Project::isVisibleTo()` (policies).
  Sin team y sin `projects.view-all` → **403** en la página del proyecto.
- Validaciones: team de otra empresa (422), segunda área sprint (422), cambiar tipo de área (422),
  crear grupo en área sprint (422), dependencia fuera del proyecto (422), ciclo (422), borrar estado con
  tareas o último estado (422).
- `Group::reachableFrom()` recorre dependencias en cadena con visitados; se reutilizará en Fase 3 para copiar tareas.

## 4. Verificaciones

- `php artisan test`: 73 pasan, 2 saltados. Nuevos: 9 tests de proyectos.
- `phpstan` 0, `pint` OK, `vue-tsc` OK, `vp lint` OK, `npm run build` OK.

## 5. Pendientes, riesgos y desde dónde seguir

- El menú lateral muestra "Proyectos"; el árbol proyecto → áreas → grupos en el menú se hará con la
  vista de tareas (Fase 3).
- Las áreas de sprint se pueden crear, pero los sprints (Sprint 1, 2…) se generan en la Fase 4.
- El orden de estados se edita con un número; arrastrar para ordenar no está en el MVP.
- **Continuar desde:** Fase 3 (tareas).

## 5.1 Cambio posterior: nombres de roles

Pedido: "quiero que el administrador de empresas se llame solo administrador y el actual administrador
se llame super-administrador".

- `super-administrador` (config `arena.super_admin_role`): todo el sistema. Antes "administrador".
- `administrador` (config `arena.company_admin_role`): su empresa. Antes "administrador de empresa".
- Ambos son **roles de sistema**: no se borran ni se renombran (`Role::isSystem()`, antes `isAdmin()`;
  el front recibe `is_system` y muestra la etiqueta "Sistema").
- Migración de datos `2026_11_30_171534_rename_system_roles.php`: renombra los roles existentes sin
  perder asignaciones (solo si el nombre nuevo está libre). Aplicada en la BD local: tu usuario quedó
  como super-administrador.
- Tests: 73 pasan; nuevo caso "los dos roles de sistema no se pueden borrar".

## 6. Sección técnica

- `ProjectChildPolicy` recibe `(User, Project)`; uso: `Gate::authorize('delete', [Status::class, $project])`.
  `AuthorizesProjectChild` hace lo mismo en `authorize()` de los requests (update si el modelo está en la ruta).
- Scoped bindings: `{status}` → `$project->statuses()`, `{area}` → `areas()`, `{group}` → `groups()` (HasManyThrough).
- `AreaRequest`: tipo solo al crear (`prohibited` al editar); `Rule::unique(Area::class,'type')->where(id_project)->withoutTrashed()` cuando es sprint.
- `GroupRequest`: `id_area` debe ser del proyecto y no sprint (`whereNot('type','sprint')`); `out_groups.*` ∈ grupos del proyecto; ciclo en `after()` con `Group::wouldCreateCycle()`.
- Rol empresa: `Role::firstOrCreate` + `wasRecentlyCreated` para no sobrescribir cambios hechos en la UI.
- Front: `setLayoutProps` (Inertia v3) para breadcrumbs dinámicos en `projects/Show`.
- shadcn CLI: de nuevo escribió `from "cn"` y agregó la dependencia `cn`; se corrigió igual que en Fase 0.
