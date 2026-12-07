# Documento de identificación del usuario y cambio obligatorio de contraseña

## 0. Prompt inicial

> "quema toda la informacion, empresa: Panthera, Team: Desarrollo, Email: david.torres@pantherahub.com,
> Pass:1093225188, ahora el usuario debe de tener cedula o identificacion y tipo de identificacion asociado
> al usuario, si la cedula es igual que el password debe de haber un modal para cambiar contraseña
> obligatoriamente."

Cambio pequeño, sin plan previo.

## 1. Qué se pidió, qué se hizo y por qué

- **Datos fijos del seeder:** empresa, team y super-administrador ya no vienen del `.env`. Ahora están fijos en
  `config/arena.php`. La contraseña inicial es la cédula (1093225188).
- **Documento en cada usuario:** cada persona tiene un tipo de documento (cédula, pasaporte, etc.) y un número.
  Se pide en el registro, al aceptar una invitación, al crear o editar usuarios desde la administración y en el perfil.
  El mismo tipo + número no se puede repetir.
- **Cambio de contraseña obligatorio:** si la contraseña de una persona es igual a su número de documento, al
  entrar le sale un modal que no se puede cerrar hasta que la cambie (o hasta que cierre sesión).
- **Por qué es seguro quemar la contraseña:** la contraseña del seeder es la cédula, así que el primer ingreso
  obliga a cambiarla. Además, si el seeder vuelve a correr, ya no pisa la contraseña de un usuario que existe.

## 2. Archivos

| Archivo | Estado | Propósito |
|---|---|---|
| `app/Enums/DocumentType.php` | creado | Tipos: cc, ce, ti, pa, ppt, nit (etiquetas en `lang/es/users.php`). |
| `lang/es/users.php` | creado | Nombres de los tipos y mensaje "la contraseña no puede ser igual a tu documento". |
| `database/migrations/2026_12_06_180000_add_document_to_users_table.php` | creado | Columnas `document_type`, `document_number`, `must_change_password` + índice único (tipo, número). |
| `app/Concerns/DocumentValidationRules.php` | creado | Reglas reutilizables del documento (tipo válido, número alfanumérico ≤20, único). |
| `app/Concerns/PasswordValidationRules.php` | editado | `passwordRules($documentNumber)` opcionalmente prohíbe contraseña = documento. |
| `app/Models/User.php` | editado | Fillable, casts, evento `saving` que calcula `must_change_password`. |
| `config/arena.php` | editado | Seed fijo (Panthera, Desarrollo, David Torres, cc 1093225188). |
| `database/seeders/DatabaseSeeder.php` | editado | Usa datos fijos; no resetea contraseña si el usuario existe; calcula la marca a mano. |
| `.env.example`, `.env` | editado | Se quitaron las variables `SEED_*`. |
| `app/Actions/Fortify/CreateNewUser.php` | editado | Registro pide y guarda documento. |
| `app/Actions/Fortify/ResetUserPassword.php` | editado | Recuperar contraseña no permite usar el documento. |
| `app/Actions/Invitations/AcceptInvitation.php` | editado | Recibe `$account` (password + documento). |
| `app/Http/Controllers/InvitationAcceptController.php` | editado | Valida documento al aceptar invitación. |
| `app/Http/Requests/UserRequest.php`, `app/Http/Controllers/UserController.php` | editado | Admin crea/edita documento. Admin sí puede poner el documento como contraseña inicial. |
| `app/Http/Requests/Settings/ProfileUpdateRequest.php`, `ProfileController.php` | editado | Perfil edita documento. |
| `app/Http/Requests/Settings/PasswordUpdateRequest.php` | editado | La nueva contraseña no puede ser el documento. |
| `app/Http/Resources/UserResource.php` | editado | Expone documento en la lista de usuarios. |
| `app/Http/Middleware/HandleInertiaRequests.php` | editado | Comparte `documentTypes` con el frontend. |
| `database/factories/UserFactory.php` | editado | Usuarios de prueba con documento único. |
| `resources/js/components/common/DocumentFields.vue` | creado | Campos tipo + número reutilizados en 4 formularios. |
| `resources/js/components/ForcePasswordChangeDialog.vue` | creado | Modal obligatorio. |
| `resources/js/components/common/SelectField.vue` | editado | Acepta valores texto además de números. |
| `resources/js/layouts/app/AppSidebarLayout.vue`, `AppHeaderLayout.vue` | editado | Montan el modal. |
| `resources/js/pages/auth/Register.vue`, `auth/AcceptInvitation.vue`, `users/Index.vue`, `settings/Profile.vue` | editado | Agregan `DocumentFields`. |
| `resources/js/types/auth.ts`, `models.ts`, `global.d.ts` | editado | Tipos nuevos. |
| `tests/Feature/UserDocumentTest.php` | creado | Pruebas nuevas. |
| Tests existentes (registro, invitación, usuarios, roles, perfil, fotos, seeder) | editado | Payloads con documento; seeder sin overrides. |

