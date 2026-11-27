# Skill: licenses-development

# Contexto De Dominio: Licencias

El modulo de licencias es el punto de partida para administrar los asientos comprados por una compania, sus equipos, lideres y futuros flujos de invitacion. Antes de cambiar este modulo, revisa estos archivos principales:

- Backend: `app/Http/Controllers/Licenses/LicenseController.php`, `app/Http/Requests/Licenses/`, `app/Services/Licenses/LicenseDashboardService.php`, `app/Services/Licenses/LicenseAuthorizationService.php`, `app/Models/Subscription/License.php`, `app/Models/Commerce/OrderDetail.php`.
- Frontend: `resources/js/pages/licenses/Index.vue`, `resources/js/pages/licenses/types.ts`, `resources/js/pages/licenses/components/`, `resources/js/components/DataTable.vue`, `resources/js/components/SeatBadge.vue`.
- Rutas: `routes/web/licenses.php`, incluido desde `routes/web/index.php`. Rutas principales: `licenses.index` y `licenses.data`.
- Tests/seeder: `tests/Feature/LicensesModuleTest.php`, `tests/Feature/LicenseModuleSeederTest.php`, `database/seeders/Testing/LicenseModuleSeeder.php`.

## Productos Y Reglas De Asientos

Los productos ya existen en `products` y se crean desde `database/seeders/ProductSeeder.php`. No crear productos nuevos para este modulo. Productos validos:

- `FULL`: solo lideres. Incluye `LEAD` y `TEAD`. El lider y el equipo evaluan al lider; ademas lider y miembros evaluan al equipo. En la vista, el lider aparece como `FULL` y los miembros como `TEAD`.
- `LEAD`: solo lideres. El equipo evalua al lider. Los miembros del equipo no consumen asiento y en la tabla se muestran con tipo de asiento `-`.
- `TEAD`: lideres y miembros. Todos evaluan al equipo. En la vista, lider y miembros aparecen como `TEAD`.
- `VISOR`: tambien se muestra como `Observador`. Es un administrador/report viewer de empresa, no aplica para `is_individual`, no tiene equipo y no debe mostrar desplegable de equipo.

## Modelo De Datos Y Disponibilidad

- `orders` representa ordenes de pago/facturas y se relaciona con la compania.
- `order_details` representa asientos comprados individuales. Cada fila es un cupo comprado. No usar `order_details.quantity`: no leerlo, no escribirlo, no validarlo y no testearlo.
- Una licencia en uso es un registro en `licenses`.
- Un cupo comprado esta usado si alguna licencia referencia ese detalle por `licenses.order_detail_id`.
- Un cupo comprado esta disponible si el `order_details` visible no tiene licencia relacionada (`whereDoesntHave('licenses')`).
- `purchased` = `count()` de `order_details` visibles para productos `FULL`, `LEAD`, `TEAD`, `VISOR`.
- `active` = `count()` de `licenses` visibles.
- `available` = `count()` de `order_details` visibles sin licencia relacionada.
- `pending` = usuarios asociados a licencias/equipos visibles con `email_verified_at = null`.

## Licencias, Equipos Y Lideres

- `licenses.user_id` siempre es el usuario principal de la licencia. Para licencias con equipo, este usuario es el lider principal.
- `licenses.team_id` apunta al equipo cuando el producto no es `VISOR`; `VISOR` debe tener `team_id = null`.
- `licenses.company_id`, `licenses.product_id`, `licenses.subscription_id` y `licenses.order_detail_id` deben mantenerse coherentes con la compania, producto comprado y orden.
- El lider asignado del equipo se obtiene desde `team_user.is_lead = true`. Debe existir solo un lider por equipo y debe coincidir con el usuario principal de la licencia cuando la licencia tiene equipo.

## Vista Principal

- La pagina principal esta en `resources/js/pages/licenses/Index.vue`.
- La tabla es server-side con `DataTable.vue` y se actualiza desde `licenses.data`.
- Filas principales: una por licencia, mostrando usuario principal, tipo de asiento, lider asignado, estado y acciones.
- Estado: `Pendiente` si `email_verified_at` es `null`; si no, `Activo`.
- El desplegable solo existe para licencias con equipo y producto distinto de `VISOR`.
- Si una licencia tiene equipo pero no tiene miembros, el desplegable debe abrir igual y mostrar el boton placeholder `Agregar miembro`.
- `SeatBadge` es compartido (`resources/js/components/SeatBadge.vue`) y acepta `seatType`, `label` y `colorClass`.
- Las filas expandidas deben reiniciarse al paginar, ordenar, buscar, cambiar limite o recargar filas visibles.

