# Bloque K — Roles propios por empresa

## 0. Plan utilizado

`.plans/context/post-mvp/plan.md`, bloque **K**: que cada empresa pueda crear sus propios roles, porque
hoy son globales (P2). Es condición previa para darle a una empresa la pantalla Roles (ver S y Q4).

**Decisión del usuario (pregunta en esta fase): opción A, con una columna propia `roles.id_company`, en vez
del modo "teams" de Spatie.**

- En Arena cada usuario pertenece a una sola empresa, así que no hace falta que Spatie guarde un "equipo
  actual" por petición.
- Con la columna propia, el resultado es el mismo para el usuario y hay menos riesgo:
  - no hay estado global que fijar en colas, comandos ni vistas de plataforma;
  - la asignación de roles (`model_has_roles`) no cambia.
- Si algún día un usuario puede estar en varias empresas, ahí sí convendría el modo teams de Spatie.

## 1. Qué se pidió, qué se hizo y por qué

- **Dos clases de rol:**
  - **Generales** (sin empresa): super-administrador y las plantillas administrador, product manager y
    cliente. Los comparten todas las empresas y solo plataforma los cambia. Todos los roles que ya
    existían quedan como generales, así que para nadie cambia nada.
  - **Propios de una empresa:** los crea esa empresa (o plataforma para ella). Solo esa empresa los ve y
    los asigna.
- **La pantalla Roles ahora la ve quien tenga el permiso `roles.view`.** El "administrador" de empresa ya
  lo tenía, así que ahora la ve; antes solo la veía plataforma.
  - **Una empresa ve:** las plantillas generales de compañía, solo para leer (sin lápiz ni basurero), y sus
    roles propios, que puede crear, editar y borrar.
    - Nunca ve roles de plataforma ni roles de otras empresas.
    - El contador "Usuarios" de una plantilla solo cuenta la gente de su empresa.
  - **Plataforma ve todo.** Hay una columna "Empresa" que dice "General" o el nombre de la empresa. Al crear
    un rol, plataforma elige la empresa o lo deja como general.
- **Reglas de seguridad:**
  - Un rol de una empresa siempre es "de compañía": nunca puede ser de plataforma ni tener el permiso de
    ver todas las empresas.
  - **Nadie le da a un rol un permiso que él mismo no tiene** (salvo plataforma). La pantalla solo le
    muestra los permisos que tiene, y el servidor también lo revisa. Así nadie se sube los permisos
    creando un rol "poderoso".
  - La empresa de un rol no cambia después de crearlo.
  - Una empresa no puede tocar las plantillas generales ni los roles de otra empresa (403).
- **Nombres:**
  - Dos empresas pueden tener un rol con el mismo nombre, por ejemplo "soporte".
  - Dentro de una empresa el nombre no se repite.
  - Una empresa no puede usar el nombre de un rol general, como "cliente". Así el sistema sigue
    encontrando las plantillas por su nombre sin confundirse.
- **Asignar roles:**
  - En Usuarios y en Invitar solo aparecen los roles generales de compañía y los de tu empresa.
  - Plataforma, al elegir una empresa en el formulario, ve los generales y los de esa empresa.
  - El servidor rechaza asignar o invitar con un rol de otra empresa.

## 2. Archivos

| Archivo | Cambio |
|---|---|
| `database/migrations/2026_12_02_200000_add_company_to_roles_table.php` | **Nueva.** `roles.id_company` (nullable, FK) y único por (empresa, nombre, guard). |
| `app/Models/Role.php` | `create()` con unicidad por empresa, `company()`, `scopeAvailableTo()`, `isGlobal()`. |
| `app/Policies/RolePolicy.php` | Permisos `roles.*` + `manages()`: plataforma, todos; empresa, solo los suyos. |
| `app/Http/Requests/RoleRequest.php` | Empresa del rol, nombre único donde aplica, tipo fijo y "solo permisos que tienes". |
| `app/Http/Controllers/RoleController.php` | Lista filtrada por empresa, conteo por empresa, catálogo filtrado y guarda `id_company`. |
| `app/Support/PermissionCatalog.php` | `groups(?array $only)`: filtra permisos y quita grupos vacíos. |
| `app/Http/Resources/RoleResource.php` | `id_company`, `company_name`, `is_global`, `can_update` y `can_delete`. |
| `app/Http/Requests/UserRequest.php`, `InvitationRequest.php` | Solo roles generales o de la empresa destino. |
| `app/Support/SelectOptions.php` | `roles()` filtra por empresa y manda `company_id`. |
| `resources/js/pages/roles/Index.vue` | Columna Empresa, selector de empresa (plataforma), tipo fijo y botones según `can_*`. |
| `resources/js/pages/users/Index.vue`, `components/invitations/InviteForm.vue` | Roles filtrados por la empresa elegida. |
| `resources/js/composables/useMainNavigation.ts` | "Roles" visible con `roles.view`. |
| `resources/js/types/models.ts`, `types/pagination.ts` | Campos nuevos de `RoleRow`; `company_id` puede ser null. |
| `tests/Feature/CompanyRoleTest.php` | **Nuevo**, 8 pruebas. |
| `tests/Feature/PlatformManagementTest.php` | La prueba "admin de empresa no entra a Roles" ahora prueba que no cambia roles generales. |

