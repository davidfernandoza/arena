# Bloque W — Módulo Documentos de la empresa + visores en línea

## 0. Plan utilizado

`.plans/context/post-mvp/plan.md`, bloque **W**.

- **Menú principal "Documentos".** Muestra los documentos de los proyectos visibles y los de la empresa.
  El super-administrador puede filtrar por empresa.
- **Áreas de documentos de la empresa.**
  - Esquema: `areas.id_project` pasa a nullable y se agrega `areas.id_company`.
  - Ajustes que pidió el auditor: `Group::projectId()` puede ser nulo, y actividad y archivos usan la
    empresa del área.
- **Quién ve un área.**
  - Casilla "Visible para toda la empresa", desmarcada por defecto.
  - Si está desmarcada, solo entran los teams y personas asignados (`area_has_team`, `area_has_user`,
    con soft delete).
- **Documentos de proyecto:** los ve quien ve el proyecto, como antes.
- **Visores en un modal grande:**
  - PDF e imágenes: el navegador.
  - TXT, JSON y CSV: texto.
  - Markdown: `markdown-it` con `html: false`.
  - Word `.docx`: `docx-preview` 0.4.x.
  - Excel `.xlsx`: SheetJS 0.20.3 desde el CDN oficial, con tope de tamaño.
- **Test obligatorio:** un área sin "visible para toda la empresa" no la ve quien no está asignado.

## 1. Qué se pidió, qué se hizo y por qué

- **Nueva opción "Documentos" en el menú principal**, para quien tiene permiso de ver archivos.
  - A la izquierda: las **áreas de la empresa** con sus carpetas, y los **proyectos** que ves con sus
    carpetas.
  - A la derecha: un buscador y la tabla con archivo, ubicación ("Recursos humanos / Contratos" o el nombre
    del proyecto), origen y fecha.
  - El **super-administrador** tiene un selector de empresa ("Todas las empresas" o una sola). Los demás
    solo ven su empresa.
- **Áreas de documentos de la empresa:** son para papeles que no son de un proyecto, como contratos o
  políticas.
  - Las crea y edita quien administra los documentos, con el permiso nuevo **"Ver y administrar todas
    las áreas de documentos de la empresa"**.
  - Cada área tiene la casilla **"Visible para toda la empresa"**, desmarcada por defecto. Así no queda
    abierta por error.
  - Si la casilla no está marcada, solo entran los **teams** y **personas** que elijas.
  - Un candado o un globito al lado del nombre muestra si es privada o de toda la empresa.
- **Carpetas y archivos de la empresa:**
  - Dentro de cada área se crean carpetas.
  - Al elegir una carpeta aparece **"Subir a esta carpeta"**.
  - Subir y descargar usan la misma validación y el mismo disco privado de siempre.
  - Nadie de afuera de un área puede ver, descargar ni subir sus archivos, aunque adivine el link.
- **Ver archivos sin descargarlos.** Al hacer clic en el nombre de un archivo se abre una ventana grande.
  Funciona en Documentos, en el detalle de la tarea y en los comentarios.
  - PDF e imágenes se ven como en el navegador.
  - TXT y JSON se ven como texto; el JSON queda ordenado.
  - CSV y Excel se ven como tabla. Excel tiene pestañas por hoja y muestra máximo 500 filas.
  - Markdown se ve con formato.
  - Word (.docx) se ve como documento.
  - Al lado del nombre hay un ícono para **descargar**.
  - Si el archivo pesa más de 5 MB, o es de un tipo sin vista previa (zip, ppt…), aparece un mensaje y el
    botón de descarga.
- **Ahora se pueden subir archivos `.md` y `.json`**, para que el visor de Markdown y JSON tenga uso.
- **Permiso nuevo para el administrador de empresa:** el administrador de una empresa ya existente lo
  recibe al volver a correr el seeder de roles. Los roles plantilla (product manager, cliente) **no** lo
  tienen.

## 2. Archivos

