# Registro en tres pasos: correo + contraseña → código → tus datos

## 0. Prompt inicial

> "quiero que al registrarse el primer usuario que es el que crea la cuenta el primer formulario sea solo email y pasword,
> luego se debe de pedir el codigo de verificacion y luego ya el resto de la informacion del usuario y ahí se debe de
> preguntar tambien el avatar foto de perfil"

Cambio pequeño, sin plan previo.

## 1. Qué se pidió, qué se hizo y por qué

Nuevo flujo para quien crea la cuenta (dueño de la empresa):

1. **Registro:** solo correo, contraseña y confirmación.
2. **Verificación:** la pantalla pide el código que llegó al correo (ya existía).
3. **Asistente, paso nuevo "Tus datos":** nombre completo, tipo y número de documento, y foto de perfil (opcional, con recorte).
4. Siguen los pasos que ya existían: Empresa → Teams → Usuarios → Proyectos.

"Tus datos" y "Empresa" no se pueden saltar. Hasta terminar el asistente, el sistema siempre lleva a la persona ahí
(middleware `onboarding`, que ya existía).

## 2. Archivos

| Archivo | Estado | Propósito |
|---|---|---|
| `app/Actions/Fortify/CreateNewUser.php` | editado | Valida solo correo y contraseña; nombre temporal = parte del correo antes de la @. |
| `resources/js/pages/auth/Register.vue` | editado | Formulario de solo correo y contraseña. |
| `config/arena.php` | editado | `onboarding_steps` empieza con `profile`. |
| `lang/es/onboarding.php` | editado | Etiqueta "Tus datos". |
| `app/Models/Company.php` | editado | `onboardingStepNumber(name)`: número del paso por su nombre (sin números fijos). |
| `app/Http/Requests/OnboardingProfileRequest.php` | creado | Valida nombre, documento (único) y foto; solo para quien hace el asistente. |
| `app/Http/Controllers/OnboardingController.php` | editado | `updateProfile()`; envía `profile`; `updateCompany()` exige "Tus datos" hecho; `next()` usa números de paso por nombre. |
| `routes/web.php` | editado | `PUT onboarding/profile` (`onboarding.profile`). |
| `resources/js/pages/onboarding/Index.vue` | editado | Paso "Cuéntanos de ti"; los pasos se eligen por nombre, no por número. |
| `tests/Feature/Auth/RegistrationTest.php`, `OnboardingTest.php`, `ProfileImageTest.php` | editado | Flujo nuevo. |

## 3. Comportamiento relevante

- Al registrarse, `full_name` queda temporal (ej. `ana` para `ana@x.com`) y el documento vacío.
  La empresa nace como "Empresa de ana".
- En "Tus datos", el nombre no se precarga mientras sea el temporal (o sea, mientras no haya documento),
  para que la persona escriba su nombre real.
- Pasos por número: 1 Tus datos, 2 Empresa, 3 Teams, 4 Usuarios, 5 Proyectos.
  `next()` solo funciona desde el paso 3 en adelante.

## 4. Pruebas y verificaciones

- `php artisan test` en Onboarding, Auth/*, ProfileImage, Invitation, Dashboard y UserDocument: **57 pasan, 314 aserciones**.
- `npm run types:check`: OK. `vp check` en los archivos de frontend tocados: OK. `pint`: OK.
- En la BD local no hay empresas a medio asistente, así que no hizo falta mover pasos.

## 5. Pendientes, limitaciones y riesgos

- Si en otro ambiente hay empresas a medio asistente, su `onboarding_step` ahora apunta a un paso diferente
  (se corrió uno). Antes de desplegar en un ambiente con empresas en ese estado, hay que sumarles 1
  o reiniciarlas al paso 1.
- No se probó en el navegador.

## 6. Detalle técnico (para agentes)

- `Company::onboardingStepNumber('company')` es el número del paso empresa. El primer paso opcional es ese + 1.
- `updateProfile()` corre en una transacción: `fill(full_name, document_type, document_number)`,
  `ReplaceImage` del avatar y `advance()`.
- El paso "profile" envía `profile.full_name = null` si `document_number` es null (señal de que el nombre es temporal).
- En `Index.vue`: `current = steps[step-1].key`; `hasNav` oculta Atrás/Siguiente en `profile` y `company`.
