# Esquema base de datos (ER Arena) + seeder inicial

## 0. Plan o prompt inicial

No hubo plan. Prompt del usuario (resumen): revisar `.plans/resource/diagrams/ER_arena.drawio`, crear
migraciones y seeder (empresa Panthera, team Desarrollo, usuario `david.torres@pantherahub.com` /
`123456789`, rol administrador con todos los permisos). Proyecto Laravel + Inertia + Vue + shadcn,
MySQL InnoDB, Spatie roles/permisos, `created_at`/`updated_at` + soft delete en todo, multi empresa.

## 1. Qué se pidió, qué se hizo y por qué

- **Pedido:** crear la base del proyecto (clon interno de ClickUp) con la base de datos del diagrama.
- **Hecho:**
  1. Se creó el proyecto con el *starter kit* oficial de Laravel para Vue (Laravel 13.44, Inertia v3,
     Vue 3, shadcn-vue, Fortify, Wayfinder). Laravel ya no tiene versiones "LTS"; se usó la última estable.
  2. Se instaló `spatie/laravel-permission` (v8.5).
  3. Se crearon migraciones para las 24 tablas del diagrama + la tabla nueva `comment_views`.
  4. Todas las tablas de negocio tienen `created_at`, `updated_at` y `deleted_at` (soft delete).
  5. MySQL con motor InnoDB forzado en `config/database.php`.
  6. Seeder que crea permisos, rol `administrador`, empresa, team y el usuario administrador.
- **Por qué** las decisiones extra están en la sección 3.

## 2. Archivos creados, editados, movidos o eliminados

**Creados**
- Todo el esqueleto Laravel (app, config, routes, resources, tests, etc.) desde `laravel/vue-starter-kit`.
- `app/Enums/AreaType.php`, `TaskPriority.php`, `FormType.php`, `AttributeType.php`: opciones de los enums
  en un solo lugar (migraciones y luego validaciones/formularios las reusan).
- `app/Models/Company.php`, `app/Models/Team.php`: modelos mínimos que necesita el seeder.
- `database/factories/CompanyFactory.php`.
- `database/migrations/0001_01_00_000000_create_companies_table.php` (va antes de users).
- `database/migrations/2026_11_27_2300xx_*` (23 archivos, una tabla cada uno).
- `database/migrations/2026_11_27_224018_create_permission_tables.php` (publicada por Spatie).
- `config/arena.php`: datos del seed y lista de módulos/acciones de permisos.
- `config/permission.php` (publicado por Spatie, sin cambios).
- `database/seeders/RolesAndPermissionsSeeder.php`.
- `tests/Feature/DatabaseSeederTest.php`.

**Editados**
- `database/migrations/0001_01_01_000000_create_users_table.php`: `name` → `full_name`, `id_company`, soft delete.
- `app/Models/User.php`: `full_name`, `id_company`, `HasRoles`, `SoftDeletes`, relaciones `company()` y `teams()`.
- `database/factories/UserFactory.php`: `full_name` e `id_company`.
- `database/seeders/DatabaseSeeder.php`: seed de Panthera.
- `app/Actions/Fortify/CreateNewUser.php`, `app/Concerns/ProfileValidationRules.php`: `full_name`.
- `resources/js/types/auth.ts`, `components/AppHeader.vue`, `components/UserInfo.vue`,
  `pages/settings/Profile.vue`: `full_name`.
- `resources/js/pages/Welcome.vue`, `pages/auth/Login.vue`: se quitaron los links de registro.
- `app/Providers/FortifyServiceProvider.php`: se quitó la vista de registro.
- `config/fortify.php`: registro público deshabilitado (comentado con la razón).
- `config/database.php`: `engine => 'InnoDB'`.
- `.env` / `.env.example`: `APP_NAME=Arena`, locale `es`, MySQL `arena`, variables `SEED_*`.
- `.gitignore`: se agregó `/public/fonts-manifest.dev.json`.
- `tests/Feature/Auth/RegistrationTest.php`, `tests/Feature/Settings/ProfileUpdateTest.php`: `full_name`
  y borrar cuenta ahora es soft delete (`assertSoftDeleted`).

**Eliminados**
- `resources/js/pages/auth/Register.vue` (registro deshabilitado).
- `database/database.sqlite` (se usa MySQL).

## 3. Migraciones y decisiones relevantes