| Archivo | Cambio |
|---|---|
| `database/migrations/2026_12_02_170000_add_company_documents_to_areas_table.php` | **Nueva.** `id_project` nullable, `id_company` (FK), `is_company_wide`, índice. |
| `database/migrations/2026_12_02_170001_fill_company_of_project_areas.php` | **Nueva**, solo datos: llena `id_company` en las áreas de proyecto existentes. |
| `database/migrations/2026_12_02_170002_create_area_access_tables.php` | **Nueva.** `area_has_team` y `area_has_user` (soft delete). |
| `app/Models/Area.php` | Campos nuevos; `creating` llena `id_company` desde el proyecto; `company()`, `teams()`, `users()`, `isCompanyArea()`, `isVisibleTo()`, `scopeCompanyAreasVisibleTo()`. |
| `app/Models/Group.php` | `projectId(): ?int` (antes `(int)` devolvía 0), `companyId()`, `isVisibleTo()` por área. |
| `app/Models/Contracts/FileOwner.php` | `projectId(): ?int`. |
| `app/Models/Concerns/RecordsActivity.php` | Sin proyecto usa `companyId()` para la empresa de la actividad. |
| `app/Models/FileLink.php` | `scopeVisibleTo($user, $companyId)`: documentos de todo lo que se ve. |
| `app/Http/Controllers/CompanyDocumentController.php` | **Nuevo.** Página `documents/Company`. |
| `app/Http/Controllers/CompanyAreaController.php` | **Nuevo.** Crear, editar y borrar áreas de la empresa. |
| `app/Http/Controllers/CompanyFolderController.php` | **Nuevo.** Crear, renombrar y borrar carpetas; subir archivos. |
| `app/Http/Requests/CompanyAreaRequest.php`, `CompanyFolderRequest.php`, `CompanyFileUploadRequest.php` | **Nuevos.** Validación y permisos. |
| `app/Http/Requests/DocumentFilterRequest.php` | Filtros `company` y `project`. |
| `app/Http/Resources/AreaResource.php`, `DocumentResource.php` | Acceso del área; `project_id` y `folder_id` del documento. |
| `app/Http/Middleware/HandleInertiaRequests.php`, `config/arena.php` | `preview_max_kb` (5120) y `preview_max_rows` (500); `md` y `json` permitidos; permiso `documents.view-all`. |
| `lang/es/permissions.php` | Texto del permiso nuevo. |
| `routes/web.php` | Rutas `documents.*`. |
| `resources/js/components/files/DocumentViewer.vue` | **Nuevo.** Visor en línea. |
| `resources/js/components/files/FileList.vue` | Clic en el nombre abre el visor; ícono de descargar. |
| `resources/js/components/files/FileUploader.vue` | Prop `action` para subir a otra ruta. |
| `resources/js/pages/documents/Company.vue` | **Nueva** página del módulo. |
| `resources/js/composables/useMainNavigation.ts` | Opción "Documentos" en el menú. |
| `resources/js/types/*.ts` | Tipos nuevos. |
| `package.json` / `package-lock.json` | `docx-preview` 0.4.1, `markdown-it` 15.0.3, `xlsx` 0.20.3 (tarball del CDN oficial de SheetJS), versiones exactas. |
| `tests/Feature/CompanyDocumentTest.php` | **Nuevo**, 5 pruebas. |

## 3. Rutas y reglas

- `GET /documents` → `documents.index`. Requiere `files.view`.
- Áreas:
  - `POST /documents/areas` y `PUT /documents/areas/{area}`: requieren `documents.view-all` + `areas.create`
    (crear) o `areas.update` (editar).
  - `DELETE /documents/areas/{area}`: requiere `documents.view-all` + `areas.delete`.
  - Si el área no es de la empresa o es de otra empresa, la respuesta es **404**.
- Carpetas:
  - `POST /documents/areas/{area}/folders`: `groups.create` y ver el área.
  - `PUT /documents/folders/{group}`: `groups.update` y ver el área.
  - `DELETE /documents/folders/{group}`: `groups.delete` y ver el área.
  - Si no puede ver el área, **404**.
