# Bloque X — Formularios: descripción con formato

## 0. Plan utilizado

`.plans/context/post-mvp/plan.md`, bloque **X**:

- La descripción del formulario usa el mismo editor que la descripción de las tareas (TipTap).
- Se guarda como HTML, se limpia en el servidor y se muestra con formato en la página pública.
- La pestaña "Formularios" del proyecto ya quedó hecha en el bloque U.

## 1. Qué se pidió, qué se hizo y por qué

- **La descripción del formulario ahora tiene formato.**
  - Al crear o editar un formulario, el campo "Descripción" es el mismo editor de las tareas: negritas,
    listas, checklist, tablas, enlaces y títulos.
  - Funciona en la lista general de Formularios, en el constructor y en la pestaña del proyecto.
- **La página pública** que llena la gente muestra la descripción con ese formato.
- **Seguridad:** esa página la ve gente de afuera, así que el servidor limpia el texto antes de guardarlo.
  - Usa la misma lista blanca de las tareas.
  - Quita scripts, estilos, enlaces `javascript:` y cualquier etiqueta rara.
  - Aquí **no se permiten imágenes** dentro de la descripción.
  - El tope de largo sube de 5.000 a 50.000 caracteres, porque el HTML ocupa más que el texto.
- **Arreglo que venía de la fase 0:** las descripciones guardadas antes eran texto plano sin limpiar, y
  ahora se muestran como HTML. Una migración las pasa al formato nuevo:
  - Si eran texto plano, cada bloque queda como párrafo, los saltos de línea se respetan y los
    caracteres como `<` o `&` se ven tal cual.
  - Si ya traían etiquetas, se limpian con la lista blanca.
  - Cubre las descripciones de **tareas** y de **formularios**.
  - En las tareas se respetan las imágenes que sean archivos de esa misma tarea.

## 2. Archivos

| Archivo | Cambio |
|---|---|
| `app/Support/RichText.php` | Nuevos `fromStored()` (texto viejo o HTML a HTML limpio) y `fromPlainText()` (escapa y arma párrafos). |
| `app/Http/Requests/FormSettingsRequest.php` | `description` máx. `RichText::MAX_LENGTH`; nuevo `attributesForForm()` (limpia la descripción sin imágenes y agrega la empresa). |
| `app/Http/Controllers/FormController.php` | `store` y `update` usan `attributesForForm()`. |
| `database/migrations/2026_12_02_160000_convert_descriptions_to_rich_text.php` | **Nueva.** Solo datos: convierte `tasks.description` y `forms.description`. |
| `resources/js/components/forms/FormSettingsFields.vue` | `Textarea` → `RichTextEditor`, cargado solo al usarse. |
| `resources/js/pages/public/FormFill.vue` | Descripción con `RichTextView`. |
| `tests/Feature/FormTest.php` | 2 pruebas nuevas. |

## 3. Rutas y reglas

- Sin rutas nuevas.
- `description` del formulario: `nullable|string|max:50000`; se guarda con `RichText::sanitize($html, [])`.
- La migración es idempotente: pasar HTML ya limpio lo deja igual. **No se puede deshacer**.

## 4. Verificaciones

- `php artisan test --compact`: **149 pruebas OK**, 849 aserciones. Las nuevas pruebas cubren:
  - limpieza al editar: se queda `<strong>` y se van `<script>`, `<img>` y `javascript:`, y la página
    pública recibe el HTML limpio;
  - conversión de texto plano viejo a párrafos escapados, limpieza de atributos raros y texto vacío
    convertido a null.
- `pint`, `phpstan` (0 errores), `vp fmt`, `vue-tsc`, `vp lint`, `npm run build`: OK.
- No probado en navegador real.

## 5. Pendientes, riesgos y desde dónde seguir

- Hay que correr **`php artisan migrate`**: incluye la conversión de descripciones, que no se puede
  deshacer. Conviene un respaldo de la base antes si hay datos reales.
- Un texto viejo que tuviera algo con forma de etiqueta, por ejemplo `<b>`, se trata como HTML: la
  etiqueta no permitida se quita y su texto se queda.
- Siguiente bloque: **W**, módulo Documentos de la empresa.

## 6. Sección técnica

- `fromStored()` detecta HTML con `/<\/?[a-z][a-z0-9]*(\s[^>]*)?>/i`. Si no hay coincidencia, usa
  `fromPlainText()`: `e()` + `<p>` por bloque y `<br>` por salto simple. Siempre termina en `sanitize()`.
- La migración recorre las filas por bloques (`chunkById(200)`) y solo actualiza las que cambian.
  - Para tareas lee los archivos permitidos de `model_has_file`, con `model_name = 'task'` y sin borrar.
- `RichTextView` usa `v-html` solo con HTML que pasó por la lista blanca del servidor.