## Acciones Del Dropdown

El componente `LicenseAccessActions.vue` se renderiza tanto en la fila principal (licencia/lider) como en cada fila expandida de miembro. Las acciones disponibles y su visibilidad se controlan mediante flags `can` del servidor.

**Nota**: Cuando `teamNeedsLeader` es `true` (equipo sin lider), todas las acciones sobre miembros quedan bloqueadas. El único flag disponible es `add_leader` en la fila principal.

### Remover Acceso

- **Visibilidad**: `!teamNeedsLeader && canRemoveLicenseAccess()` (miembro) o `!needsLeader && canRemoveLicenseAccess()` (lider)
- **Permiso middleware**: `usuarios.eliminar`
- **Ruta**: `DELETE /licenses/{license}/access/{user}` — `licenses.access.remove`
- **Servicio**: `LicenseAccessService::removeAccess()` (transaccional)
- **Que hace internamente**:
  - Si el usuario es **lider con miembros activos**: soft-delete en `team_user`, se pone `license.user_id = null` (licencia acefala), se desactiva el usuario (`is_active = false`, `remember_token = null`). Licencia y equipo no se eliminan.
  - Si el usuario es **lider sin miembros activos**: se elimina la licencia y el equipo, se desactiva el usuario.
  - Si el usuario es **miembro**: soft-delete en `team_user`. Se desactiva el usuario **solo si no le queda otro acceso** (`LeaderMembershipService::hasOtherActiveAccess()`: licencia de lider vigente u otra membresia). Un lider quitado de un equipo donde es evaluador sigue activo, incluso con `deleteUser: true`.
  - Cuando se desactiva a un **lider** (cualquier rama), antes se le quitan sus membresias como evaluador en otros equipos (`removeOtherMemberships()`).

### Reenviar Invitacion

- **Visibilidad**: `!teamNeedsLeader && canResendLicenseInvitation() && member.email_verified_at === null`
- **Permiso middleware**: `usuarios.eliminar`
- **Ruta**: `POST /licenses/{license}/access/{user}/invitation` — `licenses.access.invitation`
- **Servicio**: `LicenseAccessService::resendInvitation()`
- **Que hace internamente**: No modifica BD. Solo reenvia el correo via `UserInvitationService::send($user)`. El usuario debe tener `email_verified_at === null` o se rechaza.

### Reasignar Equipo (Solo Miembros)

- **Visibilidad**: `!teamNeedsLeader && canReassignTeam()` (solo en filas de miembros). Oculto para miembros que son lideres con licencia (`LeaderMembershipService::leaderIdsAmong()`), y `reassignTeam()` los rechaza en el servidor.
- **Permiso requerido**: `licencias.actualizar` (no `licencias.editar`, que no existe en BD)
- **Backend**: `LicenseAuthorizationService::canReassignTeam()` chequea `$user->can('licencias.actualizar')` y visibilidad de la licencia
- **Ruta**: `POST /licenses/{license}/reassign-team/{user}` — `licenses.access.reassign-team`
- **Ruta auxiliar**: `GET /licenses/{license}/available-teams` — `licenses.available-teams`, retorna equipos candidatos (misma compañia, distinto al actual)
- **Servicio**: `LicenseAccessService::reassignTeam()` (transaccional)
- **Que hace internamente**:
  1. Soft-delete del `team_user` en el equipo actual (`deleted_at`)
  2. Si el usuario ya tenia registro `team_user` en el equipo destino: se reactiva (limpia `deleted_at`) y asegura `is_lead = false`
  3. Si no existia: se inserta nuevo registro con `is_lead = false`
- **Frontend**: `fetchAvailableTeams()` via fetch, dialogo con `<Select>` para elegir equipo, confirmacion POST
- **Tipo**: `LicenseMemberRow.can.reassign_team: boolean`

### Cambiar Tipo de Asiento (Solo Lider/Fila Principal)

