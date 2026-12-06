# Bloque G — Formularios: vista previa, duplicar y abrir/cerrar recepción

## 0. Plan utilizado

`.plans/context/post-mvp/plan.md`, bloque **G**. Sigue el orden de la sección 3.1, punto 5: C, **G**, J, M.

Lo que pide:

- vista previa dentro del constructor (antes "Abrir" llevaba a la página real);
- duplicar un formulario;
- cerrar y abrir la recepción de respuestas sin borrar el formulario.

## 1. Qué se pidió, qué se hizo y por qué

- **Vista previa en el constructor.** El constructor ahora tiene dos pestañas:
  - **Campos:** donde se arma el formulario, igual que antes.
  - **Vista previa:** muestra el formulario tal como lo ve quien lo llena, con nombre, descripción, cada
    campo y sus opciones.
    - Se puede escribir en la vista previa para probar, pero el botón "Enviar" está desactivado, así que no
      crea tareas.
    - La vista previa y la página pública usan el mismo componente, así que siempre se ven iguales.
- **Duplicar.** El botón "Duplicar" crea una copia llamada "Copia de …" y abre su constructor.
  - Se copia: la configuración (grupo y estado destino, tipo, descripción y nombre base de la tarea), los
    campos con su orden, si son obligatorios y sus opciones, y las personas permitidas si es cerrado.
  - No se copia: las respuestas (la copia empieza en 0). La copia tiene **su propio link** y nace
    recibiendo respuestas.
  - El original no cambia.
- **Cerrar o abrir la recepción.** El botón "Cerrar recepción" / "Abrir recepción" está en el constructor.
  - Arriba se ve una etiqueta "Recibiendo respuestas" o "Recepción cerrada".
  - En las listas de formularios (general y pestaña del proyecto) hay una columna nueva, "Recepción":
    Abierta o Cerrada.
  - Con la recepción cerrada, quien abre el link ve el aviso "Este formulario no está recibiendo
    respuestas", sin campos.
  - Si alguien intenta enviar igual (por ejemplo, con la página abierta desde antes), el servidor lo
    rechaza y no crea la tarea.
  - Nada se borra: al abrirla otra vez, el mismo link vuelve a funcionar.
- **Permisos:**
  - abrir o cerrar la recepción requiere `forms.update`;
  - duplicar requiere ver el formulario y `forms.create`;
  - nadie puede tocar formularios de otra empresa (responde 404).

## 2. Archivos

| Archivo | Cambio |
|---|---|
| `database/migrations/2026_12_02_190000_add_is_accepting_responses_to_forms_table.php` | **Nueva.** Columna `is_accepting_responses` (default true). |
| `app/Models/Form.php` | Columna nueva (cast, default) y **`fillFields()`**: campos tal como los ve quien llena. |
| `app/Actions/Forms/DuplicateForm.php` | **Nuevo.** Copia formulario, campos, opciones y permitidos. |
| `app/Http/Controllers/FormController.php` | `duplicate()`, `toggleResponses()` y prop `preview` en `show()`. |
| `app/Http/Controllers/PublicFormController.php` | Usa `fillFields()` y envía `accepting`; con la recepción cerrada no manda campos. |
| `app/Http/Requests/SubmitFormRequest.php` | `after()`: error "form" si la recepción está cerrada. |
| `app/Http/Resources/FormResource.php` | `is_accepting_responses`. |
| `routes/web.php` | `forms.duplicate` y `forms.responses`. |
| `resources/js/components/forms/FormFieldInput.vue` | **Nuevo.** Un campo para llenar; lo comparten la página pública y la vista previa. |
| `resources/js/pages/public/FormFill.vue` | Usa `FormFieldInput` y muestra el aviso de recepción cerrada. |
| `resources/js/pages/forms/Show.vue` | Pestañas Campos / Vista previa y botones Duplicar y Cerrar/Abrir recepción. |
| `resources/js/pages/forms/Index.vue`, `pages/projects/Forms.vue` | Columna "Recepción". |
| `resources/js/types/models.ts` | `FormRow.is_accepting_responses` y tipo `FillField`. |
| `tests/Feature/FormTest.php` | 4 pruebas nuevas. |

## 3. Rutas y reglas

- `POST /forms/{form}/duplicate` → `FormPolicy::view` + `FormPolicy::create`. Redirige al constructor de la
  copia.
- `PATCH /forms/{form}/responses` con `accepting` (true/false) → `FormPolicy::update`.
  - El cambio queda en la actividad (`RecordsActivity`).
- `POST /f/{uuid}` con la recepción cerrada → error `form`. No se validan respuestas y no se crea tarea.

## 4. Verificaciones

- `php artisan test --compact`: **166 pruebas OK** (1029 aserciones). Las 4 nuevas cubren:
  - con la recepción cerrada, el link muestra el aviso sin campos, el envío se rechaza y no se crea tarea;
    al abrirla otra vez, se acepta;
  - alguien de otra empresa no puede abrir ni cerrar la recepción (404);
  - duplicar copia nombre, tipo, campos, obligatoriedad, opciones y permitidos, con uuid nuevo y 0
    respuestas, y el original no cambia;
  - el constructor manda la vista previa igual que la página pública: "nombre de la tarea" sale como
    texto y las opciones van con su nombre.
- `pint`, `phpstan` (0 errores), `vp fmt`, `vue-tsc`, `vp lint`, `npm run build`: OK.
- No probado en navegador real.

## 5. Pendientes, riesgos y desde dónde seguir

- Correr **`php artisan migrate`**. Es 1 columna nueva, y todos los formularios existentes quedan
  recibiendo respuestas.
- En la vista previa, el campo de archivos deja elegir archivos, pero no los sube.
- Siguiente bloque: **J** (sprints: si el cron estuvo apagado, ponerse al día en una sola ejecución).

## 6. Sección técnica

- `Form::fillFields()` reemplaza el armado que estaba dentro de `PublicFormController::show()`. Así la
  página pública y la vista previa (prop `preview`) usan la misma fuente.
- `SubmitFormRequest::rules()`, con la recepción cerrada, devuelve solo la trampa `website`. `after()`
  agrega el error `form`, para que el usuario no vea errores de "campo obligatorio" que no aplican.
- `DuplicateForm` corre en `DB::transaction`. Copia con `fields()->create()` y `options()->create()`, y los
  permitidos con `syncPivot()`. Los campos y opciones borrados (soft delete) no se copian, porque las
  relaciones los excluyen.
- En la vista previa, `FormFieldInput` recibe `id-prefix="preview"`, y el `<form>` usa `@submit.prevent`
  con el botón desactivado.
