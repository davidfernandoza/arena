# Bloque R — Registro abierto, asistente de empresa e invitaciones

## 0. Plan utilizado

`.plans/context/post-mvp/plan.md`, bloque **R** (y B, que quedó incluido en R), con las revisiones del
auditor: invitaciones con tabla propia (sin reset de Fortify), token solo como hash, throttle, empresa
desactivada, asistente solo para el dueño, invitación verifica el correo, registro con nombre/correo/
contraseña y empresa con nombre temporal, sin logo ni avatar (eso es el bloque V).

## 1. Qué se pidió, qué se hizo y por qué

- **Cualquiera puede registrar su empresa.** En el login y en la portada hay "Regístrate / Registra tu
  empresa". Se piden solo nombre, correo y contraseña. El sistema crea:
  - la cuenta de la persona, como **administrador** de su empresa;
  - una empresa con nombre provisional ("Empresa de Ana Pérez").
- **Primero se verifica el correo.** Hasta hacer clic en el enlace del correo no se puede entrar.
- **Asistente de 4 pasos** (solo para quien registró la empresa, hasta terminarlo):
  1. **Empresa:** escribir el nombre real (obligatorio).
  2. **Teams:** crear los grupos de trabajo (opcional).
  3. **Usuarios:** invitar personas con nombre, correo, rol y teams (opcional).
  4. **Proyectos:** crear proyectos y elegir sus teams (opcional).
  Se puede volver atrás, y si cierras la página el sistema te devuelve al paso donde ibas. Al dar
  "Terminar" entras normal a Arena.
- **Invitaciones por correo:**
  - Le llega un correo con un botón "Aceptar invitación". El enlace dura 7 días (configurable).
  - Al abrirlo, la persona **solo pone su contraseña** (nombre, correo y empresa ya vienen).
  - Al aceptar se crea su cuenta con el correo ya verificado, su rol y sus teams, y entra directo.
  - El enlace no sirve si venció, ya se usó, fue cancelado o la empresa está desactivada.
  - Se puede **reenviar** (manda un enlace nuevo y el viejo deja de servir) o **cancelar**.
  - Solo se puede invitar con roles de compañía (administrador, product manager, cliente) y a teams de
    la misma empresa.
- **Pantalla Usuarios:** botón **"Invitar"** y lista de **invitaciones pendientes** (con reenviar y
  cancelar). El botón "Nuevo usuario" (con contraseña escrita por el admin) sigue existiendo.
- **Desactivar empresas:** en Empresas (solo plataforma) hay un check "Activa" y una columna "Estado"
  (Activa / Desactivada / Configurando). Si una empresa se desactiva, su gente queda fuera de Arena y sus
  invitaciones dejan de servir. Nadie puede desactivar su propia empresa.
- **Quién NO ve el asistente:** los invitados, el super-administrador y las empresas que ya existían.

## 2. Archivos

**Creados**
- Migraciones: `2026_12_01_224118_add_onboarding_and_active_to_companies_table.php` (is_active, id_owner, onboarding_step, onboarded_at), `2026_12_01_224119_mark_existing_companies_as_onboarded.php` (datos), `2026_12_01_224120_create_invitations_table.php`, `2026_12_01_224121_create_invitation_has_team_table.php`.
- `app/Models/Invitation.php`, `app/Policies/InvitationPolicy.php`, `app/Notifications/InvitationNotification.php`.
- `app/Actions/Invitations/SendInvitation.php`, `app/Actions/Invitations/AcceptInvitation.php`.
- `app/Http/Controllers/InvitationController.php`, `InvitationAcceptController.php`, `OnboardingController.php`.
- `app/Http/Requests/InvitationRequest.php`, `OnboardingCompanyRequest.php`; `app/Http/Resources/InvitationResource.php`.
- `app/Http/Middleware/EnsureCompanyIsActive.php`, `EnsureOnboardingIsComplete.php`.
- `lang/es/onboarding.php`.
- Vue: `pages/auth/Register.vue`, `pages/auth/AcceptInvitation.vue`, `pages/onboarding/Index.vue`, `components/invitations/InviteForm.vue`, `components/invitations/InvitationList.vue`.
- Tests: `tests/Feature/InvitationTest.php`, `tests/Feature/OnboardingTest.php`.

