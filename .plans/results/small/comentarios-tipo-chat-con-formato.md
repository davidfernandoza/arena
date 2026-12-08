# Comentarios tipo chat, con formato y archivos arrastrados

## 0. Prompt inicial

> "la seccion de comentar debe de ser como un chat, el campo de escritura abajo y el boton ocupando todo el espacio de
> abajo, y el adjuntar archivo bien pero tambien recibir archivos arrastrando, los comentarios tambien deben de ser en
> formato html. osea usar la libreria"

Cambio pequeño, sin plan previo.

## 1. Qué se pidió, qué se hizo y por qué

- **Comentarios como un chat:**
  - los mensajes van arriba, con scroll, y la vista baja sola al último;
  - la caja para escribir queda fija abajo;
  - el botón "Enviar" ocupa todo el ancho;
  - Ctrl/Cmd + Enter también envía.
- **Formato:** la caja usa la misma librería del editor de la descripción (TipTap): negrita, cursiva, tachado, listas,
  código y enlaces. Los comentarios se guardan y se muestran en HTML.
  - Las menciones siguen con "@": quedan en negrita y se avisa a la persona.
- **Archivos:**
  - sigue el botón "Adjuntar archivos";
  - también se pueden arrastrar a cualquier parte del chat (aparece el aviso "Suelta los archivos para adjuntarlos") o
    pegar dentro del texto.
- **Responder:** al elegir "Responder", el cursor queda en la caja.
- **Editar:** usa el mismo editor con formato.

## 2. Archivos

| Archivo | Estado | Propósito |
|---|---|---|
| `resources/js/components/tasks/CommentEditor.vue` | creado | Editor TipTap con menciones "@", envío con Ctrl+Enter y archivos soltados o pegados. |
| `resources/js/components/tasks/TaskComments.vue` | reescrito | Chat: lista con scroll, formulario fijo abajo y archivos arrastrados a todo el chat. |
| `resources/js/components/tasks/CommentItem.vue` | editado | Muestra el HTML (`RichTextView`) y edita con `CommentEditor`. |
| `resources/js/components/tasks/MentionTextarea.vue` | eliminado | Reemplazado por `CommentEditor`. |
| `resources/js/components/files/FileDropInput.vue` | editado | Expone `add(files)`. |
| `resources/js/components/tasks/TaskDetail.vue` | editado | La pestaña Comentarios es flex: el chat ocupa la altura. |
| `app/Http/Requests/CommentRequest.php` | editado | `cleanComment()` (HTML limpio); formato sin texto da error; `max:20000`. |
| `app/Http/Controllers/CommentController.php` | editado | Guarda `cleanComment()`. |
| `app/Http/Resources/CommentResource.php` | editado | `RichText::fromStored()`: los comentarios viejos en texto plano salen como párrafos. |
| `tests/Feature/CommentTest.php` | editado | HTML limpio (sin `script`), vacío con formato y texto viejo escapado. |

## 3. Comportamiento relevante

- El servidor limpia el HTML con la misma lista blanca de la descripción. Los comentarios no admiten imágenes dentro
  del texto: las imágenes van como adjuntos.
- Los comentarios viejos, en texto plano, no se migraron en la base de datos: se convierten al mostrarlos.
- En el HTML guardado el `@` queda como `&#64;`; en pantalla se ve igual.

## 4. Pruebas y verificaciones

- `php artisan test` completo: **216 pasan**.
- `types:check`, `vp check`, `pint` y `vite build`: OK.
- No se revisó en el navegador.

## 5. Pendientes, limitaciones y riesgos

- En el editor, Enter hace un salto de línea; para enviar se usa Ctrl/Cmd + Enter o el botón. Se eligió así para que
  las listas funcionen.

## 6. Detalle técnico (para agentes)

- Las menciones no usan `@tiptap/extension-mention`, que no está instalada:
  - `detect()` lee el texto antes del cursor con `$from.parent.textBetween`;
  - `choose()` reemplaza "@query" por un texto en negrita "@Nombre ".
- `CommentEditor` envía los inputs ocultos `comment` y `mentions[]`. Ctrl+Enter llama a `form.submit()`, que el
  `<Form>` de Inertia expone por `ref`.
- `TaskComments`: `dragover` y `drop` en la `<section>`, y `attachments.add(files)`.
- Backend: `CommentRequest::cleanComment()` llama a `RichText::fromStored()`. En `after()`, si
  `strip_tags(cleanComment())` queda vacío, agrega el error.

---

## Cambio posterior: avatar en la lista de menciones (@)

### 0. Prompt

> "cuando se coloca un @ en comentarios aparece el listado de usuarios pero debe de aparecer tambien el avatar"

### 1. Qué se hizo

- La lista que aparece al escribir @ muestra la foto de cada persona; si no tiene foto, sus iniciales.

### 2. Archivos

| Archivo | Estado | Propósito |
|---|---|---|
| `app/Http/Controllers/TaskController.php` | editado | `mentionOptions` envía `avatar` (`avatarUrl()`). |
| `resources/js/components/tasks/CommentEditor.vue` | editado | `UserAvatar` en cada opción. |

### 4. Verificaciones

- Tests de tareas y comentarios: 34 pasan.
- `types:check`, `vp check`, `pint` y `vite build`: OK.
- No se revisó en el navegador.
