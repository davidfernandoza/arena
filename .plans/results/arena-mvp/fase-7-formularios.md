# Fase 7 — Formularios dinámicos (+ decisiones sobre borrado y antivirus)

## 0. Plan utilizado

`.plans/context/arena-mvp/plan.md`, sección "Fase 7" (P10, P11 y segunda auditoría: `SubmitForm` sin
re-filtrar por empresa; creador solo si es de la misma empresa).
Pedido previo del usuario: soft delete en todo el sistema (sin limpieza de archivos) y un plan aparte de
antivirus → creado en `.plans/context/antivirus/plan.md`.

## 1. Qué se pidió, qué se hizo y por qué

- **Menú "Formularios"**: lista con tipo, cuántas respuestas lleva y botón "Copiar link".
- **Crear formulario**: nombre, descripción, público o cerrado (con la lista de personas que pueden
  llenarlo), nombre base de la tarea, grupo y estado donde se crea la tarea (el estado se filtra según el
  proyecto del grupo).
- **Constructor**: agregar/editar/eliminar campos: Sí/No, texto corto, texto largo, número, fecha,
  lista de opciones (con editor de opciones), archivo, lista de registros (personas, teams o proyectos de
  la empresa) y "nombre de la tarea". Se marca obligatorio y su orden.
- **Reglas del constructor**: solo un campo "nombre de la tarea"; "lista de opciones" necesita al menos
  una opción; "lista de registros" solo en formularios cerrados (y uno con esos campos no puede volverse público).
- **Página para llenar** (`/f/<código>`), sin el menú de la app y adaptada al celular. Público: sin
  iniciar sesión. Cerrado: pide iniciar sesión y estar en la lista. El campo "nombre de la tarea" se ve
  como un texto normal.
- **Al enviar** se crea una tarea en el grupo/estado elegido con nombre consecutivo:
  `Bug:Login roto1`, `Bug:Pago falla2`… (sin campo de nombre: `Bug:1`). Se guardan las respuestas y
  los archivos. Si quien llena es de la misma empresa queda como creador; si es invitado o de otra
  empresa, la tarea queda sin creador (así no gana acceso a ella).
- **Protección anti-spam**: máximo 10 envíos por minuto por IP (configurable) y una "trampa" invisible
  para robots.
- **En la tarea** se ve la sección "Respuestas del formulario" (pregunta, respuesta y archivos).
- **Seguridad de "lista de registros"**: solo columnas de una lista blanca (`config/arena.php`), nunca
  contraseñas; y solo muestra registros de la empresa del formulario.

## 2. Archivos

**Creados**
- Migración `2026_11_30_204843_add_task_counter_to_forms_table.php`.
- Modelos `Form`, `Attribute` (campo), `Option`, `ModelAttribute`, `Response` (dueño de archivos).
- `app/Enums/Concerns/HasLabels.php` (etiquetas/opciones de enums, reutilizado por `TaskPriority`,
  `FormType`, `AttributeType`).
- `database/seeders/ModelAttributesSeeder.php`, `lang/es/forms.php`.
- `app/Policies/FormPolicy.php`.
- Requests `FormSettingsRequest`, `FormFieldRequest`, `SubmitFormRequest`.
- Resources `FormResource`, `FormFieldResource`, `ResponseResource`.
- `app/Actions/Forms/SubmitForm.php`.
- Controladores `FormController`, `FormFieldController`, `PublicFormController`.
- Vue: `pages/forms/{Index,Show}.vue`, `pages/public/FormFill.vue`,
  `components/forms/{FormSettingsFields,FormFieldEditor,CopyLinkButton}.vue`.
- `tests/Feature/FormTest.php`.
- Plan: `.plans/context/antivirus/plan.md`.

**Editados**
- `app/Enums/{TaskPriority,FormType,AttributeType}.php` (usan `HasLabels`).
- `app/Models/Task.php` (`responses()`), `app/Support/SelectOptions.php` (`groups()`, `statuses()`).
- `app/Providers/AppServiceProvider.php`: alias `response`, `team`, `project`; limitador `forms-public`.
- `app/Http/Resources/TaskResource.php` + `TaskController`: respuestas de la tarea abierta.
- `config/arena.php`: `form_model_attributes` (lista blanca), `forms_public_throttle`.
- `database/seeders/DatabaseSeeder.php`: llama `ModelAttributesSeeder`.
- `routes/web.php`: `GET|POST f/{uuid}` (fuera de login), `forms` y `forms.fields`.
- Vue: `app.ts` (páginas `public/*` sin layout), `pages/tasks/Index.vue` (respuestas),
  `components/files/FileDropInput.vue` (prop `name`), `composables/useMainNavigation.ts`, `types/models.ts`.
- `.plans/results/arena-mvp/fase-6-archivos-documentos.md`: decisión sin limpieza de archivos.

**Base de datos local:** migración aplicada; catálogo `model_attributes` sembrado (user/team/project).

## 3. Rutas y reglas

| Ruta | Regla |
|---|---|
| `GET /forms`, `POST /forms`, `GET/PUT/DELETE /forms/{form}` | `forms.*` + misma empresa |
| `POST/PUT/DELETE /forms/{form}/fields/{field}` | `forms.update` del formulario; campo de otro formulario → 404 |
| `GET /f/{uuid}` | público: cualquiera; cerrado: login (si no, va a login) + en la lista (si no, 403) |
| `POST /f/{uuid}` | igual + `throttle:forms-public` + validación dinámica por tipo + trampa `website` |

## 4. Verificaciones

- `php artisan test`: 107 pasan, 2 saltados. Nuevos: 9 tests (invitado llena público → nombres
  `Bug:Login roto1`/`Bug:Pago falla2`, sin creador, grupo, respuestas y archivo; `Bug:1` sin campo de
  nombre; obligatorios + trampa; cerrado: login/403/permitido con creador; otra empresa sin creador;
  reglas del constructor; lista de registros solo de la empresa y no volver público; grupo de otra
  empresa; páginas del constructor y respuestas en la tarea).
- `phpstan` 0, `pint` OK, `vue-tsc` OK, `vp lint` OK, `npm run build` OK.

## 5. Pendientes, riesgos y desde dónde seguir

- Archivos subidos por formularios públicos no se analizan con antivirus hasta implementar
  `.plans/context/antivirus/plan.md`.
- No hay vista previa del formulario dentro del constructor (se usa "Abrir", que abre la página real).
- Reordenar campos es con el número de orden (no arrastrando).
- **Continuar desde:** Fase 8 (dashboard).

## 6. Sección técnica

- `Form::findForFilling($uuid)` quita `CompanyScope`; `Form::project()` resuelve grupo→área→proyecto sin scopes.
- `SubmitForm`: transacción + `lockForUpdate` del formulario + `increment('task_counter')`; `CreateTask` con
  proyecto/estado resueltos y `?creator` (misma empresa); `Response` por campo (`id_option` para opciones,
  id del registro en `response` para model_attribute, archivos con `StoreFiles` sobre la respuesta).
- `SubmitFormRequest`: reglas por `AttributeType` (`answers.{id}`); bin = `array|max` + `FileRules::single()`;
  model_attribute = `Rule::in(optionsFor(company))`.
- La relación de campos se llama `Form::fields()` porque `attributes` choca con la propiedad interna de Eloquent.
- `ModelAttribute::optionsFor()` usa `withoutGlobalScopes()->where('id_company')` (no depende del usuario logueado).
- Rutas de campos: `->scoped(['field' => 'id'])` → `$form->fields()` en el binding.
- Página pública: layout `null` en `app.ts` para `public/*`; éxito con `session('form_sent')` y redirect GET.