**Editados**
- `config/fortify.php` (registro activado), `app/Providers/FortifyServiceProvider.php` (vista de registro, limitador `invitations`).
- `app/Actions/Fortify/CreateNewUser.php` (empresa + rol administrador + dueño).
- `config/arena.php` (`onboarding_steps`, `temporary_company_name`, `invitations.*`, `token_hash` oculto en actividad).
- `app/Models/Company.php` (casts, valores por defecto, `needsOnboardingBy()`, `onboardingStepName()`, `owner()`), `app/Models/User.php` (`needsOnboarding()`, `onboardingCompany()`).
- `bootstrap/app.php` (middlewares), `routes/web.php` (rutas nuevas y alias `onboarding` en el grupo con login).
- `app/Http/Controllers/ProjectController.php` (desde el asistente se queda en el asistente), `UserController.php` (invitaciones y roles para invitar), `app/Support/SelectOptions.php` (`roles(..., companyOnly)`).
- `app/Http/Requests/CompanyRequest.php`, `app/Http/Resources/CompanyResource.php`, `resources/js/pages/companies/Index.vue` (activar/desactivar).
- `app/Providers/AppServiceProvider.php` (alias `invitation`), `lang/es/activity.php`.
- `database/seeders/DatabaseSeeder.php` (Panthera marcada como configurada), `database/factories/CompanyFactory.php` (estado `inactive()`).
- Vue: `app.ts` (layout del asistente), `pages/auth/Login.vue`, `pages/Welcome.vue`, `pages/users/Index.vue`, `types/models.ts`.
- `tests/Feature/Auth/RegistrationTest.php` (ya no se salta).

## 3. Rutas y reglas

| Ruta | Quién | Qué hace |
|---|---|---|
| `GET/POST /register` | invitado (sin sesión) | Registro (Fortify) → empresa + administrador |
| `GET /onboarding` (`?step=n`) | dueño sin terminar | Muestra el paso (solo hasta el paso alcanzado) |
| `PUT /onboarding/company` | dueño | Paso 1: nombre real (único) → paso 2 |
| `POST /onboarding/next` | dueño | Avanza (no permite saltar el paso 1) |
| `POST /onboarding/finish` | dueño en el último paso | `onboarded_at = now` |
| `POST /invitations` | `users.create` | Crea y envía |
| `POST /invitations/{id}/resend`, `DELETE /invitations/{id}` | `users.create` + misma empresa | Reenviar / cancelar (soft delete) |
| `GET/POST /invitations/accept/{token}` | sin sesión, throttle 10/min por IP | Formulario y creación de la cuenta |

- `EnsureOnboardingIsComplete`: solo GET; solo si `companies.id_owner = usuario` y `onboarded_at` vacío.
- `EnsureCompanyIsActive` (grupo web): si la empresa está desactivada o borrada y el usuario no es de plataforma → cierra sesión y manda al login con aviso.
- El orden es: login → `verified` (correo) → `onboarding`.

## 4. Verificaciones

- `php artisan test`: **130 pasan** (antes 117 + 2 saltados; los 2 de registro ya corren).
  Nuevos: registro crea empresa con nombre temporal, dueño y rol administrador; sin verificar no entra al asistente; el dueño va al paso pendiente; invitado y super-administrador no entran al asistente; pasos y terminar; usuario de empresa desactivada queda fuera; no se puede desactivar la propia empresa; invitación válida crea usuario verificado con rol y teams y no se puede usar dos veces; invitación vencida, cancelada o de empresa desactivada no crea usuario; no se invita con rol de plataforma ni a teams de otra empresa; no se cancela la invitación de otra empresa.
