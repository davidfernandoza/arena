# Correos sin enlaces con token, texto plano en todos e identidad visual

## 0. Prompt inicial

> "debe de tener texto plano cada correo y tambien debes de quitar los links con tokens de dichos correos. tambien debes
> de aplicar este diseño C:\Users\ferna\www\arena\.plans\resources\Arena - Identidad Visual.html en la plataforma y en
> los correos"

Cambio pequeño, sin plan previo. Continúa `verificacion-por-codigo-y-correos-con-diseno.md`.

## 1. Qué se pidió, qué se hizo y por qué

- **Texto plano en cada correo:** los 4 correos (verificar correo, restablecer contraseña, invitación y avisos) usan
  `BrandedMail`, que siempre manda HTML + texto. Un test nuevo lo comprueba en los 4.
- **Sin enlaces con token:**
  - *Restablecer contraseña:* antes llegaba un enlace con token. Ahora llega un código de 6 dígitos.
    La persona escribe su correo, luego el código y su contraseña nueva en la misma pestaña.
  - *Invitación:* antes llegaba un enlace con token. Ahora llega un código de 8 letras/números
    (sin caracteres confusos como 0/O o 1/I) y un botón a `/invitations/accept`, que no lleva token.
    Ahí se escribe correo + código y después se crea la cuenta.
  - *Verificar correo:* ya era por código.
- **Identidad visual:**
  - Plataforma: colores índigo eléctrico + ámbar en modo claro y oscuro; fuentes Syne (títulos),
    Instrument Sans (texto) y JetBrains Mono; logo del arco en caja índigo con "aren**a**" (la "a" en ámbar);
    favicon y apple-touch-icon nuevos.
  - Correos: mismos colores (en hex), ícono del arco en PNG, wordmark, franja índigo, código en caja índigo clara
    y botón índigo.

## 2. Archivos

| Archivo | Estado | Propósito |
|---|---|---|
| `app/Actions/Auth/OneTimeCode.php` | creado (reemplaza `EmailVerificationCode.php`) | Códigos de un solo uso con propósito (`VERIFY_EMAIL`, `RESET_PASSWORD`). |
| `app/Http/Controllers/Auth/PasswordResetCodeController.php` | creado | Restablecer contraseña con código (`password.request/email/reset/update`). |
| `app/Actions/Fortify/ResetUserPassword.php` | eliminado | Ya no se usa (Fortify `resetPasswords` desactivado). |
| `config/fortify.php` | editado | `Features::resetPasswords()` desactivado. |
| `app/Providers/FortifyServiceProvider.php` | editado | Sin vistas de reset de Fortify; `canResetPassword` = `Route::has(...)`; limitador `password-reset`. |
| `app/Notifications/ResetPasswordNotification.php` | reescrito | Correo con código (sin enlace). |
| `app/Models/User.php` | editado | Usa `OneTimeCode`; se quitó `sendPasswordResetNotification`. |
| `app/Models/Invitation.php` | editado | `issueCode()`, `hashCode()`, `findUsable(email, code)`, `findUsableById()`, `usable()`. |
| `app/Actions/Invitations/SendInvitation.php`, `AcceptInvitation.php` | editado | Código en vez de token; aceptar por id validado en sesión. |
| `app/Http/Controllers/InvitationAcceptController.php` | reescrito | Paso 1 `verify()` (correo + código) y paso 2 `store()`. |
| `app/Http/Requests/InvitationRequest.php` | editado | Guarda el correo en minúsculas. |
| `app/Notifications/InvitationNotification.php` | reescrito | Código + botón sin token. |
| `routes/web.php` | editado | Rutas de reset propias e invitación sin `{token}`. |
| `config/arena.php` | editado | `one_time_codes`, `invitations.code_length`, colores `mail.*`. |
| `app/Support/BrandedMail.php`, `resources/views/emails/branded*.blade.php` | editado | Identidad visual en correos. |
| `public/images/arena-mark.png`, `public/favicon.svg`, `public/favicon.ico`, `public/apple-touch-icon.png` | creado/reemplazado | Ícono del arco. |
| `resources/css/app.css` | editado | Tokens de color, `font-display`, `font-mono`, colores `brand-*`; h1/h2 con Syne. |
| `vite.config.ts` | editado | Fuentes Syne y JetBrains Mono (bunny). |
| `resources/js/components/AppWordmark.vue`, `AppLogoMark.vue` | creado | Wordmark y caja del ícono reutilizables. |
| `AppLogo.vue`, layouts auth, `AppHeader.vue`, `Welcome.vue`, `ErrorPage.vue`, `onboarding/Index.vue`, `public/FormFill.vue` | editado | Logo nuevo. |
| `AppearanceTabs.vue`, `TextLink.vue`, `UserInfo.vue`, `common/UserAvatar.vue`, `AuthSplitLayout.vue` | editado | Grises del starter kit → tokens de marca. |
| `pages/auth/ForgotPassword.vue`, `ResetPassword.vue`, `AcceptInvitation.vue` | editado/reescrito | Pantallas con código. |
| `tests/Feature/MailFormatTest.php` | creado | Los 4 correos: HTML + texto, logo, sin enlaces con token. |
| `tests/Feature/Auth/PasswordResetTest.php`, `tests/Feature/InvitationTest.php` | reescrito | Flujos con código. |
| `tests/Feature/Auth/VerifyEmailCodeTest.php` | editado | Sin el test de formato (pasó a `MailFormatTest`). |

