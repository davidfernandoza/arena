# Fase 10 — Auditoría de cambios (último paso del plan arena-mvp)

## 0. Plan utilizado

`.plans/context/arena-mvp/plan.md` (movido a `.plans/context/complete/arena-mvp/plan.md` al terminar),
sección "Fase 10" (decisión P15: sí a la auditoría).

## 1. Qué se pidió, qué se hizo y por qué

- **Historial de cambios** en empresas, usuarios, teams, proyectos, estados, áreas, grupos, tareas,
  comentarios y formularios: quién **creó, editó, eliminó o restauró** qué, cuándo, y en las ediciones
  **qué cambió (antes → después)**.
- **Vínculos también quedan registrados** (miembros de un team, grupos/teams/personas/dependencias de una
  tarea, menciones…), desde un solo punto del código, así no se escapa ninguno.
- **Nunca se guardan** contraseñas, tokens ni códigos de dos factores.
- **Pantalla "Actividad"** (menú, permiso nuevo "Ver la actividad de su empresa"): lista con filtros por
  módulo, persona y nombre. Solo muestra lo de tu empresa (el super-administrador ve todo).
- **Sección "Actividad" en cada tarea**: los últimos cambios de esa tarea (visible para quien ve la tarea).
- **Sin borrado del historial:** por la regla del sistema (soft delete en todo, no se borra nada), no se
  programó la limpieza automática que proponía el plan.
- El rol **administrador** (empresa) recibió solo el permiso nuevo; el seeder ahora le agrega
  automáticamente los permisos que se creen en el futuro sin pisar sus cambios.

## 2. Archivos

**Creados**
- Migración `2026_11_30_221544_create_activity_log_table.php` (paquete + `id_company` + soft delete + índice).
- `app/Models/Activity.php` (modelo propio con `scopeVisibleTo`).
- `app/Models/Concerns/RecordsActivity.php` (opciones, empresa, etiqueta y `logRelationChange`).
- `app/Http/Requests/ActivityFilterRequest.php`, `app/Http/Resources/ActivityResource.php`,
  `app/Http/Controllers/ActivityController.php`, `lang/es/activity.php`.
- Vue: `components/activity/ActivityItem.vue`, `pages/activity/Index.vue`.
- `tests/Feature/ActivityTest.php`.

**Editados**
- Modelos `Company, User, Team, Project, Status, Area, Group, Task, Comment, Form`: usan `RecordsActivity`.
- `app/Models/Concerns/SyncsSoftDeletePivots.php`: nuevo `softDetach()` y registro de vínculos.
- `app/Actions/Tasks/SaveTaskRelations.php`, `app/Actions/Sprints/CloseSprint.php`, `app/Models/Task.php`:
  usan `softDetach()` (antes actualizaban el pivote a mano y no quedaba en la auditoría).
- `app/Providers/AppServiceProvider.php`: alias `company`, `status`, `area`, `form` en el morph map.
- `config/activitylog.php` (modelo propio), `config/arena.php` (`activity.hidden`, `activity.task_limit`,
  permiso `activity.view`), `lang/es/permissions.php`.
- `database/seeders/RolesAndPermissionsSeeder.php`: permisos nuevos → rol administrador.
- `app/Http/Controllers/TaskController.php`: prop `activity` de la tarea abierta.
- `routes/web.php`: `GET /activity`. Vue: `pages/tasks/Index.vue`, `composables/useMainNavigation.ts`,
  `types/models.ts`.
- `composer.json/lock`: `spatie/laravel-activitylog` v5.

**Base de datos local:** tabla creada; permisos re-sembrados (super-administrador 52, administrador 51).

## 3. Reglas

- `GET /activity`: permiso `activity.view`; filtro por empresa (`id_company`), módulo (`log_name` =
  alias del modelo), persona (`causer`) y nombre (`properties->label`).
- Cada registro guarda `id_company` (empresa del registro auditado, incluso vía proyecto) y
  `properties.label` (nombre legible aunque luego se borre).

## 4. Verificaciones

- `php artisan test`: 115 pasan, 2 saltados. Nuevos: 4 tests (edición con quién, empresa y antes/después;
  vínculos agregados y quitados; contraseña nunca registrada; pantalla solo de la empresa + 403 sin permiso).
- `phpstan` 0, `pint` OK, `vue-tsc` OK, `vp lint` OK, `npm run build` OK.

## 5. Pendientes, riesgos y desde dónde seguir

- Los cambios de campos que son ids (ej. estado, proyecto) se muestran como número, no como nombre.
- El historial crece sin límite (decisión: no borrar). Si algún día pesa, se puede archivar a otra tabla.
- **El plan `arena-mvp` quedó completo.** Siguientes pasos posibles: `.plans/context/antivirus/plan.md`
  y `.plans/context/post-mvp/plan.md` (cada uno con sus preguntas).

## 6. Sección técnica

- spatie/laravel-activitylog v5: trait `Spatie\Activitylog\Models\Concerns\LogsActivity`; columnas
  `attribute_changes` (attributes/old) y `properties`; hook `beforeActivityLogged($activity, $event)` en el
  sujeto para poner `id_company` y `label`.
- `RecordsActivity::getActivitylogOptions()`: `logFillable()->logOnlyDirty()->logExcept(hidden)->dontLogEmptyChanges()->useLogName(alias)`.
- `SyncsSoftDeletePivots` declara `abstract logRelationChange()` → todo modelo con pivotes debe usar `RecordsActivity`.
  `attachWithoutDuplicating` registra restaurados+nuevos; `softDetach` registra los quitados; `syncPivot` usa ambos.
- `Activity` propio en `config/activitylog.php` (`activity_model`) con `SoftDeletes` y `scopeVisibleTo`.
- Seeder: `$newPermissions` = creados en esta ejecución (sin el de plataforma) → `givePermissionTo` al rol administrador existente.