- `phpstan` 0, `pint` OK, `vue-tsc` OK, `vp lint` OK, `vp fmt` aplicado, `npm run build` OK.
- **Base de datos local NO migrada:** MySQL sigue apagado (`SQLSTATE[HY000] [2002]`).

## 5. Pendientes, riesgos y desde dónde seguir

- **Correr en local** con MySQL encendido: `php artisan migrate` (solo agrega columnas/tablas; marca las empresas existentes como configuradas) y, si no se hizo en S, `php artisan db:seed --class=RolesAndPermissionsSeeder`.
- **Correos:** en `.env.example` `MAIL_MAILER=log` (el correo queda en `storage/logs`). Para enviarlos de verdad hay que configurar `MAIL_*`. El correo va en cola (`QUEUE_CONNECTION=database`): hace falta `php artisan queue:work` corriendo.
- El token viaja en el trabajo de la cola hasta que se envía el correo (igual que los correos de "olvidé mi contraseña" de Laravel). En la base de datos de invitaciones solo queda el hash.
- Logo de la empresa (paso 1) y avatar (aceptar invitación) los agrega el bloque **V**.
- El paso de pago con Efipay (bloque N) será un paso más en `arena.onboarding_steps`.
- Los textos de los correos de verificación usan las traducciones del paquete (tono "usted"; bloque L).
- Siguiente bloque según la sección 3.1 del plan: **T** (líder del team).

## 6. Sección técnica

- `companies`: `is_active` bool default true; `id_owner` FK users nullOnDelete; `onboarding_step` tinyint default 1; `onboarded_at` nullable. Modelo: `$attributes` con defaults, casts. `Company::needsOnboardingBy(User)` = `onboarded_at null && id_owner === user.id && user.id_company === id`.
- **Ojo:** `HandleInertiaRequests` hace `loadMissing('company:id,name')`, así que `$user->company` no trae las columnas nuevas. Por eso `User::needsOnboarding()` / `onboardingCompany()` consultan `Company::find()` directo (sin `once()`, que cachearía entre peticiones en tests).
- `invitations`: `token_hash` char(64) único (SHA-256), `expires_at`, `accepted_at`, softDeletes, índice (id_company, email); `BelongsToCompany` (CompanyScope), `RecordsActivity` (alias `invitation`; `token_hash` no es fillable y está en `activity.hidden`), `SyncsSoftDeletePivots` para `invitation_has_team`.
- `Invitation::findUsable($token)`: `withoutGlobalScope(CompanyScope)` + hash; rechaza aceptada/vencida/cancelada (SoftDeletes)/empresa inactiva o borrada/rol no-company. `AcceptInvitation`: re-lee con `lockForUpdate()` y `accepted_at IS NULL` dentro de la transacción; verifica que no exista usuario con ese correo (`withTrashed`); `email_verified_at = now`; teams filtrados por `id_company` de la invitación.
- `InvitationNotification`: `ShouldQueue` + `afterCommit()`, canal mail, `Notification::route('mail', email)`.
- `InvitationRequest`: `email` unique en users y unique en invitations pendientes no borradas de la empresa; `id_role` ∈ `Role::company()`; `teams.*` `SameCompany::exists`. `ResolvesCompany::currentCompanyId()` = null.
- `CreateNewUser`: transacción; nombre temporal `config('arena.temporary_company_name')` con sufijo aleatorio si choca (`withTrashed`); `assignRole(company_admin_role)`; `id_owner` con `forceFill`.
- `OnboardingController::next`: `abort_if(onboarding_step < 2)`; `finish`: `abort_if(onboarding_step < count(steps))`. Teams/invitaciones/proyectos se guardan en sus rutas normales (no-GET no lo bloquea el middleware). `ProjectController::store` hace `back()` si `needsOnboarding()`.
- `CompanyRequest.is_active`: `sometimes|boolean` + `accepted` si es la empresa del actor. Form: hidden 0 + checkbox 1.
- Rate limiter `invitations` en `FortifyServiceProvider::configureRateLimiting()`.
- Wayfinder regenerado con `--with-form`.