## 3. Comportamiento relevante

- **Restablecer contraseña:**
  - `POST /forgot-password` responde igual exista o no la cuenta, para no revelar qué correos están registrados.
    El correo queda en la sesión y redirige a `/reset-password`.
  - En `/reset-password` se valida primero la contraseña (segura, confirmada y distinta al documento) y solo
    después se gasta el código.
  - Al cambiarla se rota `remember_token` y se dispara `PasswordReset`.
- **Invitación:**
  - El código se acepta en minúsculas, con espacios o con guiones.
  - Al validarlo se regenera la sesión y se guarda el id; el paso 2 revisa otra vez que la invitación siga vigente.
  - Con `?cambiar=1` se puede usar otro código.
- **Límites de intentos:** `invitations` (10/min por IP), `password-reset` (6/min por IP) y `verification-code` (6/min por usuario).

## 4. Pruebas y verificaciones

- `php artisan test` en Auth/*, Invitation, MailFormat, UserDocument, UserManagement, Settings/*, Onboarding,
  Notification, Dashboard, ProfileImage y DatabaseSeeder: **85 pasan, 472 aserciones**.
- `npm run types:check`: OK. `npm run build`: OK. `vp check` sobre los 31 archivos de frontend tocados: sin errores. `pint`: OK.
- Se enviaron a Mailtrap 3 correos de muestra (código de verificación, código de contraseña e invitación).
- No se corrió la suite completa (más de 10 minutos en esta máquina) ni se revisaron las pantallas en un navegador.

## 5. Pendientes, limitaciones y riesgos

- **Las invitaciones pendientes enviadas antes de este cambio ya no sirven:** tenían token y no código.
  Hay que reenviarlas desde Usuarios → Invitaciones pendientes.
- El ícono del correo es un PNG con URL absoluta (`APP_URL/images/arena-mark.png`). En producción, `APP_URL` debe ser el dominio público.
- Gmail y Outlook no cargan fuentes web: allí Syne e Instrument Sans caen a Segoe UI, Roboto o Arial. Apple Mail sí las carga.
- Quedan algunos grises (`neutral-*`) del starter kit en `AppHeader.vue`, `NavFooter.vue` y `PlaceholderPattern.vue`
  (modo de layout con header, poco usado). Se pueden migrar a tokens después.
- `vp check` reporta formato en 77 archivos del repo, pero el problema ya existía antes de este cambio. Solo se formatearon los archivos tocados.

## 6. Detalle técnico (para agentes)

- `OneTimeCode`: clave `one-time-code:{purpose}:{user_id}` → `{hash: hmac_sha256(code, app.key), email, attempts, expires_at}`.
  `verify()` borra la clave si coincide, si cambió el email o si se pasó de `max_attempts`. Fallar no cambia el vencimiento.
- `Invitation.token_hash` ahora guarda `sha256(upper(strip(code)))`. No hubo migración: misma columna, otro contenido.
  `findUsable()` busca por `email` en minúsculas + hash. `InvitationRequest::prepareForValidation` pasa el correo a minúsculas.
- Sesiones: `password_reset.email` (reset) e `invitation.accept_id` (invitación). Ambas se limpian al terminar.
- Rutas de reset: grupo `guest` en `routes/web.php` con los mismos nombres que Fortify, así que Wayfinder `@/routes/password` sigue sirviendo.
- **Wayfinder manual:** siempre `php artisan wayfinder:generate --with-form`; sin el flag se pierden los `.form()` y `vue-tsc` falla.
- Tokens CSS copiados de la sección "Implementación" del HTML de identidad. La paleta completa queda como `--brand-*` y `--brand-amber-*`,
  expuesta en Tailwind como `bg-brand-500`, `text-brand-amber-700`, etc.
- Colores hex de los correos: conversión OKLCH → sRGB (`brand-500 #2258e5`, `brand-950 #000431`, `brand-50 #ebf6ff`, `amber-700 #c75800`).
- `public/images/arena-mark.png` se generó con GD (supersampling ×4 del path del arco, caja con radio del 20 %).
  Para regenerarlo hay que dibujarlo de nuevo con el mismo path; el script no quedó en el repo.