- **Visibilidad**: `!needsLeader && canChangeSeatType()` en `/licenses` y `/team`; oculto en account-config/group-config (`licenseContext.isSetupFlow`). Se permite con miembros activos. `can.change_seat_to_visor` indica si el destino VISOR esta permitido (solo sin miembros, misma definicion que `LicenseDashboardService::leaderHasNoActiveMembers()`).
- **Permiso middleware**: `licencias.crear`
- **Rutas**: `POST /licenses/{license}/change-seat-type` (`licenses.access.change-seat-type`) y `POST /licenses/{license}/change-seat-type/scope` (`licenses.access.change-seat-type.scope`, guarda Global/Grupo y redirige al primer paso pendiente).
- **Servicio**: `LicenseAccessService::changeSeatType()` (transaccional; devuelve el paso pendiente de configuracion o null) y `assertCanChangeSeatType()`.
- **Que hace internamente**:
  1. Calcula los tipos que se cierran (`License::evaluationTypes()` actual menos el nuevo). Antes de mutar el producto guarda `LicenseTeamHistoryService::record()` y cierra solo esas mediciones (`lifecycle = closed`, NO se borran) con `EvaluationCreationService::closeActiveEvaluationsForTeam($team, $type)`.
  2. Destino **VISOR** (solo sin miembros): `TeamClosureService::closeTeam()` y `team_id = null`. Desde VISOR a otro producto crea el equipo.
  3. Actualiza `product_id` / `order_detail_id`, sincroniza el rol (`lider` <-> `visor` con `UserSystemRoleService`, sin `syncRoles`), llama a `FeatureManager::syncPermissionsForUser()` (concede y REVOCA permisos de funciones con `feature_id`) y `provisionLicenseScopeLimits()`.
  4. El front muestra el cuadro Global/Grupo (`ChangeSeatScopeDialog.vue`); la logica de alcance esta en `LicenseConfigurationScopeService::apply()`, compartida con la invitacion de lideres.
- `removeAccess()` delega en `applyRemoveAccess()` (sin actor, reutilizable por procesos del sistema) y, si el usuario era titular, revoca sus permisos de funciones (`syncPermissionsForUser($user)` con el usuario recibido, nunca el actor).

### Agregar Lider (Solo Fila Principal, Equipo Acéfalo)

- **Visibilidad**: `needsLeader && canAddLicenseLeader()`
- **Permiso middleware**: `licencias.crear`
- **Ruta**: `POST /licenses/{license}/leader` — `licenses.leaders.store`
- **Request**: `StoreLicenseLeaderRequest` (valida que email no este en uso)
- **Servicio**: `LicenseInvitationService::inviteLeader()` (transaccional)
- **Que hace internamente**:
  1. Verifica que el equipo no tenga lider activo
  2. Crea o reactiva el usuario con rol `Lider`
  3. Crea un **nuevo equipo** para el nuevo lider
  4. **Migra todos los miembros activos** del equipo viejo al nuevo equipo
  5. Soft-delete de los `team_user` del equipo viejo, luego elimina el equipo viejo
  6. Actualiza licencia: `user_id = nuevo lider`, `team_id = nuevo equipo`
  7. Envia correo de invitacion al nuevo lider via `UserInvitationService::send()`

## Invitaciones

Las invitaciones del modulo de licencias reutilizan `App\Services\Users\UserInvitationService`, que genera el enlace unico para definir contrasena y completar perfil.