| Tabla | Notas |
|---|---|
| companies | `name` único. |
| users | `id_company` (restrict), `full_name`, `email` único. |
| teams, projects | `id_company`. |
| user_in_team, project_has_team, task_has_team, group_has_task, comment_has_user, user_has_form | Pivotes con `id`, timestamps y soft delete. |
| status | **Se agregó `id_project`** (el ER no tenía FK): cada proyecto tiene sus estados. `is_closed` = tarea cerrada. |
| areas | **Se agregó `id_project`** (el ER no tenía FK). `type` enum general/sprint/document, `sprint_days`. |
| groups | `start_date`, `end_date`; **se agregó `sprint_number`** para crear "Sprint N+1" sin depender del nombre. |
| group_dependencies | grupo in → grupo out (copia de tareas en group_has_task). |
| tasks | **Se agregó `priority`** (urgente, alta, normal, baja, borrar; default normal) según nota del ER. |
| task_has_user | `is_responsible`, `is_creator`. |
| task_dependencies | tarea in → tarea out. |
| comments | `id_comment_response` recursivo (null on delete). |
| comment_views | **Tabla nueva**: log de visto (id_comment, id_user, created_at = cuándo lo vio). |
| files | `name`, `server_name` único, `extension` (ER decía "extencion", se corrigió). |
| model_has_file | Polimórfica: `id_model` + `model_name`, `id_project` opcional para listar documentos del proyecto. |
| forms | `type` enum public/**closed** (ER decía "closet"), `uuid` único, `task_name_base`, grupo y estado iniciales. |
| model_attributes | `model`, `attribute_name_db` (ER decía "attibute_name_db"), `description`. |
| attributes | `type` enum del ER; **se agregaron `is_required` y `position`** (como formularios de ClickUp). |
| options | Opciones de un attribute tipo options. |
| responses | `id_task`, `id_attribute`, `id_option` y `id_user` opcionales, `response` texto opcional (bin usa files). |

Otras decisiones:
- Nombres de tablas y FKs **iguales al ER** (`id_company`, `status`, `model_has_file`...). En los modelos se
  indican las llaves explícitamente.
- Campos `description` en singular (el ER tenía `descriptions` en forms/attributes/model_attributes/options).
- Pivotes **sin índice único**: con soft delete un único (a,b) impediría volver a vincular; se usan índices
  compuestos y la app debe restaurar en vez de duplicar.
- Tablas de Spatie quedan como las publica el paquete (sin soft delete) para no romper el paquete.
- Permisos: `<modulo>.<accion>` para módulos companies, users, roles, teams, projects, areas, groups, status,
  tasks, comments, files, forms × view/create/update/delete, más `companies.view-all` (ver otras empresas).
  Total 49. Se editan en `config/arena.php`.
- Credenciales del admin vienen del `.env` (`SEED_ADMIN_EMAIL`, `SEED_ADMIN_PASSWORD`), no del código.
- Registro público deshabilitado: un usuario sin empresa rompería el aislamiento multi empresa.

## 4. Pruebas y verificaciones

- `migrate --seed` en BD temporal `arena_verify` (MySQL 8.4.7): todas las migraciones OK.
- Verificado en MySQL: empresa Panthera, team Desarrollo, usuario con email verificado, en el team,
  rol administrador con 49/49 permisos, contraseña `123456789` válida, `can('tasks.delete')` = true,
  todas las tablas InnoDB.
- Seeder corrido dos veces: no duplica (idempotente).
- `migrate:fresh --seed` y `migrate:rollback` completos OK. BD temporal eliminada después.
- `php artisan test`: 41 pasan, 2 saltados (registro deshabilitado).
- `phpstan`: 0 errores. `pint`: OK. `vue-tsc`: OK. `npm run build`: OK.

## 5. Pendientes, limitaciones, riesgos y punto de continuación

- **La BD `arena` del .env ya existía con tablas de otro esquema** (backlogs, sprints, media, etc.). No se
  tocó. Para usarla hay que correr `php artisan migrate:fresh --seed` (borra esas tablas) o usar otra BD.
- Modelos solo de Company, Team y User. El resto de modelos, policies, scopes por empresa y CRUDs vienen
  en los siguientes pasos.
- Falta: lógica de sprints (cierre automático y "Sprint N+1"), copia por group_dependencies, numeración
  de tareas creadas por formularios, catálogo inicial de model_attributes.
- `npm run check` reporta formato en archivos fuera de código (.plans, AGENTS.md, .claude...). No se tocaron.
- **Continuar desde:** crear modelos + CRUD del primer módulo que pida el usuario (probablemente empresas/usuarios/teams).

## 6. Sección técnica (para el siguiente agente)

- Stack: Laravel 13.44.1, PHP 8.4.15, inertiajs/inertia-laravel ^3, Vue 3 + reka-ui (shadcn-vue), Fortify ^1.37,
  Wayfinder ^0.1, spatie/laravel-permission ^8.5, vite-plus (`vp`), PHPUnit 12 (no Pest), Larastan.
- Spatie sin teams (`teams => false`). Aislamiento por empresa debe hacerse con scope en `users.id_company`;
  bypass con permiso `companies.view-all`.
- `DatabaseSeeder` usa `WithoutModelEvents`: Spatie no limpia caché al crear permisos, por eso
  `RolesAndPermissionsSeeder` sincroniza con modelos (no nombres). Mantener así.
- Relaciones belongsToMany sobre pivotes con soft delete usan `->wherePivotNull('deleted_at')` y `withTimestamps()`.
  Para "desvincular" hay que actualizar `deleted_at` en el pivote (o usar un modelo Pivot con SoftDeletes).
- Polimórfico de archivos: `morphMany(File::class... )` no aplica directo; usar `morphToMany(File::class, 'model', 'model_has_file', 'id_model', 'id_file')` con `model_name` como columna de tipo (requiere nombres custom: `morphToMany($related, $name, $table, $foreignPivotKey, $relatedPivotKey)` + `morphType` → considerar `Relation::enforceMorphMap` para guardar alias cortos en `model_name`).
- Enums PHP en `app/Enums` con `values()`; usar `Rule::enum()` en Form Requests.
- Migraciones generadas con una sola convención: FK requeridas `cascadeOnDelete` salvo `tasks.id_status`,
  `forms.id_group`, `forms.id_status`, `users.id_company` (restrict). FK opcionales `nullOnDelete`.
- Pasos para dejar la BD local: `php artisan migrate:fresh --seed` (confirmar con el usuario: borra la BD `arena`).
