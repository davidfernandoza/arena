# Verificación de correo por código y correos con diseño (HTML + texto plano)

## 0. Prompt inicial

> "la verificacion de correo se debe de enviar un codigo al correo y en la pestaña donde se envia la validacion ahora
> se debe de pedir el codigo, los correos deben de tener un diseño bonito hecho en blade y tambien debe de tener texto
> plano para no caer en spam"

Cambio pequeño, sin plan previo. Antes de esto se corrigió `.env` (`MAIL_MAILER=log` → `smtp`) para que Mailtrap reciba correos.

## 1. Qué se pidió, qué se hizo y por qué

- **Código en vez de enlace:** al registrarse, pedir reenvío o cambiar el correo en el perfil, llega un código de 6 dígitos.
  La pantalla "Verifica tu correo" ahora tiene 6 casillas para escribirlo.
- **Seguridad del código:** vence en 15 minutos, sirve una sola vez, se invalida al pedir uno nuevo y se anula tras 5 intentos fallidos.
  Además hay un límite de 6 intentos por minuto. El código no se guarda en claro: en caché queda su HMAC con `APP_KEY`.
- **Correos con diseño:** todos (verificación, recuperar contraseña, invitación y avisos del sistema) usan una sola plantilla Blade
  con tarjeta, botón, código grande y pie de página. Cada correo lleva también una versión en texto plano, que ayuda a no caer en spam.

## 2. Archivos

| Archivo | Estado | Propósito |
|---|---|---|
| `app/Actions/Auth/EmailVerificationCode.php` | creado | Genera, guarda (HMAC en caché) y valida códigos; controla vencimiento e intentos. |
| `app/Http/Controllers/Auth/VerifyEmailCodeController.php` | creado | `POST /email/verify-code` (`verification.code`): valida el código y marca el correo. |
| `app/Notifications/VerifyEmailCodeNotification.php` | creado | Correo con el código (no va en cola: la persona lo espera en pantalla). |
| `app/Notifications/ResetPasswordNotification.php` | creado | Reemplaza el correo de Laravel para restablecer la contraseña. |
| `app/Support/BrandedMail.php` | creado | Construye cualquier correo con la plantilla HTML + texto. |
| `resources/views/emails/branded.blade.php` | creado | Plantilla HTML (tablas + estilos en línea, compatible con Gmail, Outlook y Apple Mail; con preheader). |
| `resources/views/emails/branded-text.blade.php` | creado | Versión de texto plano. |
| `app/Models/User.php` | editado | `sendEmailVerificationNotification()` y `sendPasswordResetNotification()` usan los correos nuevos. |
| `app/Notifications/InvitationNotification.php`, `ArenaNotification.php` | editado | Usan `BrandedMail`. |
| `app/Http/Controllers/Settings/ProfileController.php` | editado | Si cambia el correo, envía el código de una vez. |
| `app/Providers/FortifyServiceProvider.php` | editado | La vista de verificación recibe email, largo y minutos; limitador `verification-code`. |
| `routes/web.php` | editado | Ruta `verification.code`. |
| `config/arena.php` | editado | `email_verification` (largo 6, 15 min, 5 intentos) y `mail.brand_color`. |
| `resources/js/pages/auth/VerifyEmail.vue` | reescrito | Campo de código (InputOTP), botón "Enviar un código nuevo" y cerrar sesión. |
| `resources/js/pages/settings/Profile.vue` | editado | Textos de código y enlace a la pantalla de verificación. |
| `tests/Feature/Auth/VerifyEmailCodeTest.php` | creado | Pruebas del código y del formato del correo. |
| `tests/Feature/Auth/VerificationNotificationTest.php`, `PasswordResetTest.php` | editado | Apuntan a las notificaciones nuevas. |
| `.env` | editado (local) | `MAIL_MAILER=smtp`. |

## 3. Comportamiento relevante

- Reenviar el código reutiliza la ruta de Fortify `verification.send`, que llama a `User::sendEmailVerificationNotification()`.
- Las rutas de Fortify para verificar por enlace siguen existiendo (sus tests pasan), pero ya ningún correo manda enlace.
- El código guarda el correo al que se envió: si el correo cambia, el código viejo deja de servir.
- Fallar un intento no alarga el vencimiento del código (se guarda `expires_at`).
- Invitación y avisos siguen en cola: hace falta un worker corriendo (`composer dev` o `php artisan queue:work`).
  Verificación y recuperar contraseña se envían al instante.

## 4. Pruebas y verificaciones

- `php artisan test` en `tests/Feature/Auth`, `InvitationTest`, `NotificationTest` y `Settings`: 56 pasan, más 4 nuevos en `VerifyEmailCodeTest` (todos pasan).
- `npm run types:check`: sin errores. `npm run build`: OK. `pint --dirty`: OK.
- Se enviaron a Mailtrap dos correos reales de muestra (código y recuperar contraseña) al usuario seed.
- La suite completa no se corrió entera porque tarda más de 10 minutos en esta máquina.

## 5. Pendientes, limitaciones y riesgos

- `MAIL_FROM_ADDRESS` sigue en `hello@example.com`. En producción hay que usar un remitente del dominio, con SPF, DKIM y DMARC configurados;
  el texto plano ayuda, pero esto es lo que más pesa contra el spam.
- La plantilla usa el nombre de la app como logo en texto. Si se quiere un logo en imagen, debe ser un PNG con URL pública absoluta
  (los SVG no se ven en Gmail ni en Outlook).
- Los códigos viven en la caché (`CACHE_STORE=database`): si se limpia la caché, hay que pedir uno nuevo.

## 6. Detalle técnico (para agentes)

- Clave de caché `email-verification-code:{user_id}` → `{hash: hmac_sha256(code, app.key), email, attempts, expires_at}`.
  `verify()` compara con `hash_equals`, borra la clave si coincide, si cambió el email o si se pasó de `max_attempts`.
- El limitador `verification-code` (6/min por usuario) se separó del de Fortify (`throttle:6,1`), porque Laravel usa la misma clave
  (sha1 del id de usuario) para todos los throttles sin nombre con la misma firma, y el reenvío consumía los intentos.
- `BrandedMail::make(subject, {preheader, greeting, intro[], code?, action?{text,url}, outro[]})` →
  `MailMessage::view(['emails.branded', 'emails.branded-text'], $data)`. La vista de texto usa `{!! !!}` (text/plain, sin riesgo de HTML).
- El test de formato envía con el mailer `array` y lee `getHtmlBody()` y `getTextBody()` del último mensaje del transporte.
- `VerifyEmailCodeController` redirige a `fortify.home?verified=1` (igual que el `VerifyEmailController` de Fortify).
