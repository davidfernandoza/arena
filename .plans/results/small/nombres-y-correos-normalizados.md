# Nombres y correos normalizados en los modelos

## 0. Prompt inicial

Cambio pequeño, sin plan previo. Prompts (en orden):

> "en los modelos para los nombres siempre la primera letra de los nombres deben de ser mayusculas y el resto minusculas."

> "el nombre de las personas si la primera letra de cada palabra, menos los conectores"

> "los correos todos deben de ser minusculas"

> "el nombre de la empresa igual que los nombres de usuarios"

> "nombre de teams tambien" / "el de los teams solo la primera palabra debe de ser formateada, la segunda si se deja como va"

> "el nombre de los proyectos igual que el nombre de las personas"

## 1. Qué se pidió, qué se hizo y por qué

Cada vez que se guarda un nombre o un correo, el sistema lo arregla solo, sin importar cómo lo escriba la persona.
En todos los casos se quitan los espacios de sobra (al inicio, al final y los dobles).

| Qué | Regla | Ejemplo |
|---|---|---|
| Personas (usuarios e invitaciones), empresas y proyectos | Mayúscula inicial en cada palabra, menos los conectores (de, del, la, las, los, el, y, e, da, do, van, von…) que no sean la primera | "MARÍA DE LOS ángeles" → "María de los Ángeles" |
| Teams | Solo se formatea la primera palabra; el resto queda como se escribió | "SOPORTE de QA" → "Soporte de QA" |
| Áreas, sprints, estados, tareas, formularios, campos y opciones | Primera letra en mayúscula, el resto en minúscula | "REPORTE DE Bug" → "Reporte de bug" |
| Correos (usuarios e invitaciones) | Todo en minúscula | "Ana.Perez@Mail.COM" → "ana.perez@mail.com" |

No se tocan los **roles**, porque sus nombres son claves internas en minúscula (ej. `administrador`), ni los
**archivos**, porque su nombre es el nombre real del archivo.

## 2. Archivos

| Archivo | Estado | Propósito |
|---|---|---|
| `app/Casts/NameCase.php` | creado | Cast con 3 modos: `person`, `first` y el de por defecto (primera letra). |
| `app/Casts/Lowercase.php` | creado | Cast de correo en minúscula y sin espacios. |
| `app/Models/User.php`, `Invitation.php` | editado | `full_name` → `NameCase:person`; `email` → `Lowercase`. |
| `app/Models/Company.php`, `Project.php` | editado | `name` → `NameCase:person`. |
| `app/Models/Team.php` | editado | `name` → `NameCase:first`. |
| `app/Models/Area.php`, `Group.php`, `Status.php`, `Task.php`, `Form.php`, `Attribute.php`, `Option.php` | editado | `name` → `NameCase` (primera letra). |
| `tests/Unit/NameCaseTest.php` | creado | Pruebas de los 3 modos y de los correos. |
| `tests/Feature/ActivityTest.php`, `Auth/RegistrationTest.php`, `FormTest.php` | editado | Ajustadas al nuevo formato ("Nuevo Nombre", "Ana", "Empresa de Ana", "Bug:login roto1", "Copia de reporte de bug"). |

## 3. Comportamiento relevante

- La normalización se hace al **asignar** el valor al modelo (cast `set`), así aplica en formularios, seeders, imports
  y cualquier `create`/`update`. Leer el valor no lo cambia.
- Tareas creadas desde formularios públicos: el nombre armado (`Bug:` + respuesta) también queda en minúscula después de
  la primera letra ("Bug:login roto1").
- Las siglas en nombres de personas, empresas y proyectos se pierden ("ACME SAS" → "Acme Sas"). En teams se conservan
  si no están en la primera palabra.

## 4. Pruebas y verificaciones

- `php artisan test` completo: 197 de 198 pasaron. El único fallo fue un `use App\Models\Task;` que faltaba en el test
  nuevo; ya corregido, `NameCaseTest` pasa (7 tests, 17 aserciones).
- `pint`: OK.

## 5. Pendientes, limitaciones y riesgos

- **Los datos que ya están en la base no se cambiaron.** Solo quedan normalizados cuando se vuelvan a guardar. Si se
  quiere, se puede hacer una migración de datos que los recorra y los guarde de nuevo.
- La lista de conectores es fija (`NameCase::CONNECTORS`). Si falta alguno, se agrega ahí.
- Las validaciones `unique` comparan con lo que escribió la persona, no con el valor normalizado. En MySQL la
  comparación no distingue mayúsculas, así que en la práctica no se cuelan duplicados por mayúsculas.

## 6. Detalle técnico (para agentes)

- `NameCase::__construct(string $mode = 'sentence')`; se usa con `NameCase::class.':person'` / `':first'`.
- `set()`: `Str::squish` → según el modo:
  - `first`: `explode(' ', $clean, 2)`, la primera palabra con `Str::ucfirst(mb_strtolower())` y el resto intacto.
  - `person`: `mb_strtolower`, luego `mb_convert_case(MB_CASE_TITLE)` por palabra, salvo conectores en índice > 0.
    `MB_CASE_TITLE` también sube la letra después de `-` y `'` ("José-María", "O'neil").
  - Por defecto: `Str::ucfirst(mb_strtolower())`.
- `Lowercase::set()`: `Str::lower(trim())`. Fortify ya tenía `lowercase_usernames => true` para el login.
- Team, Project y Option no tenían `casts()`: se agregó el método con PHPDoc.
- Al editar con scripts en este entorno (Git Bash en Windows): `sed` con `\\` en patrones de namespaces falló sin
  avisar y un script PHP con regex vació 12 modelos. Se restauraron con `git checkout` (no tenían cambios previos). Para
  editar archivos PHP, mejor usar Edit o `str_replace` con validación antes de escribir.