## 3. Rutas y reglas

- Sin rutas nuevas; las mismas `roles.*`.
- `RolePolicy`:
  - `viewAny` → `roles.view`;
  - `create` → `roles.create`;
  - `update` y `delete` → el permiso y además ser de plataforma o que el rol sea de su empresa (`delete`
    también exige que no sea de sistema).
- `RoleRequest`:
  - `id_company` solo lo manda plataforma al crear;
  - `type` es `company` si el rol es de empresa;
  - `permissions.*` debe estar en los permisos de quien actúa (si no es de plataforma).

## 4. Verificaciones

- `php artisan test --compact`: **175 pruebas OK** (1115 aserciones). Las 8 nuevas cubren:
  - una empresa crea su rol, ve las plantillas más el suyo, no ve los ajenos y el conteo es solo de su
    gente;
  - no edita ni borra roles de otra empresa (403), pero sí los suyos;
  - no puede crear un rol de plataforma, elegir otra empresa ni dar el permiso de plataforma;
  - no puede dar permisos que no tiene;
  - nombres: dos empresas pueden usar "soporte"; no se repite dentro de una empresa, no puede llamarse
    "cliente" y plataforma no puede crear un general con un nombre ya usado;
  - plataforma crea un rol para una empresa (siempre de compañía) y su empresa no se cambia;
  - un rol de otra empresa no se asigna ni sirve para invitar; el propio sí, y da sus permisos;
  - las plantillas generales siguen sirviendo para todas las empresas.
- `pint`, `phpstan` (0 errores), `vp fmt`, `vue-tsc`, `vp lint`, `npm run build`: OK.
- No probado en navegador real.

## 5. Pendientes, riesgos y desde dónde seguir

- Correr **`php artisan migrate`**. Todos los roles que ya existen quedan como generales.
- **Cambio visible:** los usuarios con el rol "administrador" de empresa ahora ven el menú **Roles**,
  porque ya tenían `roles.*`. Si no se quiere, basta con quitarle esos permisos a la plantilla
  (plataforma, en Roles).
- Si una empresa edita un rol propio que plataforma armó con permisos que ese admin no tiene, esos
  permisos no aparecen en su pantalla y se quitan al guardar. Para el admin de empresa normal no pasa,
  porque tiene todos los permisos de compañía.
- Borrar un rol sigue siendo borrado real (comportamiento de Spatie, igual que antes). Quienes lo tenían
  pierden esos permisos; el aviso de confirmación lo dice.
- El `down()` de la migración falla si dos empresas tienen roles con el mismo nombre; habría que
  renombrar antes.
- Con K quedan hechos todos los bloques de esta vuelta. Siguen fuera: A.1, D, E, F, H, I y N.

## 6. Sección técnica

- `Role::create()` reemplaza el chequeo de Spatie (nombre + guard en todo el sistema) por nombre + guard
  + `id_company`, y lanza el mismo `RoleAlreadyExists`.
- **Invariante:** ningún rol de empresa comparte nombre con uno general (`RoleRequest`). Por eso
  `Role::findByName()` de las plantillas (registro, seeder) sigue encontrando el general.
- `scopeAvailableTo($companyId)`: `id_company IS NULL OR id_company = ?`.
- La lista ordena primero los generales (`orderByRaw('id_company is not null')`) y después por nombre.
- `withCount('users')` filtra `users.id_company` cuando no es plataforma.
- El catálogo para empresa es `PermissionCatalog::groups($actor->getAllPermissions()->pluck('name'))`.