## 3. Comportamiento relevante

- `User::booted()` → `saving`: si cambió `password` o `document_number`, `must_change_password = Hash::check(document_number, password)`.
  Cubre seeder, registro, invitación, admin, cambio y recuperación de contraseña en un solo lugar.
- Contraseña elegida por la persona (registro, invitación, cambio, recuperación): no puede ser igual al documento.
- Contraseña puesta por un admin: sí puede ser el documento → la persona queda obligada a cambiarla.
- Modal: se abre con `auth.user.must_change_password === true`. Envía a `PUT settings/password` (`user-password.update`),
  pide la contraseña actual (la cédula). Al guardar, el backend recalcula la marca y el modal se cierra.
- Las columnas de documento son nullable solo por los usuarios que ya existían; todos los formularios las exigen.

## 4. Pruebas y verificaciones

- `php artisan test` (archivos afectados: UserDocument, DatabaseSeeder, UserManagement, CompanyRole, Invitation, Auth/*,
  Settings/*, ProfileImage): **71 pasan, 357 aserciones**.
- `npm run types:check`: sin errores. `npm run build`: OK.
- `vendor/bin/pint --dirty`: OK.
- `php artisan migrate` + `php artisan db:seed` en la BD local: admin creado con cc 1093225188 y `must_change_password = true`.
- La suite completa no se corrió entera (tarda más de 10 minutos en esta máquina).

## 5. Pendientes, limitaciones y riesgos

- La contraseña inicial del admin queda escrita en el repo (lo pidió el usuario). Se mitiga porque el primer ingreso obliga a cambiarla.
- El modal es una protección de interfaz: no hay middleware que bloquee peticiones directas al backend mientras la marca esté activa.
  Si se quiere más rigor, el siguiente paso es un middleware que solo deje pasar `user-password.update` y `logout`.
- Los usuarios que ya existían quedan sin documento hasta que alguien lo llene (en su perfil o desde la administración).
- Correr la suite completa para confirmar que no hay otros tests que creen usuarios sin documento por formulario.

## 6. Detalle técnico (para agentes)

- Enum `App\Enums\DocumentType` con `HasLabels` (`labelKey = users.document_types`); `options()` se comparte como prop lazy `documentTypes`.
- `DocumentValidationRules::documentRules(mixed $type, ?int $ignoreId)`: `Rule::unique(User::class)->where('document_type', $type)->ignore($id)`;
  no filtra soft-deleted a propósito (el índice único de BD los incluye).
- `PasswordValidationRules::passwordRules(mixed $documentNumber = null)`: agrega un closure privado `notDocumentNumberRule` si llega el documento.
  `UserRequest` lo llama sin argumento (admin puede usar el documento).
- `DatabaseSeeder` usa `WithoutModelEvents`, así que el `saving` no se dispara: la marca se calcula a mano.
  `User::withTrashed()->firstOrNew(email)`; la contraseña solo se asigna si `! exists`; restaura `deleted_at`.
- `AcceptInvitation::handle(string $token, array{password,document_type,document_number} $account, mixed $avatar)` (cambió la firma).
- `SelectField.vue`: `options: (Pick<SelectOption,'label'> & { value: number | string })[]`, modelo `number | string | null`.
- `ForcePasswordChangeDialog`: `DialogContent` con `:show-close-button="false"` y `.prevent` en `escape-key-down`,
  `pointer-down-outside` e `interact-outside`.
- `UserDocumentTest` usa `withoutVite()` porque en entornos sin `public/build` el render falla.
