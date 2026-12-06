# Bloque C — Menciones escribiendo "@" en el comentario

## 0. Plan utilizado

`.plans/context/post-mvp/plan.md`, bloque **C**: autocompletado dentro del texto, en lugar del selector
que se usaba antes. Las reglas de validación son las mismas. Orden según la sección 3.1, punto 5:
C, G, J, M.

**M no tiene trabajo propio.** Pide vista previa de más tipos de archivo (Office y texto), y eso ya quedó
hecho en W con los visores.

## 1. Qué se pidió, qué se hizo y por qué

- **Mencionar escribiendo "@".** En la caja de comentario escribes `@` y aparece una lista con las
  personas que pueden ver la tarea.
  - La lista se filtra mientras escribes y no le importan tildes ni mayúsculas: `@jose` encuentra a
    "José".
  - Te mueves con las flechas, eliges con Enter, Tab o un clic, y cierras con Esc.
  - Al elegir, queda `@Nombre Apellido` dentro del texto y esa persona queda mencionada.
  - Debajo de la caja dice "Mencionas a: …", para que se vea a quién le va a llegar.
- **Si borras el nombre del texto, deja de estar mencionada.** Así no hay menciones "fantasma".
- **Igual al editar un comentario:** la edición usa la misma caja y parte del texto y las menciones
  guardados.
- **Se quitó el selector aparte de "Etiquetar personas".**
- **El servidor no cambió.** Sigue validando que solo se mencione a quien puede ver la tarea.
  - El aviso "te mencionaron" (bloque A) funciona igual.

## 2. Archivos

| Archivo | Cambio |
|---|---|
| `resources/js/components/tasks/MentionTextarea.vue` | **Nuevo.** Caja con "@", lista filtrada, teclado y envío de `mentions[]`. |
| `resources/js/components/tasks/TaskComments.vue` | La caja nueva usa `MentionTextarea` y se limpia al enviar. |
| `resources/js/components/tasks/CommentItem.vue` | La edición usa `MentionTextarea` y `startEdit()` reinicia el texto. |

## 3. Rutas y reglas

- Sin cambios: `comments.store` y `comments.update` reciben `comment` y `mentions[]`.
- `CommentRequest` valida que cada mencionado pueda ver la tarea.

## 4. Verificaciones

- `CommentTest` y `NotificationTest` (13 pruebas): OK. El backend no cambió, así que no hay pruebas
  nuevas; el plan no pide pruebas de UI.
- `vp fmt`, `vue-tsc`, `vp lint`, `npm run build`: OK.
- No probado en navegador real.

## 5. Pendientes, riesgos y desde dónde seguir

- Si dos personas se llaman igual, las dos aparecen en la lista. La que eliges es la que queda
  mencionada, pero en el texto se ven iguales.
- El nombre en el texto es texto normal, sin resaltar. La lista de mencionados se sigue viendo debajo de
  cada comentario, como antes.
- Siguiente bloque: **G** (Formularios: vista previa, duplicar, abrir/cerrar recepción).

## 6. Sección técnica

- Detecta la mención con `/(?:^|\s)@([^\s@]{0,30})$/u` sobre el texto que está antes del cursor.
- Normaliza con `NFD` y quita los diacríticos para comparar sin tildes.
- Las menciones son un `v-model:mentions` y se mandan con `<input type="hidden" name="mentions[]">`.
- Un `watch(text)` quita las menciones cuyo `@Nombre` ya no está en el texto.
- `@mousedown.prevent` en la lista evita que el `blur` del textarea la cierre antes de elegir.
