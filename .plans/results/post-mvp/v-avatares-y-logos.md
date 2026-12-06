# Bloque V — Foto de perfil y logo de empresa

## 0. Plan utilizado

`.plans/context/post-mvp/plan.md`, bloque **V** y revisión del auditor (fila 9 y 5): `cropperjs` (no
`vue-advanced-cropper`), salida cuadrada acotada, validación actual de archivos, disco privado, columnas
`users.id_avatar_file` y `companies.id_logo_file`. V agrega los campos a formularios que ya existían:
paso 1 del asistente (logo), aceptar invitación (avatar), Perfil (avatar) y Empresas (logo).

## 1. Qué se pidió, qué se hizo y por qué

- **Foto de perfil** (opcional) en:
  - **Perfil** (Configuración → Perfil): subir, cambiar o quitar.
  - **Aceptar invitación**: el invitado puede poner su foto al crear su contraseña.
- **Logo de la empresa** (opcional) en:
  - **Empresas** (solo plataforma): al crear o editar.
  - **Paso 1 del asistente** de empresa nueva.
- **Recortar antes de subir:** al elegir una imagen se abre una ventana para mover el cuadro y hacer zoom
  (botones, rueda del mouse o pellizco). Lo que se sube es solo ese cuadrado, achicado a 512×512. Así todas las
  fotos quedan del mismo tamaño y pesan poco.
- **Dónde se ven:**
  - menú de usuario (abajo a la izquierda) y menú lateral (logo y nombre de tu empresa arriba);
  - lista de Usuarios (foto junto al nombre) y lista de Empresas (logo junto al nombre);
  - comentarios (foto del autor);
  - tarjetas de tareas (fotos de los responsables).
  Si alguien no tiene foto, se ven sus iniciales.
- **Privacidad:** las imágenes no tienen enlace público. Solo las ve gente de la misma empresa o de
  plataforma; alguien de otra empresa recibe "no encontrado".
- **Seguridad:** el servidor vuelve a revisar todo: que sea una imagen de verdad (PNG, JPG o WEBP; SVG no,
  porque puede llevar código), máximo 2 MB y 2048 px por lado.
- **Cambiar o quitar** una imagen no borra el archivo viejo de golpe: queda marcado como borrado (soft delete),
  como todo en Arena.

## 2. Archivos

**Creados**
- `database/migrations/2026_12_02_005452_add_avatar_and_logo_files.php`.
- `app/Actions/Files/ReplaceImage.php` (guardar / cambiar / quitar imagen).
- `app/Http/Controllers/ProfileImageController.php` (entregar avatar y logo).
- Vue: `components/common/ImageCropField.vue` (recortador con cropperjs), `components/common/UserAvatar.vue`.
- `tests/Feature/ProfileImageTest.php`.

**Editados**
- `package.json` (`cropperjs` 2.3.1 exacto).
- `config/arena.php` (`images.size`, `max_kb`, `max_dimension`, `extensions`), `app/Support/FileRules.php` (`image()`).
- `routes/web.php` (`users.avatar`, `companies.logo` en grupo solo `auth`).
- Modelos: `User` (`avatarUrl()`, `toRef()`), `Company` (`logoUrl()`).
- Guardado: `Settings/ProfileController` + `ProfileUpdateRequest`, `CompanyController` + `CompanyRequest`,
  `OnboardingController` + `OnboardingCompanyRequest`, `InvitationAcceptController` + `Actions/Invitations/AcceptInvitation`.
- Mostrar: `HandleInertiaRequests` (`auth.user.avatar`, `auth.user.company.logo`, `imageRules`), `UserResource`,
  `CompanyResource`, `TaskResource`, `CommentResource`, `TaskController` (carga `id_avatar_file`).
- Vue: `pages/settings/Profile.vue`, `pages/companies/Index.vue`, `pages/onboarding/Index.vue`,
  `pages/auth/AcceptInvitation.vue`, `pages/users/Index.vue`, `components/AppLogo.vue`,
  `components/tasks/CommentItem.vue`, `components/tasks/TaskCard.vue`; tipos `auth.ts`, `models.ts`, `global.d.ts`.
- `tests/Feature/InvitationTest.php`.

## 3. Rutas y reglas