- `POST /documents/folders/{group}/files`: `files.create` y ver el área (si no la ve, 404).
- **Quién ve un área de la empresa** (regla única, `scopeCompanyAreasVisibleTo`):
  - Tiene que ser de su misma empresa; el usuario de plataforma puede entrar a todas.
  - Además se cumple una de estas: tiene `documents.view-all`, el área está marcada como de toda la empresa,
    la persona está asignada, o uno de sus teams está asignado.
- `files.show` y `files.destroy` usan la misma regla a través de `Group::isVisibleTo()`.

## 4. Verificaciones

- `php artisan test --compact`: **154 pruebas OK**, 929 aserciones. Son 5 nuevas:
  - **área sin "visible para toda la empresa" oculta a quien no está asignado** (no aparece en la lista,
    `files.show` da 403 y subir da 404);
  - team o persona asignados la ven, y al marcar "toda la empresa" la ve cualquiera de la empresa;
  - otra empresa no la ve ni la edita;
  - la carpeta de la empresa tiene `projectId()` en null y la actividad guarda la empresa correcta;
  - el módulo también lista los documentos de proyectos, y las áreas de proyecto guardan `id_company`.
- `pint`, `phpstan` (0 errores), `vp fmt`, `vue-tsc`, `vp lint`, `npm run build`: OK.
  - Los visores salen en piezas que se bajan solo al usarlos: markdown-it 98 KB, docx-preview 171 KB,
    xlsx 492 KB.
- No hay pruebas de visores, por decisión del plan, y no se probó en navegador real.

## 5. Pendientes, riesgos y desde dónde seguir

- Correr **`php artisan migrate`**. Son 3 migraciones; una solo llena datos y no destruye nada.
- Correr **`php artisan db:seed --class=RolesAndPermissionsSeeder`** para que el administrador de cada
  empresa reciba el permiso nuevo.
- Correr **`npm install`**, por las librerías nuevas.
- **Riesgo aceptado del plan:** docx-preview dibuja el Word en la página. Para limitar el riesgo, después
  de dibujarlo se quitan los enlaces que no sean `http(s)`, `mailto` o anclas internas, y los que quedan
  abren en otra pestaña con `rel` seguro.
- El PDF se muestra en un `iframe` de la misma app, porque el visor de PDF del navegador no funciona con
  `sandbox`. Sigue con `nosniff` y con su tipo de contenido correcto.
- Las carpetas de proyecto se siguen creando y subiendo desde la pestaña Documentos del proyecto. En el
  módulo general se ven y se filtran.
- Un formulario no puede apuntar a una carpeta de la empresa: la validación actual ya lo rechaza porque
  esa carpeta no tiene proyecto.
- Siguiente bloque: **A** (campanita y correo).

## 6. Sección técnica

- `Area::booted()` → `creating`: llena `id_company` desde el proyecto. Así la actividad del área se queda
  con la empresa sin cambiar `RecordsActivity`.
- `RecordsActivity::activityCompanyId()`: si no hay proyecto y el modelo tiene `companyId()` (Group), lo
  usa.
- `FileLink::scopeVisibleTo()`: un `OR` de cuatro condiciones, todas con subconsultas:
  - carpetas de proyectos visibles;
  - carpetas de áreas de empresa visibles (`id_project` null);
  - tareas visibles;
  - comentarios de tareas visibles.
- Visor:
  - `HEAD` antes de bajar el archivo, para leer `Content-Length` y respetar el tope; también se revisa
    `blob.size`.
  - Las librerías se importan con `import()` dinámico.
  - Excel: `sheetRows` limita el parseo; las celdas se pintan como texto de Vue (no `sheet_to_html`), con
    `cellFormula` y `cellHTML` en false.
  - CSV: un parser propio, pequeño, que acepta comillas, coma y punto y coma.
  - Markdown: `v-html` solo con la salida de markdown-it con `html: false`.
