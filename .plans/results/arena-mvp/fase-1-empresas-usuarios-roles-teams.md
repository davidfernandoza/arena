# Fase 1 — Empresas, usuarios, roles y teams

## 0. Plan utilizado

`.plans/context/arena-mvp/plan.md`, sección "Fase 1" (incluye ajustes de la segunda auditoría).
Antes de empezar se registraron en el plan las decisiones P15 (sí auditoría → Fase 10), P16 (sí
sourcemaps) y P17 (no tracing).

## 1. Qué se pidió, qué se hizo y por qué

Se pidió el primer módulo con pantallas: administrar empresas, usuarios, roles y teams, respetando
que cada empresa solo vea lo suyo. Se hizo:

- **Teams:** lista con buscador, crear/editar en panel lateral, elegir miembros (solo de la misma
  empresa), eliminar con confirmación.
- **Usuarios:** lista con roles y teams, crear con contraseña inicial (la escribe el admin), editar
  (contraseña opcional), eliminar y **restaurar** desde "Ver eliminados". El usuario creado queda con
  correo verificado (no hay envío de correos en el MVP).
- **Roles** (solo administración de plataforma): crear/editar con permisos en casillas agrupadas por
  módulo y en español. El rol "administrador" no se puede borrar ni renombrar.
- **Empresas** (solo plataforma): crear, editar, eliminar si no tiene usuarios.
- **Menú:** Teams, Usuarios, Roles y Empresas aparecen solo si tienes permiso.
- **Protecciones:** un admin de empresa no puede: elegir otra empresa, vincular gente/teams de otra
  empresa, asignar el rol administrador (de plataforma), editar a un usuario de plataforma, borrarse a
  sí mismo, ni quitarle el rol administrador al último que lo tiene.

## 2. Archivos

**Creados (backend)**
- `app/Models/Role.php`: extiende el Role de Spatie; `scopePlatform()`, `isAdmin()`, `PLATFORM_PERMISSION`.
- `app/Support/PermissionCatalog.php`: lista única de permisos (seeder + validación + pantalla).
- `app/Support/SelectOptions.php`: opciones para selects (empresas, usuarios, teams, roles) respetando visibilidad.
- `app/Rules/SameCompany.php`: regla "existe, no borrado y de la empresa X".
- `app/Http/Requests/Concerns/ResolvesCompany.php`: regla de `id_company` y `companyId()`.
- `app/Http/Requests/Concerns/AuthorizesCreateOrUpdate.php`: autoriza con la Policy antes de validar.
- `app/Http/Requests/{Company,Role,Team,User}Request.php`.
- `app/Http/Resources/{Company,Role,Team,User}Resource.php`.
- `app/Policies/{Company,Role,Team,User}Policy.php`.
- `app/Http/Controllers/{Company,Role,Team,User}Controller.php`.
- `lang/es/permissions.php`: nombres de módulos/acciones/permisos especiales.

**Creados (frontend)**
- `resources/js/pages/{companies,roles,teams,users}/Index.vue`.
- `resources/js/components/common/SelectField.vue` (select nativo compatible con `<Form>`).
- `resources/js/composables/useFormSheet.ts` (abrir/cerrar panel crear/editar).
- `resources/js/types/models.ts` (tipos de filas).

**Creados (tests)**
- `tests/Concerns/CreatesUsersWithRoles.php` (platformAdmin / companyAdmin).
- `tests/Feature/{TeamManagement,UserManagement,PlatformManagement}Test.php`.