- Boton superior `Invitar miembro`: crea un usuario principal y consume un `order_details` disponible. Para `FULL`, `LEAD` y `TEAD` crea licencia, equipo y marca al usuario como lider (`team_user.is_lead = true`) con rol `Lider`. Para `VISOR` crea licencia sin equipo y asigna rol `Visor`.
- Boton del desplegable `Agregar miembro`: invita un usuario al equipo existente con `team_user.is_lead = false` y rol `Usuario`. No crea licencia y no consume `order_details`.
- Emails permitidos: correo inexistente, o usuario existente inactivo (`is_active = false`) de la misma compania. En este segundo caso se reactiva, se pone `email_verified_at = null`, se envia nueva invitacion y se sincroniza el rol esperado.
- **Lider como evaluador de otro lider** (solo en `Agregar miembro`): un usuario activo de la misma compania que es **lider con licencia de equipo vigente** (`License::scopeActiveTeamLeadership()`) se vincula como miembro (`team_user.is_lead = false`) del otro equipo **sin tocar** contrasena, verificacion, nombre ni rol (sigue solo con `lider`). El papel en cada equipo sale de `team_user.is_lead`, nunca del rol Spatie. No consume asiento; si cuenta en el tope de encuestados.
  - Regla central: `App\Services\Licenses\LeaderMembershipService::rejectionReason()` (la usan `StoreLicenseMemberRequest` y `LicenseInvitationService::inviteMember()`). Rechaza: otra compania/inactivo, evaluador puro (sugiere `Reasignar equipo`), ya pertenece al equipo, y evaluacion cruzada directa (A miembro del equipo de B y B del de A).
  - Correo: `UserInvitationService::sendTeamAccess()`. Si `hasVerifiedEmail()` (incluye Google) envia `TeamMembershipAddedMail` y registra `notification_logs` (`team_membership_added`); si no esta verificado usa la invitacion normal (o diferida con `sendInvitation: false`).
  - Evaluador puro (sin licencia) sigue en un solo equipo.
  - Account-config y group-config usan el mismo `LicenseController::storeMember` (con `sendInvitation: false`), asi que la regla aplica igual en el onboarding.
  - **Lider pendiente** (aun sin activar su cuenta) agregado a otro equipo: **nunca** se le regenera la invitacion ni el token. Si su invitacion ya salio (log `user_invitation`) recibe solo `TeamMembershipAddedMail`; si esta diferida no recibe nada y, cuando salga, `UserInvitationMail` lista sus equipos a evaluar ("Tambien fuiste invitado a evaluar a Norwin en el equipo TI", via `LeaderMembershipService::memberTeamsWithLeaders()`, una consulta en lote).
- Emails no permitidos: usuario activo (salvo el caso lider anterior), usuario de otra compania, o usuario eliminado. `Invitar miembro` (licencia) y `Agregar lider` siguen estrictos: un lider = una licencia. El mensaje sale de `LeaderMembershipService::seatOwnerRejectionReason()`: si el correo es de un miembro activo (`is_lead = false`) dice "Quitalo del equipo y vuelve a asignarle la licencia"; si ya es lider vigente, "Un lider solo puede tener una licencia". No hay promocion automatica.
- **Enlaces de invitacion:** todos los correos (`UserInvitationMail`, `TeamMembershipAddedMail`) usan `UserInvitationService::invitationUrl()`, una ruta firmada `invitations.accept` (vigencia = broker `invitations`). `Auth\InvitationLinkController` decide al hacer clic: sin registrar crea el token en ese momento y va a `password.reset`; registrado va a login ("Ya activaste tu cuenta") o dashboard; vencido o inactivo, login con aviso. Asi varios correos no invalidan el enlace anterior. El token ya no se crea al enviar.
- **Usuarios Google:** para envios y reenvios usar siempre `hasVerifiedEmail()` o el scope `User::pendingInvitation()` (sin `email_verified_at` y sin `google_id`), nunca `email_verified_at` directo.
- **Supervisor:** `SupervisorEvaluatorUserService::findExistingEvaluatorForTeam()` solo reutiliza evaluadores `is_special = true`; nunca sobrescribe a un miembro real.
- Encuestas por equipo: se responden los tipos de la licencia vigente de **ese** equipo (`License::evaluationTypes()`: FULL = TEAD + LEAD, LEAD = LEAD, TEAD = TEAD), para lider y miembros por igual. Pendientes como miembro de un lider se muestran en el modal del dashboard (`PendingEvaluationService::pendingSurveyModal()`) y tarjetas de `/team` con `team_name`, sin redireccion forzada.
- Al aceptar la invitacion desde el enlace, el usuario debe completar nombre, telefono, pais/ciudad cuando aplique, cargo y contrasena; ahi se marca `email_verified_at`.
- `resources/js/pages/users/components/UserFormDialog.vue` no debe mostrar campo de avatar.

## Seeder De Prueba

`Database\Seeders\Testing\LicenseModuleSeeder` crea datos demo reutilizando productos existentes. Debe crear una fila `order_details` por cupo:

- 2 `FULL`
- 3 `LEAD`
- 4 `TEAD`
- 1 `VISOR`

Las 4 licencias demo usan 4 detalles; quedan 6 disponibles. Ejecutar con:

```bash
php artisan db:seed --class="Database\\Seeders\\Testing\\LicenseModuleSeeder"
```