| Ruta | Quién | Qué hace |
|---|---|---|
| `GET /users/{user}/avatar?v={id}` | con sesión; misma empresa o plataforma | Foto (404 si no aplica) |
| `GET /companies/{company}/logo?v={id}` | con sesión; esa empresa o plataforma | Logo (404 si no aplica) |
| `PATCH /settings/profile` | la persona | + `avatar`, `remove_avatar` |
| `POST/PUT /companies` | plataforma | + `logo`, `remove_logo` |
| `PUT /onboarding/company` | dueño en el asistente | + `logo`, `remove_logo` |
| `POST /invitations/accept/{token}` | invitado | + `avatar` |

- Las rutas de imagen no llevan `verified` ni `onboarding` para que el logo se vea dentro del asistente.
- `?v=` es el id del archivo: al cambiar la imagen cambia la dirección y no se ve la vieja guardada en caché
  (`Cache-Control: private, max-age=31536000, immutable`).

## 4. Verificaciones

- `php artisan test`: **140 pasan** (133 + 7 nuevos):
  - subir, cambiar (la anterior queda en soft delete) y quitar la foto;
  - guardar el perfil sin imagen no borra la foto;
  - PDF y SVG se rechazan;
  - la foto la ve la misma empresa y plataforma; otra empresa recibe 404 (y `nosniff`);
  - logo de empresa por plataforma, visible solo para esa empresa;
  - logo en el paso 1 del asistente;
  - foto al aceptar invitación.
- `phpstan` 0, `pint` OK, `vue-tsc` OK, `vp lint` OK, `vp fmt` aplicado, `npm run build` OK.
- **Sin probar en navegador real** el recortador (cropperjs usa web components; no hay pruebas de navegador en el
  proyecto). Revisar a mano: elegir imagen → recortar → guardar en Perfil.
- **Base de datos local NO migrada** (MySQL apagado).

## 5. Pendientes, riesgos y desde dónde seguir

- Correr `php artisan migrate` con MySQL encendido (dos columnas nuevas, nadie tiene foto/logo al inicio).
- Correr `npm install` (dependencia nueva `cropperjs`).
- El navegador debe soportar `DataTransfer` para poner el archivo recortado en el formulario (todos los
  navegadores actuales lo soportan).
- El recorte se guarda como PNG (respeta transparencia de logos). Fotos 512×512 en PNG pesan ~200–500 KB;
  si se quiere menos peso, cambiar a WEBP en `ImageCropField.vue`.
- Los administradores no pueden poner la foto de otra persona desde Usuarios (el plan no lo pide).
- Menciones y "visto por" en comentarios siguen solo con nombre.
- Siguiente bloque según 3.1: **Y**.

## 6. Sección técnica

- `users.id_avatar_file`, `companies.id_logo_file`: FK `files` nullable, `nullOnDelete`.
- Las imágenes son filas de `files` **sin** vínculo en `model_has_file` → no aparecen en Documentos ni se
  pueden bajar por `files.show` (FilePolicy no encuentra dueño); solo por `ProfileImageController`.
- `ReplaceImage::handle(Model, column, mixed upload, bool remove)`: guarda en `{arena.files.directory}/images/{uuid}.{ext}`;
  transacción: `File::create`, `forceFill([column => id])->save()`, soft delete del anterior; si falla, borra
  del disco. `mixed` porque `Request::file()` puede devolver arreglo (solo acepta `UploadedFile`).
- `FileRules::image($field)`: `nullable|image|max:{max_kb}|extensions|mimes|dimensions:max_width,max_height` +
  `remove_{field}` boolean.
- `User::avatarUrl()` / `Company::logoUrl()` leen `getAttributes()[col] ?? null` para no fallar si la consulta
  no trajo la columna; URL relativa (`route(..., false)`).
- `User::toRef()` = `{id, full_name, avatar}` usado por TaskResource (responsables, otros, creador) y
  CommentResource (autor).
- `HandleInertiaRequests`: `auth.user` = `toArray()` + `avatar` + `company {id, name, logo}`; `imageRules.size`.
- `ImageCropField.vue`: input de elegir (sin name) → diálogo → `new Cropper(img, {container, template})` con
  `cropper-selection aspect-ratio="1"`; confirmar → `selection.$toCanvas({width: size, height: size})` →
  `toBlob('image/png')` → `DataTransfer` al `<input type="file" name>` oculto. Quitar → hidden `remove_{name}=1`.
  Los formularios lo montan con `:key` = URL actual para reiniciarse tras guardar.
- PUT/PATCH con archivo: Wayfinder `.form()` usa POST + `_method`, así PHP lee el multipart.
