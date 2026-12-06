# Bloque S — Roles con tipo: de compañía y de plataforma

## 0. Plan utilizado

`.plans/context/post-mvp/plan.md`, bloque **S** (incluye las dos revisiones del auditor del 1 de diciembre
de 2026: roles globales, sin teams de Spatie, plantillas protegidas, sin rol "miembro").

## 1. Qué se pidió, qué se hizo y por qué

- **Cada rol ahora dice de qué tipo es:**
  - **De compañía**: se usa dentro de una empresa (administrador, product manager, cliente).
  - **De plataforma**: administra todo el sistema (super-administrador).
  Antes el sistema "adivinaba" si un rol era de plataforma mirando si tenía el permiso "ver todas las
  empresas". Ahora el tipo queda escrito y se ve en la pantalla.
- **Dos roles nuevos que crea el sistema:**
  - **product manager**: maneja proyectos, estados, áreas, grupos, tareas, comentarios, archivos y
    formularios de su empresa, y ve la actividad. No administra usuarios, roles ni la empresa.
  - **cliente**: ve los proyectos y tareas donde está (por su team o porque lo vincularon), comenta y
    sube archivos. No crea ni borra nada de configuración.
- **Roles protegidos:** super-administrador, administrador, product manager y cliente no se pueden
  borrar, renombrar ni cambiar de tipo (sus permisos sí se pueden ajustar).
- **Regla de seguridad:** un rol de compañía nunca puede tener el permiso "ver todas las empresas".
- **Quién maneja roles:** igual que antes, solo la gente de plataforma. Un administrador de empresa no
  ve la pantalla Roles; solo **asigna** roles de compañía a su gente (en Usuarios ya no le aparecen los
  de plataforma).
- **Pantalla Roles:** columna "Tipo", filtro "Todos los tipos / De compañía / De plataforma" y campo
  "Tipo" en el formulario (bloqueado en los roles del sistema).
- No se creó el rol "miembro" (auditor). No se activaron los teams de Spatie (eso es el bloque K).

## 2. Archivos

**Creados**
- `database/migrations/2026_12_01_214853_add_type_to_roles_table.php`: columna `roles.type` (company/platform, índice).
- `database/migrations/2026_12_01_214854_mark_platform_roles.php`: marca como `platform` al super-administrador y a todo rol con `companies.view-all` (datos existentes).
- `app/Enums/RoleType.php`: enum del tipo con etiquetas.
- `lang/es/roles.php`: "De compañía" / "De plataforma".
- `.plans/results/post-mvp/s-roles-con-tipo.md`: este reporte.

**Editados**
- `config/arena.php`: `company_role_templates` (product manager y cliente con sus permisos iniciales).
- `app/Models/Role.php`: cast `type`, `scopePlatform()` por tipo, nuevo `scopeCompany()`, nuevo `systemNames()`, `isSystem()` incluye las plantillas.
- `database/seeders/RolesAndPermissionsSeeder.php`: super-administrador `platform`; administrador y plantillas `company` vía `seedCompanyRole()`.
- `app/Http/Requests/RoleRequest.php`: campo `type`; roles de sistema no cambian nombre ni tipo; rol de compañía sin `companies.view-all`.
- `app/Http/Controllers/RoleController.php`: filtro `type`, props `typeOptions` y `filters`, guarda el tipo.
- `app/Http/Resources/RoleResource.php`: `type` y `type_label`.
- `app/Http/Requests/UserRequest.php` y `app/Support/SelectOptions.php`: un usuario que no es de plataforma solo asigna/ve roles de compañía.
- `resources/js/pages/roles/Index.vue`, `resources/js/types/models.ts`, `resources/js/types/pagination.ts` (`StringOption`).
- Tests: `tests/Feature/PlatformManagementTest.php`, `tests/Feature/DatabaseSeederTest.php`.

## 3. Reglas y comportamiento

- `POST/PUT /roles`: `type` obligatorio (`company|platform`). Si el tipo no es `platform`, `permissions.*` no puede ser `companies.view-all`.
- Rol del sistema (`Role::systemNames()`): `name` y `type` deben quedar iguales; `DELETE` prohibido (ya existía en `RolePolicy`).
- `RolePolicy` sin cambios: todo requiere ser usuario de plataforma.
- `User::isPlatformUser()` sin cambios (sigue siendo "tiene `companies.view-all`"); como un rol de compañía ya no puede tener ese permiso, tipo y permiso quedan alineados.

## 4. Verificaciones

- `php artisan test`: 117 pasan, 2 saltados (registro, que se activa en el bloque R).
  Nuevos/ajustados: rol de compañía no recibe `companies.view-all` (y uno de plataforma sí); los 4 roles del sistema no se borran, renombran ni cambian de tipo; el administrador de empresa no puede crear ni editar roles; el seeder crea super-administrador `platform` y administrador/product manager/cliente `company`, sin "miembro".
- `phpstan` 0 errores, `pint` OK, `vue-tsc` OK, `vp lint` OK, `npm run build` OK.
- **Base de datos local: NO migrada.** MySQL no estaba corriendo (`SQLSTATE[HY000] [2002] ... refused`).

## 5. Pendientes, riesgos y desde dónde seguir

- **Correr en local** con MySQL encendido:
  `php artisan migrate` y `php artisan db:seed --class=RolesAndPermissionsSeeder` (ambos solo agregan;
  no borran datos).
- Los permisos de "product manager" y "cliente" son una propuesta inicial; se ajustan desde Roles.
- La tabla `roles` (Spatie) no tiene soft delete: borrar un rol no-sistema sigue siendo borrado real
  (comportamiento heredado del MVP).
- Siguiente bloque según la sección 3.1 del plan: **R** (registro y onboarding).

## 6. Sección técnica

- `roles.type` string(20) default `company`, indexado; DDL y DML en migraciones separadas.
- `Role::casts()` → `RoleType`. `Role::systemNames()` = `[super_admin_role, company_admin_role, ...keys(company_role_templates)]`.
- Seeder: `firstOrCreate([...], ['type' => ...])`; super-admin además `update(['type' => Platform])` para instalaciones donde existía. `seedCompanyRole($name, $perms, $newNames)`: si `wasRecentlyCreated` → `syncPermissions`; si no → `givePermissionTo` solo de `$newNames ∩ $perms`. Las plantillas pasan por `Arr::only($companyPermissions, ...)`, así un `companies.view-all` puesto por error en config se ignora.
- `RoleRequest`: `Rule::when($isSystem, [Rule::in([$role->type->value])])` para el tipo; `Rule::when(input('type') !== 'platform', [Rule::notIn([PLATFORM_PERMISSION])])` en `permissions.*`; mensaje `permissions.*.not_in`.
- `UserRequest roles.*`: `Rule::in(Role::company()->pluck('id'))` para no-plataforma (mensaje `roles.*.in`). `SelectOptions::roles()` usa `->company()`.
- Vue: select nativo; en rol del sistema el select va `disabled` sin `name` + `input hidden name="type"`. Wayfinder regenerado con `--with-form`.
