# Mi empresa, logo animado, invitaciones con sesión abierta / enlace directo y "(Yo)"

## 0. Prompt inicial

Cambio pequeño, sin plan previo. Prompts (en orden):

> "debe de haber un modulo en el menu que diga mi empresa y el administrador pueda modificar, solo para roles de tipo cliente"

> "quiero que haya una animacion que el logo de la empresa se vaya dando vuelta con el de arena y si se coloca el puntero
> encima de el se coloque el logo de arena, y al quitarse el de la empresa"

> "si a mi me llega una invitacion en un pc que ya tiene una sesion abierta, se debe de cerrar esta sesion para poder yo abir la mia"

> "la invitacion de una vez debe de llevarlo a un formulario donde debe de terminar el registro del usuario"

> "cuando aparezcan listados de usuarios el que sea el usuario actual hay que colocarle entre parentecis al lado del nombre un (Yo)"
> / "solo en litados, no en el menu principal"

## 1. Qué se pidió, qué se hizo y por qué

1. **"Mi empresa" en el menú.** Nueva opción de menú, solo para roles de compañía. Los roles de plataforma no la ven,
   porque ellos usan "Empresas".
   - El **administrador** cambia el nombre y el logo (con recorte), igual que en el registro.
   - Alguien con rol de compañía que tenga `companies.view` pero no `companies.update` solo ve la empresa.
   - Los demás roles de compañía (ej. "usuario", "product manager") no tienen `companies.view` y no ven la opción.
   - Además del nombre y el logo, la página muestra cuántas personas y cuántos teams tiene la empresa.
2. **Logo que gira.** Arriba del menú lateral, el logo de la empresa es una tarjeta que gira. Cada 8 segundos se da
   vuelta y muestra el ícono de Arena 2,5 segundos.
   - Con el puntero encima se queda en Arena; al quitarlo vuelve al de la empresa.
   - Si la computadora tiene activado "reducir movimiento", no gira sola.
   - Sin empresa (plataforma) se sigue viendo solo Arena.
3. **Sesión abierta al aceptar una invitación.** Si alguien abre la invitación en un equipo que ya tiene una sesión
   abierta, esa sesión se cierra sola y aparece el aviso "Se cerró la sesión de X para que puedas aceptar tu
   invitación". Antes, la página de aceptar mandaba al inicio de la otra persona.
4. **El correo lleva directo a terminar el registro.** El botón del correo ("Terminar mi registro") abre de una vez el
   formulario del paso 2 (documento, contraseña y foto), sin escribir correo ni código.
   - El enlace está firmado y vence cuando vence la invitación.
   - Si se reenvía la invitación, el enlace viejo deja de servir.
   - Si el enlace no sirve, la persona llega a la página normal con un aviso y puede usar correo + código (siguen en el
     correo como respaldo).
5. **"(Yo)" en listados de personas.** El usuario con sesión aparece como "Ana Pérez (Yo)" en:
   - la tabla de Usuarios;
   - el líder y el title de miembros en Teams;
   - el responsable, los seguidores y el creador de las tareas (tarjeta, lista y detalle);
   - el autor de los comentarios y la lista de "visto por";
   - las opciones de los selects de personas;
   - el title de miembros al elegir teams.

   No aparece en el menú de usuario.

## 2. Archivos

| Archivo | Estado | Propósito |
|---|---|---|
| `app/Http/Controllers/MyCompanyController.php` | creado | `show()` y `update()` de "Mi empresa". |
| `app/Http/Requests/MyCompanyRequest.php` | creado | Permiso `updateOwn`; nombre único y logo. |
| `app/Policies/CompanyPolicy.php` | editado | `viewOwn()` (rol de compañía + `companies.view`) y `updateOwn()` (+ `companies.update`). |
| `routes/web.php` | editado | `my-company.show` y `my-company.update`. Invitaciones: sin `guest` y ruta firmada `invitations.accept.link`. |
| `resources/js/pages/my-company/Show.vue` | creado | Página "Mi empresa" (formulario o solo lectura). |
| `resources/js/composables/useMainNavigation.ts`, `resources/js/types/navigation.ts` | editado | Opción "Mi empresa" con `companyOnly` (se oculta a plataforma). |
| `resources/js/components/AppLogo.vue` | editado | Tarjeta que gira (empresa / Arena) con hover. |
| `app/Http/Controllers/InvitationAcceptController.php` | editado | `show()` cierra la sesión abierta; `verify()`/`store()` no corren con sesión abierta; nuevo `link()`; `closeSession()`. |
| `app/Models/Invitation.php` | editado | `linkVersion()`: versión del código para el enlace. |
| `app/Notifications/InvitationNotification.php` | editado | Botón "Terminar mi registro" con enlace firmado. |
| `resources/js/layouts/AuthLayout.vue` | editado | Agrega `<Toaster />` (los avisos no se veían en páginas sin sesión). |
| `resources/js/composables/useMe.ts` | creado | `isMe()` / `withMe()`. |
| `resources/js/pages/users/Index.vue`, `teams/Index.vue`, `components/tasks/TaskCard.vue`, `TaskList.vue`, `TaskDetail.vue`, `CommentItem.vue` | editado | Usan `withMe()`. |
| `resources/js/components/teams/MemberCount.vue` | editado | Conserva "(Yo)" al cortar al primer nombre. |
| `app/Support/SelectOptions.php` | editado | `users()`: la etiqueta del actor lleva "(Yo)"; `teams()`: `memberNames(Auth::id())`. |
| `app/Models/Team.php` | editado | `memberNames(?int $meId)`. |
| `app/Http/Controllers/OnboardingController.php` | editado | `memberNames($actor->id)`. |
| `tests/Feature/MyCompanyTest.php` | creado | Admin ve y edita, nombre único, usuario sin permiso y plataforma reciben 403. |
| `tests/Feature/InvitationTest.php` | editado | Sesión abierta se cierra; pasos no corren con sesión; enlace directo; enlace alterado o tras reenviar. |
| `tests/Feature/MeLabelTest.php` | creado | "(Yo)" en opciones de personas y en miembros de teams. |