**Editados**
- `app/Models/User.php`: `isPlatformUser()`, `canAccessCompany()`, `scopeVisibleTo()`; tipos `CarbonImmutable`.
- `app/Models/{Company,Team}.php`: tipos `CarbonImmutable` (la app usa `Date::use(CarbonImmutable)`).
- `app/Models/Scopes/CompanyScope.php`: usa `isPlatformUser()`.
- `app/Http/Controllers/Controller.php`: `backWithSuccess()` (toast + volver).
- `config/permission.php`: modelo de rol → `App\Models\Role`.
- `database/seeders/RolesAndPermissionsSeeder.php`: usa `PermissionCatalog::names()`.
- `routes/web.php`: recursos `companies`, `roles`, `teams`, `users` (+ `users.restore`).
- `resources/js/types/{pagination,index}.ts`: `Paginated<T>` ahora es `{ data, meta }` (forma de API Resources); `SelectOption.company_id`.
- `resources/js/components/common/{DataTable,MultiSelect}.vue`: usa `rows.meta`; sin input oculto vacío.
- `resources/js/composables/useMainNavigation.ts`: items nuevos.
- `.plans/context/arena-mvp/plan.md`: decisiones P15–P17 y Fase 10 (auditoría).

## 3. Rutas, validaciones y comportamiento

| Ruta | Quién |
|---|---|
| `GET/POST /teams`, `PUT/DELETE /teams/{team}` | `teams.*` + misma empresa |
| `GET/POST /users`, `PUT/DELETE /users/{user}`, `PATCH /users/{user}/restore` | `users.*` + misma empresa + protección de plataforma |
| `GET/POST /roles`, `PUT/DELETE /roles/{role}` | plataforma + `roles.*` |
| `GET/POST /companies`, `PUT/DELETE /companies/{company}` | plataforma + `companies.*` |

- Un team de otra empresa da **404** (el filtro por empresa lo oculta).
- Vincular usuario/team de otra empresa → **422** (`SameCompany`).
- `id_company` en el request sin ser de plataforma → **422** (`prohibited`).
- Asignar rol de plataforma sin serlo → **422** (`roles.*.not_in`).
- Editar a un usuario de plataforma sin serlo / borrarse a sí mismo → **403**.
- Quitar el rol administrador al último que lo tiene → **422**.
- Borrar empresa con usuarios → **422**.

## 4. Verificaciones

- `php artisan test`: 64 pasan, 2 saltados (registro deshabilitado). Nuevos: 18 tests.
- `phpstan`: 0. `pint`: OK. `vue-tsc`: OK. `vp lint resources/js`: OK. `npm run build`: OK.
- Smoke test: el administrador abre las 4 pantallas y las props llegan con `data` y `meta`.

## 5. Pendientes, riesgos y desde dónde seguir

- Solo existe el rol "administrador" (plataforma). Para que una empresa tenga su propio admin, un
  usuario de plataforma debe crear un rol sin "Ver y administrar todas las empresas" desde Roles.
- Pantallas probadas por tests HTTP, no manualmente en navegador. Recomendado revisar en `composer run dev`.
- **Continuar desde:** Fase 2 (proyectos, estados, áreas y grupos).

## 6. Sección técnica

- Autorización de store/update en `FormRequest::authorize()` vía `AuthorizesCreateOrUpdate` (parámetro de
  ruta = `Str::camel(class_basename($model))`); index/destroy/restore con `Gate::authorize` en el controlador.
- `ResolvesCompany::companyId()`: `id_company` enviado (solo plataforma) → registro editado → usuario.
  Siguientes fases (Project, Form) deben usar el mismo trait + `SameCompany::exists()`.
- `SelectOptions` devuelve `company_id` para filtrar opciones en el front cuando el usuario de plataforma elige empresa.
- Inertia v3 resuelve `JsonResource::collection($paginator)` con `toResponse()` → `{data, links, meta}`.
- `#[CurrentUser] User $actor` en controladores en vez de `@var` inline (phpstan).
- `Role::PLATFORM_PERMISSION` centraliza `companies.view-all` para backend; en el menú Vue se usa el string.
- Los toasts usan `Controller::backWithSuccess()`; errores de destroy (ej. empresa con usuarios) llegan en
  `page.props.errors.company`.
- En tests, la autorización de requests evita que validaciones (ej. último admin) oculten un 403.
