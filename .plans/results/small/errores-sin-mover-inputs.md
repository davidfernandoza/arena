# Los errores de los campos ya no mueven los inputs

## 0. Prompt inicial

> "el error que aparece en cada input debajo lo que hace es que el input se suba y que pierda posicion, arregla esto por
> esjemplo este error "El campo número de documento ya ha sido registrado." pon esto en agents.md como regla"

Cambio pequeño, sin plan previo.

## 1. Qué se pidió, qué se hizo y por qué

**El problema:** en las filas con dos o más campos lado a lado (por ejemplo, Tipo y Número de documento), cuando
aparecía un error debajo de uno, esa celda quedaba más alta. La celda vecina se estiraba para igualarla y su etiqueta
e input se movían.

**La solución:** se agregó `items-start` a esas filas. Cada campo conserva su altura y el error solo crece hacia abajo.
La regla quedó escrita en `AGENTS.md` para que todos los formularios nuevos la cumplan.

## 2. Archivos

| Archivo | Estado | Propósito |
|---|---|---|
| `resources/js/components/common/DocumentFields.vue` | editado | `items-start` en la fila Tipo / Número de documento. |
| `resources/js/components/projects/StatusesPanel.vue` | editado | `items-start` en la fila Color / Orden. |
| `resources/js/components/tasks/TaskCreateForm.vue` | editado | `items-start` en las 3 filas de campos. |
| `AGENTS.md` | editado | Nueva regla "Formularios: los errores no deben mover los inputs". |

## 3. Comportamiento relevante

Con un error en un solo campo de la fila, los demás campos quedan en su lugar.
`FormFieldEditor.vue` usa `items-end` a propósito y no se tocó: esa fila no tiene `InputError`.

## 4. Pruebas y verificaciones

`vp check` en los 3 archivos: OK. `npm run types:check`: OK. No se revisó en el navegador.

## 5. Pendientes, limitaciones y riesgos

Ninguno.

## 6. Detalle técnico (para agentes)

Causa: en un grid padre con `align-items: stretch` (el valor por defecto), una celda más corta se estira, y su grid
interno (`grid gap-2`) reparte el alto sobrante entre sus filas (`align-content: normal`, que se comporta como stretch).
Con `items-start` en el padre las celdas no se estiran.