## 3. Comportamiento relevante

- `GET /my-company` → 403 a plataforma y a quien no tenga `companies.view`. `PUT /my-company` exige `companies.update`.
- `GET /invitations/accept` con sesión: cierra la sesión y redirige a la misma página con aviso.
- `GET /invitations/accept/{id}?v=…&expires=…&signature=…`:
  - firma mala o vencida → 403;
  - firma buena pero invitación no vigente o `v` distinto → página de aceptar (paso 1) con aviso de error;
  - todo bien → paso 2.
- El código nunca va en la URL. El enlace lleva el id firmado y `v` = 16 caracteres del SHA-256 de `token_hash`.

## 4. Pruebas y verificaciones

- `php artisan test` completo: **208 pasan, 1412 aserciones**.
- `npm run types:check`, `vp check` en los archivos tocados, `pint` y `vite build`: OK.
- Se confirmó que el CSS compilado tiene `rotate-y-180`, `backface-hidden`, `transform-3d` y `perspective-[600px]`.
- No se revisó en el navegador (animación, avisos y correo real).

## 5. Pendientes, limitaciones y riesgos

- Seguridad del enlace: quien tenga el correo puede terminar el registro sin escribir el código. Es lo pedido; el enlace
  vence con la invitación y deja de servir al aceptar o al reenviar.
- Los correos de invitación enviados antes de este cambio siguen llevando a la página con código (funcionan igual).
- "(Yo)" no se agregó en: notificaciones y actividad (guardan texto), menciones `@nombre` en comentarios, y el `<select>`
  nativo de responsable usa las etiquetas de `SelectOptions::users()` (sí lleva "(Yo)").
- El giro automático usa `setInterval` (8 s / 2,5 s). Para ajustar, cambiar `EVERY_MS` / `SHOW_ARENA_MS` en `AppLogo.vue`.

## 6. Detalle técnico (para agentes)

- `CompanyPolicy::viewOwn`: `! isPlatformUser() && id_company !== null && can('companies.view')`; `updateOwn` = `viewOwn` +
  `companies.update`. El rol `administrador` tiene todo menos `companies.view-all`.
- Menú: `NavItem.companyOnly`; el filtro usa `can('companies.view-all')` como "es plataforma" (`Role::PLATFORM_PERMISSION`).
- `AppLogo`: `perspective-[600px]` > `transform-3d` + `transition-transform duration-700` con `rotate-y-0/180`;
  caras `absolute inset-0 backface-hidden`, el reverso con `rotate-y-180`. Estado `hovered` + `autoFlipped`; `leave()`
  cancela el timeout. `matchMedia('(prefers-reduced-motion: reduce)')` evita el intervalo.
- Invitaciones: `closeSession()` = `Auth::guard('web')->logout()` + `invalidate()` + `regenerateToken()`.
  `link()` cierra la sesión si existe, compara `hash_equals(linkVersion(), v)`, hace `regenerate()` y pone
  `invitation.accept_id`. El `URL::temporarySignedRoute` lleva `expires_at` de la invitación.
  En tests, la URL del botón sale de `toMail()->viewData['action']['url']` (BrandedMail usa una vista, no `actionUrl`).
- `withMe(name, id)` compara con `page.props.auth.user.id`. En backend, el "(Yo)" se pone con el actor (`users()`) o
  con `Auth::id()` (`teams()`, que no recibe actor).
