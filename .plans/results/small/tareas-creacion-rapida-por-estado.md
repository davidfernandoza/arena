# Tareas: creación rápida en cada estado (estilo ClickUp)

## 0. Prompt inicial

> "quiero que haya un espacio en cada estado de la tarea que se pueda escribir directamente y que funcione como en
> clickup que solo se escriba el titulo y al darle enter se cree la tarea"

Cambio pequeño, sin plan previo.

## 1. Qué se pidió, qué se hizo y por qué

- Al final de cada estado hay un campo "Agregar tarea y presionar Enter":
  - en la vista lista, al final de cada sección (también cuando está vacía);
  - en el tablero, al final de cada columna.
- Se escribe solo el título y, con Enter, la tarea se crea en ese estado.
- Después de crear, el campo queda vacío y con el cursor listo para la siguiente.
- Escape borra lo escrito.
- Valores por defecto:
  - prioridad "normal";
  - grupo: el elegido en el menú de áreas o, si no hay uno elegido, el primero del proyecto.
- El resto (descripción, responsable, fechas…) se completa después en el detalle.
- Solo aparece con el permiso `tasks.create`.
- El botón "+" con el formulario completo sigue igual.

## 2. Archivos

| Archivo | Estado | Propósito |
|---|---|---|
| `resources/js/components/tasks/QuickTaskInput.vue` | creado | Campo de título; Enter → `router.post` a `tasks.store`. |
| `resources/js/components/tasks/TaskList.vue` | editado | Props `projectId` y `quickGroupId`; campo al final de cada sección. |
| `resources/js/components/tasks/TaskBoard.vue` | editado | Props `canCreate` y `quickGroupId`; campo al final de cada columna. |
| `resources/js/pages/tasks/Index.vue` | editado | `quickGroupId` y paso de props. |
| `tests/Feature/TaskManagementTest.php` | editado | Test con el payload mínimo del campo rápido. |

## 3. Comportamiento relevante

- Cada tarea creada muestra el aviso "Tarea creada.".
- Si la tarea no cumple los filtros activos (por ejemplo, otro responsable), se crea pero no aparece en la vista
  filtrada.
- Si hay errores de validación, se muestran debajo del campo.

## 4. Pruebas y verificaciones

- `php artisan test` completo: **213 pasan**.
- `types:check`, `vp check` y `vite build`: OK.
- No se revisó en el navegador.

## 5. Pendientes, limitaciones y riesgos

- No se valida que el grupo elegido no sea un sprint cerrado. Si se filtra por un sprint cerrado, la tarea rápida
  queda en ese sprint.

## 6. Detalle técnico (para agentes)

- Payload: `{name, id_status, priority: 'normal', groups: [quickGroupId]}`.
- Opciones del `post`: `preserveScroll`, `preserveState`; en `onFinish` vuelve a enfocar el campo.
- `quickGroupId = selectedGroup ?? areas[0].groups[0].id ?? null`, igual que el `create()` del formulario completo.
- En la lista, el texto "Sin tareas en este estado." solo se muestra si no se puede crear rápido.
