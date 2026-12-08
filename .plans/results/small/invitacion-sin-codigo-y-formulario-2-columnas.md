# Invitación sin código y formulario en 2 columnas

## 0. Prompt inicial

> "el formulario de invitacion lo primero que se pregunta es la foto y los inputs en 2 columnas, la invitacion llega con
> un codigo eso para que eso no se necesita"

Cambio pequeño, sin plan previo.

## 1. Qué se pidió, qué se hizo y por qué

- **Formulario de aceptar invitación:**
  - lo primero es la foto de perfil;
  - debajo, los campos en 2 columnas: nombre y correo, tipo y número de documento, contraseña y confirmación;
  - la página es más ancha para que quepan las 2 columnas.
- **El correo ya no muestra código.** Solo trae el botón "Terminar mi registro", que lleva directo al formulario.
- **Se quitó la pantalla de "escribe tu correo y el código".**
  - Si alguien abre la página sin pasar por el botón, o con un enlace vencido, usado o reemplazado, ve un aviso:
    "usa el botón del correo o pide que te reenvíen la invitación".
  - El enlace "Usar otro código" también se quitó.

## 2. Archivos

| Archivo | Estado | Propósito |
|---|---|---|
| `resources/js/pages/auth/AcceptInvitation.vue` | editado | Foto primero y campos en 2 columnas; aviso cuando no hay invitación. |
| `resources/js/layouts/AuthLayout.vue` | editado | Pasa la opción `wide`. |
| `resources/js/layouts/auth/AuthSimpleLayout.vue` | editado | `wide` → `max-w-2xl` (por defecto `max-w-sm`). |
| `app/Http/Controllers/InvitationAcceptController.php` | editado | Sin `verify()`, sin `?cambiar` ni `codeLength`; docs y mensaje de error. |
| `routes/web.php` | editado | Se quitó `POST invitations/accept/code` (`invitations.accept.verify`). |
| `app/Notifications/InvitationNotification.php` | editado | `code => null`, texto y preheader sin código. |
| `app/Models/Invitation.php` | editado | Se quitó `findUsable()` (correo + código), que ya no se usaba. |
| `tests/Feature/InvitationTest.php` | editado | Los tests usan la URL del botón y no el código. |
| `tests/Feature/MailFormatTest.php` | editado | La invitación muestra el botón y no muestra el código. |

## 3. Comportamiento relevante

- El "código" sigue existiendo por dentro, como hash en `token_hash`:
  - el enlace lleva `v = linkVersion()`, derivada de ese hash;
  - al reenviar se genera un código nuevo y los enlaces viejos dejan de servir.
- Nunca se muestra a nadie.

## 4. Pruebas y verificaciones

- `php artisan test`: 209 tests.
  - 208 pasaron en la primera corrida.
  - Falló `MailFormatTest` porque esperaba el código en el correo. Se actualizó y pasa.
- `wayfinder:generate --with-form`, `types:check`, `vp check`, `pint` y `vite build`: OK.
- No se revisó en el navegador.

## 5. Pendientes, limitaciones y riesgos

- Las invitaciones enviadas antes de este cambio traen el código y el botón. El botón sigue sirviendo, pero el código
  ya no tiene dónde escribirse.
- Si el correo de la persona no permite abrir enlaces (filtros corporativos), ya no queda la opción del código. La
  salida es reenviar la invitación.

## 6. Detalle técnico (para agentes)

- **Flujo:** `GET invitations/accept/{id}?v&expires&signature` (`link`, middleware `signed`) → `session[invitation.accept_id]`
  → `GET invitations/accept` (`show`) → `POST invitations/accept` (`store`).
- **Props de la página:** `{ invitation | null, passwordRules }`.
- **Layout:** `defineOptions({ layout: { title, description, wide: true } })`.
- **Wayfinder:** regenerar con `--with-form`. Sin el flag se rompen los tipos de los `.form()` en otras páginas.
- **Tests:** el helper `invite()` devuelve la URL del botón y comprueba `viewData['code'] === null`.

---

## Cambio posterior: correo bloqueado

### 0. Prompt

> "el correo no se puede modificar en el registro de una invitacion"

### 1. Qué se hizo

- En el formulario, el correo se ve claramente bloqueado: el campo está deshabilitado y tiene un candado.
- Debajo dice "Es el correo de la invitación y no se puede cambiar."
- El servidor ya ignoraba cualquier correo enviado: la cuenta se crea siempre con el de la invitación. Ahora hay un
  test que lo comprueba.

### 2. Archivos

| Archivo | Estado | Propósito |
|---|---|---|
| `resources/js/pages/auth/AcceptInvitation.vue` | editado | Input `disabled`, icono `Lock` y texto de ayuda. |
| `tests/Feature/InvitationTest.php` | editado | `test_email_cannot_be_changed_when_finishing_registration`. |

### 4. Verificaciones

- Tests de invitación: 12 pasan.
- `types:check`, `vp check`, `pint` y `vite build`: OK.
- No se revisó en el navegador.

### 6. Detalle técnico

- El input no tiene `name`: nunca viaja en el formulario.
- `store()` valida solo documento, contraseña y avatar.
- `AcceptInvitation::handle()` usa `$invitation->email`.

---

## Cambio posterior: nombre editable

### 0. Prompt

> "el nombre si, este no me deja editarlo"

### 1. Qué se hizo

- Al terminar el registro, el invitado puede corregir su nombre:
  - el campo viene lleno con el nombre de la invitación y es obligatorio;
  - se guarda con el formato de nombres de personas (mayúscula en cada palabra, menos los conectores).
- El correo sigue bloqueado.

### 2. Archivos

| Archivo | Estado | Propósito |
|---|---|---|
| `resources/js/pages/auth/AcceptInvitation.vue` | editado | Input `full_name` editable (`name`, `required`, `InputError`). |
| `app/Http/Controllers/InvitationAcceptController.php` | editado | Valida `full_name` (required, max 255) y lo pasa a la acción. |
| `app/Actions/Invitations/AcceptInvitation.php` | editado | Usa `$account['full_name']` en vez del nombre de la invitación. |
| `tests/Feature/InvitationTest.php` | editado | `account()` envía `full_name`. Test nuevo: vacío da error y corregido se guarda normalizado. |

### 4. Verificaciones

- Tests de invitación: 13 pasan.
- `types:check`, `vp check`, `pint` y `vite build`: OK.
- No se revisó en el navegador.

### 5. Limitaciones

- La invitación guarda el nombre original. El nuevo solo queda en el usuario.

### 6. Detalle técnico

- `AcceptInvitation::handle()` recibe `$account = {full_name, password, document_type, document_number}`.
