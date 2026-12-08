# Tareas: lista editable en línea, subtareas, prioridades con bandera, personas con avatar y menú flotante

## 0. Prompt inicial

> "las prioridades deben de tener una bandera con un color, en el selector de responsables debe de haber un buscador y
> tambien verse los avatars de los usuarios, horas colocale tiempo en horas para terminar la tarea., grupo no le
> coloques colocale seccion del proyecto, las personas vinculadas debe de funcionar igual que el buscador y avatar del
> usuario, tambien se puede crear subtareas cada tarea en el listado debe de tener un boton de crear subtarea, que
> tambien se puedan crear dandole a un espacio en el estado identado de cada tarea como clickup, en la tabla de tareas
> el espacio mas grande debe de ser el titulo, el responsable y los vinculados debe de estar en una sola columna, el
> responsable aparece primero y los vinculado despues y solo aparecer los avatars si se pasa el puntero pon encima
> aparece un title con el nombre completo, quitale el gurpo o las secciones como ahora se llamara, cuando se entre a un
> proyecto el menu principal se debera colapsar, y si se abre tener un fix que no mueva el contenido de la vista,
> tambien me gustaria que todos los campos se pudieran modificar en la misma linea, y si no caben que haya un escrol
> horizontal."

Cambio mediano, sin plan previo: se hizo directo porque cada parte es acotada.

## 1. Qué se pidió, qué se hizo y por qué

- **Prioridades:** bandera rellena con color (urgente roja, alta naranja, normal azul, baja gris). Se elige en una
  lista con banderas al crear, en el detalle y en la fila de la lista.
- **Responsable:** selector con buscador y avatares, al crear, en el detalle y en la lista.
- **Vinculados:** el mismo buscador, ahora con avatares.
- **Textos:**
  - "Horas" → "Tiempo para terminar (horas)" (en la tabla: "Tiempo (horas)");
  - "Grupos" → "Sección del proyecto" en el formulario y "Sección" en el detalle;
  - mensajes de validación con los nombres nuevos.
- **Subtareas:**
  - cada fila tiene un botón "Crear subtarea" (aparece al pasar el puntero);
  - las subtareas van indentadas debajo de su tarea, con una flecha para mostrarlas y el número de subtareas;
  - debajo de las subtareas hay un campo indentado para crear otra con solo el título y Enter, como ClickUp;
  - una subtarea no puede tener subtareas (un solo nivel);
  - al eliminar una tarea se eliminan sus subtareas.
- **Tabla de tareas:**
  - el título es la columna más ancha;
  - "Personas" reúne al responsable y a los vinculados en una sola columna, solo con avatares. El responsable va
    primero, con un anillo de color. Al pasar el puntero se ve el nombre completo, y con un clic se editan los dos;
  - se quitaron las columnas de secciones (grupos) y de vinculados.
- **Edición en la misma línea:** en cada fila se editan estado, prioridad, personas, fechas, tiempo, teams y
  dependencias.
  - El título se abre con un clic y se renombra con el lápiz.
  - Cada cambio se guarda al momento.
  - Si las columnas no caben, aparece scroll horizontal.
- **Menú principal:**
  - al entrar a un proyecto se colapsa (solo íconos);
  - si se abre, flota encima del contenido sin moverlo;
  - se cierra al hacer clic afuera o al navegar;
  - al salir del proyecto vuelve como la persona lo tenía.

## 2. Archivos

| Archivo | Estado | Propósito |
|---|---|---|
| `database/migrations/2026_12_08_150000_add_parent_to_tasks_table.php` | creado | `tasks.id_parent` (FK a `tasks`, cascade). |
| `app/Models/Task.php` | editado | `id_parent` fillable; `parent()` y `subtasks()`. |
| `app/Http/Requests/TaskRequest.php` | editado | Regla `id_parent` y nombres de campos nuevos. |
| `app/Http/Controllers/TaskController.php` | editado | `destroy` borra subtareas; columnas guardadas filtradas por las existentes. |
| `app/Http/Resources/TaskResource.php` | editado | Envía `id_parent`. |
| `config/arena.php` | editado | `task_columns` sin `watchers` ni `groups`. |
| `lang/es/activity.php` | editado | Nombre del campo `hours`. |
| `resources/js/components/tasks/PriorityBadge.vue` | editado | Bandera rellena; exporta `priorityColors`. |
| `resources/js/components/tasks/PriorityPicker.vue` | creado | Selector de prioridad con banderas. |
| `resources/js/components/common/UserPicker.vue` | creado | Una persona, con buscador y avatares. |
| `resources/js/components/common/EntityName.vue` | editado | `kind="user"` con avatar redondo. |
| `resources/js/components/common/MultiSelect.vue` | editado | `avatarKind="user"`. |
| `resources/js/components/tasks/TaskPeopleCell.vue` | creado | Columna Personas. |
| `resources/js/components/tasks/TaskListRow.vue` | creado | Fila con campos editables en línea. |
| `resources/js/components/tasks/TaskList.vue` | reescrito | Estados, subtareas, scroll horizontal y creación rápida. |
| `resources/js/components/tasks/QuickTaskInput.vue` | editado | `groupIds`, `parentId`, `placeholder` y `focus()`. |
| `resources/js/components/tasks/TaskBoard.vue` | editado | `group-ids`. |
| `resources/js/components/tasks/TaskCreateForm.vue` | editado | `PriorityPicker`, `UserPicker`, avatares y textos nuevos. |
| `resources/js/components/tasks/TaskDetail.vue` | editado | Igual que el formulario de crear. |
| `resources/js/components/tasks/taskColumns.ts` | editado | Nombres de columnas. |
| `resources/js/types/models.ts` | editado | `TaskRow.id_parent`; `TaskColumn` sin `watchers` ni `groups`. |
| `resources/js/pages/tasks/Index.vue` | editado | Props nuevas para `TaskList`. |
| `resources/js/components/ui/sidebar/Sidebar.vue` e `index.ts` | editado | Prop `overlay`. |
| `resources/js/components/AppSidebar.vue` | editado | Colapsar en proyectos, flotar al abrir y cerrar al hacer clic afuera. |
| `tests/Feature/TaskManagementTest.php` | editado | Tests de subtareas. |

## 3. Comportamiento relevante

- Las subtareas nuevas empiezan en el primer estado del proyecto y en las mismas secciones que su tarea.
- Si los filtros ocultan la tarea padre, la subtarea se muestra como una tarea normal para que no se pierda.
- El tablero muestra también las subtareas, como tarjetas normales.
- El padre de una subtarea no se puede cambiar después.
- Si la persona había ocultado las columnas que se quitaron, se ignoran sin error.

## 4. Pruebas y verificaciones

- `php artisan migrate` aplicado en la BD local.
- `php artisan test` completo: **215 pasan**.
- `types:check`, `vp check`, `pint` y `vite build`: OK.
- No se revisó en el navegador. Conviene revisar sobre todo la ventanita de Personas (selectores anidados) y el menú
  flotante.

## 5. Pendientes, limitaciones y riesgos

- **Detalle de la tarea:** todavía no lista sus subtareas ni enlaza a la tarea padre.
- **Botón del menú dentro de un proyecto:** abrir o cerrar el menú con su botón guarda esa elección como preferencia
  general (comportamiento del componente de shadcn).
- **Tablero:** no distingue las subtareas de las tareas.

## 6. Detalle técnico (para agentes)

- **Regla de `id_parent`:**
  - al crear: `nullable|integer|exists:tasks,id` con mismo `id_project`, `whereNull('id_parent')` y `withoutTrashed()`;
  - al editar: `prohibited`, que acepta null.
- **`attributesForTask()`** incluye `id_parent`.
- **Edición en la fila:** `useTaskInlineEdit(projectId, task.id).save()`, que hace un PUT con `inline=1`.
- **Teams y dependencias:** se guardan en `@close` del `MultiSelect`, y un `watch(task)` resincroniza los valores.
- **Sidebar:**
  - `overlay`: el hueco queda en `w-[calc(var(--sidebar-width-icon)+(--spacing(4)))]`, el panel lleva `z-30` y, abierto,
    `shadow-xl border rounded-lg`;
  - `AppSidebar` cambia `open.value` sin tocar la cookie; detecta el proyecto con el regex `^/projects/\d+(/|?|$)`;
  - el `pointerdown` que cierra el menú ignora `[data-slot=sidebar]`, `[data-sidebar=trigger]` y los popovers.

---

## Cambio posterior: título de ~1/4 del ancho, cortado con "…"

### 0. Prompt

> "el campo del titulo en la tabla si debe de ser el mas grande pero tampoco tanto, por ahi un cuarto del total, si ya es
> demaciado largo se corta y se pone puntos, y al pasar pos encima el puntero se pone un title con el nombre completo"

### 1. Qué se hizo

- La columna Título usa cerca de un cuarto del ancho (`w-1/4`), en lugar de todo el espacio libre.
- Su contenido tiene un ancho fijo de `max(16rem, 22vw)`. Así los nombres largos se cortan con "…".
- Al pasar el puntero, el `title` muestra el nombre completo.

### 2. Archivos

| Archivo | Estado | Propósito |
|---|---|---|
| `resources/js/components/tasks/TaskList.vue` | editado | Encabezado `w-1/4`. |
| `resources/js/components/tasks/TaskListRow.vue` | editado | Celda `w-1/4` y contenedor de ancho fijo con `truncate`. |

### 4. Verificaciones

- `types:check`, `vp check` y `vite build`: OK.
- No se revisó en el navegador.

---

## Cambio posterior: estados con color, arrastrar filas, botones, filas alternadas y calendario de rango

### 0. Prompts

> "los estados en la seleccion tambien deben de tener el color del punto a que pertenecen, las tareas al pricipio debe de
> tener un lugar para cogerlas y poderlas mover ya sea de estado o de orden de tarea, y el editar y crear subtarea debe de
> quedar al lado, el de borrar tarea si al final de todo"

> "en la tabla debe de haber una tarea en blanco otra en azul celeste otra en blanco y asi etc.. digo el color de la linea"

> "al darle la fecha de inicio se puede en la misma colocar la fecha de cierre dando una fecha igual o despues de la primera
> seleccionada"

> "el depende de coloca ¿Depende de otra tarea?" / "esto lo de depende de es en el formulario de creacion"

> "el color del punto del estado es dentro del selector"

### 1. Qué se hizo

- **Selector de estado:**
  - `StatusPicker`, nuevo, muestra el punto de color en el botón y en cada opción;
  - reemplaza al `<select>` nativo, que no puede mostrar colores, en la lista, el detalle y el formulario de crear.
- **Mover tareas arrastrando:**
  - cada fila tiene al inicio una agarradera (⋮⋮);
  - soltar sobre una fila deja la tarea antes de ella, en el estado de esa fila;
  - soltar sobre un estado (el encabezado o el espacio libre) la deja al final de ese estado;
  - usa la ruta `move` del tablero;
  - solo con permiso de editar.
- **Botones de la fila:**
  - Renombrar y Crear subtarea quedan pegados al título;
  - Borrar va en una columna al final de toda la fila, con confirmación; avisa si se borran también subtareas;
  - Borrar solo aparece con el permiso `tasks.delete`.
- **Filas alternadas:** blanco y celeste (`sky-50`; en modo oscuro `sky-950/30`). Las subtareas toman el color de su tarea.
- **Calendario de rango** (`DateRangePicker`, nuevo):
  - el primer clic marca el inicio y el segundo el cierre;
  - mientras se elige el cierre, los días anteriores al inicio quedan bloqueados (se permite el mismo día);
  - "Quitar fechas" las deja vacías;
  - en la lista, las columnas Inicio y Entrega abren el mismo calendario;
  - en el detalle hay un solo campo "Fechas";
  - en el formulario de crear, "Fecha de inicio y de cierre" envía inputs ocultos.
- **Formulario de crear:** "Depende de" pasa a "¿Depende de otra tarea?".

### 2. Archivos

| Archivo | Estado | Propósito |
|---|---|---|
| `resources/js/components/tasks/StatusPicker.vue` | nuevo | Selector de estado con colores. |
| `resources/js/components/common/DateRangePicker.vue` | nuevo | Calendario de inicio y cierre (reka-ui `RangeCalendar`). |
| `resources/js/components/tasks/TaskListRow.vue` | editado | Agarradera, botones al lado del título, borrar al final, franjas, estado y fechas. |
| `resources/js/components/tasks/TaskList.vue` | editado | Arrastrar y soltar, columnas de agarradera y borrar, franjas alternas. |
| `resources/js/components/tasks/TaskDetail.vue` | editado | `StatusPicker` y `DateRangePicker`. |
| `resources/js/components/tasks/TaskCreateForm.vue` | editado | `StatusPicker`, `DateRangePicker` y la etiqueta "¿Depende de otra tarea?". |
| `resources/js/pages/tasks/Index.vue` | editado | Pasa `canDelete`. |
| `package.json` | editado | `@internationalized/date` como dependencia directa (ya venía con reka-ui). |

### 4. Verificaciones

- Tests de tareas: 28 pasan.
- `types:check`, `vp check` y `vite build`: OK.
- No se revisó en el navegador.

### 6. Detalle técnico

- **Arrastre:**
  - HTML5 drag & drop: solo la agarradera es `draggable`;
  - `setDragImage` usa la fila completa como imagen;
  - las fila y la sección escuchan `dragover` y `drop`; la fila hace `.stop`, para que la sección no reciba el drop.
- **Calendario:**
  - `isDateDisabled` bloquea los días anteriores a `pendingStart`, que se fija con `update:startValue`;
  - se guarda con `update:validModelValue`, es decir, cuando ya hay inicio y cierre;
  - el rango se guarda en `shallowRef`, porque las clases de `@internationalized/date` tienen campos privados que `ref`
    rompe.
- El servidor ya validaba que la entrega no sea antes del inicio (`TaskRequest`).

---

## Cambio posterior: "Ver" y "Crear subtarea" junto a la agarradera

### 0. Prompt

> "el editar le vas a poner ver aun que se pueda editar tambien en conjunto con el de de subtarea deben de quedar al lado del
> icono para correr la tarea"

### 1. Qué se hizo

- El lápiz de editar se reemplaza por **"Ver"** (ícono de ojo). Abre el detalle, donde también se edita todo, incluido el
  título.
- "Ver" y "Crear subtarea" quedan al inicio de la fila, al lado de la agarradera. Aparecen al pasar el puntero.
- Se quitó renombrar dentro de la fila. El título se cambia en el detalle.
- Clic en el título sigue abriendo el detalle.

### 2. Archivos

| Archivo | Estado | Propósito |
|---|---|---|
| `resources/js/components/tasks/TaskListRow.vue` | editado | Primera celda con agarradera, Ver y Crear subtarea; sin renombrar en la fila. |
| `resources/js/components/tasks/TaskList.vue` | editado | Encabezado de la primera columna. |

### 4. Verificaciones

- `types:check`, `vp check` y `vite build`: OK.
- No se revisó en el navegador.

---

## Cambio posterior (corrección): "Editar" en vez de "Ver", siempre visibles

### 0. Prompts

> "no perdon el de ver ya es dandole al nombre de la tarea si el de editar esta bien, ahora dentro de la tarea despues del
> ver debe de haber el boton de editar la tarea" / "aun que ya se pueda editar tal cual"

> "los iconos se editar y crear subtarea se deben de ver siempre"

### 1. Qué se hizo

- Se quitó el ojo "Ver": la tarea se ve con clic en su nombre.
- **Fila:** agarradera, lápiz **"Editar tarea"** y "Crear subtarea". Los dos íconos se ven siempre, no solo al pasar el
  puntero. "Borrar" sigue al final de la fila.
- "Editar tarea" abre la tarea con el título seleccionado, listo para cambiarlo.
- **Dentro de la tarea:** en la barra de arriba hay un botón **"Editar"**, antes de "Copiar enlace". Pone el título en
  edición. Los demás campos se siguen editando en su sitio, como antes.

### 2. Archivos

| Archivo | Estado | Propósito |
|---|---|---|
| `resources/js/components/tasks/TaskListRow.vue` | editado | Lápiz "Editar" (emite `edit`) y Crear subtarea, siempre visibles. |
| `resources/js/components/tasks/TaskList.vue` | editado | Reemite `edit`. |
| `resources/js/pages/tasks/Index.vue` | editado | `edit()` abre la tarea con `editOnOpen`. |
| `resources/js/components/tasks/TaskDetail.vue` | editado | Prop `editMode`, botón "Editar" y `startEdit()` (enfoca el título). |

### 4. Verificaciones

- `types:check`, `vp check` y `vite build`: OK.
- No se revisó en el navegador.

---

## Cambio posterior: subtareas enlazadas con su tarea principal

### 0. Prompt

> "la subtarea al abir debe de decir a que tarea principal pertenece igual en la tabla y que sea un hipervinculo a la tarea
> padre, dentro de la tarea listar tambien todas las subtareas del padre"

### 1. Qué se hizo

- **Detalle de una subtarea:** arriba del título dice "↳ Subtarea de <tarea principal>". El nombre es un enlace que abre la
  tarea principal.
- **Tabla:** cada subtarea muestra al lado de su título "↳ <tarea principal>", en pequeño. Es un enlace a la principal; el
  `title` muestra el nombre completo.
- **Detalle de cualquier tarea de la familia:** bajo los campos hay una sección "Subtareas" (en una subtarea, "Subtareas de
  <principal>").
  - Muestra el avance, por ejemplo "1/3" cerradas.
  - Lista todas las subtareas de la principal con el punto de color y el nombre de su estado.
  - Las cerradas van tachadas y la abierta se marca "(esta)".
  - Cada una es un enlace que la abre.

### 2. Archivos

| Archivo | Estado | Propósito |
|---|---|---|
| `app/Http/Controllers/TaskController.php` | editado | Prop `taskFamily` y método privado `taskFamily()`, con la misma visibilidad que el listado. |
| `resources/js/types/models.ts` | editado | Tipo `TaskFamily`. |
| `resources/js/components/tasks/TaskDetail.vue` | editado | "Subtarea de", la sección Subtareas y el evento `openTask`. |
| `resources/js/components/tasks/TaskListRow.vue` | editado | Enlace "↳ principal" (evento `openParent`). |
| `resources/js/components/tasks/TaskList.vue` | editado | Reemite `openId`. |
| `resources/js/pages/tasks/Index.vue` | editado | `openById()` y pasa `taskFamily`. |
| `tests/Feature/TaskManagementTest.php` | editado | `taskFamily` desde la subtarea y desde la principal. |

### 4. Verificaciones

- Tests de tareas: 28 pasan.
- `types:check`, `vp check`, `pint` y `vite build`: OK.
- No se revisó en el navegador.

### 6. Detalle técnico

- `taskFamily` es una prop diferida (closure): solo se calcula cuando hay una tarea abierta.
- Las subtareas usan la consulta `$visible`, así que solo aparecen las que la persona puede ver.
- En la tabla, el nombre de la principal sale de `taskOptions`, que ya se enviaba para "Depende de".

---

## Cambio posterior: scroll horizontal fijo al crear subtarea, "Ver" en la fila y subtareas en pestaña

### 0. Prompts

> "al crear la subtarea en la tabla el escroll horisontal se corre, no se debe de correr"

> "el editar si mejor ponle ver y quitale el boton de editar al modal de la tarea"

> "las subtareas deben de ir en otra pestaña del modal"

### 1. Qué se hizo

- **Scroll horizontal:** ya no se mueve al crear una subtarea.
  - El campo se enfoca sin desplazar la tabla (`preventScroll`); solo baja la página si el campo no se ve.
  - El campo de subtarea queda fijo a la izquierda (`sticky`).
  - Al guardar, Inertia conserva el scroll horizontal de la tabla (`scroll-region`).
- **Fila:** el lápiz vuelve a ser **"Ver"** (ojo); abre la tarea, donde se edita. Se quitó el botón "Editar" del modal y el
  modo de edición que abría el título seleccionado.
- **Modal:** las subtareas pasan del cuerpo a una pestaña **"Subtareas (n)"** del panel derecho, junto a Comentarios y
  Actividad. Sin subtareas, la pestaña dice "Esta tarea no tiene subtareas".

### 2. Archivos

| Archivo | Estado | Propósito |
|---|---|---|
| `resources/js/components/tasks/QuickTaskInput.vue` | editado | `focusInput()` con `preventScroll`. |
| `resources/js/components/tasks/TaskList.vue` | editado | `scroll-region`, campo de subtarea `sticky`; sin evento `edit`. |
| `resources/js/components/tasks/TaskListRow.vue` | editado | Botón "Ver" en vez de "Editar". |
| `resources/js/components/tasks/TaskDetail.vue` | editado | Sin "Editar" ni `editMode`; pestaña Subtareas. |
| `resources/js/pages/tasks/Index.vue` | editado | Sin `edit()` ni `editOnOpen`. |

### 4. Verificaciones

- Tests de tareas y comentarios: 34 pasan.
- `types:check`, `vp check` y `vite build`: OK.
- No se revisó en el navegador.

---

## Cambio posterior: subtareas en 3 niveles, copias por estado, columna Sprint, "+ Sprint" y filtro por sprint

### 0. Prompts

> "el listado de las subtareas dentro de la tarea es del padre, ose el padre solo puede ver sus subtareas, tambien una
> subtarea puede tener subtareas hasta 3 niveles."

> "en la tabla despues de la fecha de entrega debe de ir el sprint"

> "al pasar subtareas de estados se deben de ver tambien en estas listas de cerrado y ser contadas" / "pero debe de siempre
> crar la subtarea donde esta el padre, ejemplo el padre esta en por hacer, se cierra una subtarea, en el listado de
> cerradas debe de aparecer ahí pero en padre debe de concervar la subtarea como cerrada, el de cerrado queda como un a
> copia y debe de contar como tarea cerrada, asi para todos los estados"

> "cuando se le da a la tarea se debe de ver tambien que sprint esta"

> "en el listado de sprints se podra crear sprints con un +"

> "los filtros de busqueda de arriba tambien se deben de filtrar pos sprint"

### 1. Qué se hizo

- **Subtareas en 3 niveles:**
  - una subtarea puede tener subtareas, hasta 3 niveles debajo de la tarea principal (`ARENA_MAX_SUBTASK_DEPTH`);
  - el servidor rechaza el 4.º nivel;
  - en la tabla cada nivel se indenta más y tiene su flecha y su "+ subtarea";
  - borrar una tarea borra todos sus niveles.
- **Pestaña Subtareas:** muestra solo las subtareas directas de la tarea abierta, con cuántas subtareas tiene cada una.
- **Copias por estado:**
  - una subtarea sigue debajo de su padre con su propio estado;
  - si su estado es distinto al de la tarea principal, además aparece como copia en la sección de su estado, con el enlace
    "↳ padre";
  - el número de cada estado cuenta todas las tareas y subtareas de ese estado.
- **Crear subtarea:** nace en el mismo estado que su padre.
- **Columna Sprint**, después de Entrega: los sprints de la tarea, solo lectura. A quien ya había guardado su elección de
  columnas se le agregó con una migración.
- **Detalle:** fila "Sprint", con el sprint de la tarea o "Sin sprint".
- **"+" para crear sprints:**
  - en el panel de tareas y en la configuración de áreas ("+ Sprint");
  - cierra el sprint actual y empieza el siguiente; si no hay sprints, crea el Sprint 1.
- **Filtro de arriba "Sprint":** lista todos los sprints del proyecto y se combina con los demás filtros.
- **Inicio:** "En proceso, sin cerrar" y "Falta 1 día" van en una segunda línea de su tarjeta.

### 2. Archivos

| Archivo | Estado | Propósito |
|---|---|---|
| `config/arena.php` | editado | `max_subtask_depth` (3) y columna `sprint`. |
| `app/Models/Task.php` | editado | `depth()`, `descendantIds()` y filtro `sprint`. |
| `app/Http/Requests/TaskRequest.php` | editado | `id_parent` con tope de niveles. |
| `app/Http/Requests/TaskFilterRequest.php` | editado | Parámetro `sprint`. |
| `app/Http/Controllers/TaskController.php` | editado | Borrado en cascada; `taskFamily` con hijos directos; prop `maxSubtaskDepth`. |
| `app/Http/Controllers/AreaController.php` | editado | `startSprint()`. |
| `routes/web.php` | editado | `projects.areas.sprints.store`. |
| `database/migrations/2026_12_08_180000_add_sprint_to_task_column_preferences.php` | nuevo | Agrega "sprint" a las preferencias guardadas. |
| `resources/js/components/tasks/TaskList.vue` | editado | Filas recursivas, copias por estado, conteo por estado, estado del padre al crear. |
| `resources/js/components/tasks/TaskListRow.vue` | editado | Sangría por nivel y columna Sprint. |
| `resources/js/components/tasks/TaskDetail.vue` | editado | Pestaña con hijos directos y fila Sprint. |
| `resources/js/components/tasks/TaskAreasPanel.vue` | editado | "+" de sprint siempre disponible. |
| `resources/js/components/projects/AreasPanel.vue` | editado | Botón "+ Sprint". |
| `resources/js/pages/tasks/Index.vue` | editado | Filtro Sprint; `sprintNames` y `maxSubtaskDepth`. |
| `resources/js/components/tasks/taskColumns.ts` | editado | Etiqueta "Sprint". |
| `resources/js/types/models.ts` | editado | `TaskColumn`, `TaskFilters` y `TaskFamily`. |
| `resources/js/pages/Dashboard.vue` | editado | Detalle de cada tarjeta en una segunda línea. |
| `tests/Feature/TaskManagementTest.php` | editado | 3 niveles, rechazo del 4.º, hijos directos y borrado en cascada. |
| `tests/Feature/SprintTest.php` | editado | "+ Sprint" y filtro por sprint. |

### 4. Verificaciones

- Suite completa: 222 tests pasan.
- `types:check`, `vp check`, `pint` y `vite build`: OK.
- No se revisó en el navegador.

### 6. Detalle técnico

- **Copias por estado:** la tarea principal de una subtarea se busca subiendo por `id_parent` dentro de las tareas
  cargadas (`rootStatusOf`). La clave de cada fila lleva el camino, porque la misma subtarea puede verse como copia y
  también bajo su padre.
- **Niveles:** `Task::depth()` sube por los padres, con tope. `descendantIds()` baja por niveles, con tope
  `max_subtask_depth`.

---

## Cambio posterior: día de inicio al crear sprints y filtros visuales

### 0. Prompts

> "al crear un nuevo sprint se debe de poner un dia de inicio y desde ahí se empieza a calcular todo"

> "acuerdate de los filtros de busqueda que estan enceguida del buscador, debe de tener los colores, banderas y avatars,
> agregar tambien los sprints como filtro" / "el ultimo filtro siempre y cuando estemos en un gurpo de backlog o de todas las
> tareas"

### 1. Qué se hizo

- **Día de inicio del sprint:**
  - el "+" de sprints (panel de tareas y configuración) abre un recuadro con "Día de inicio";
  - el recuadro muestra cuándo termina el sprint (inicio + días del sprint) y avisa que el actual se cierra ese día;
  - el día de inicio no puede ser antes del inicio del sprint actual;
  - al crear un área de sprints se pide "Inicio del primer sprint";
  - los siguientes sprints, también los automáticos, se calculan desde esas fechas.
- **Filtros de arriba** (`FilterSelect`): son listas desplegables con lo visual de cada opción.
  - Estado lleva su punto de color, prioridad su bandera y responsable su avatar, con buscador.
  - Abiertas/cerradas y Sprint son listas simples.
  - El filtro activo se resalta.
- **Filtro Sprint:** es el último. Solo aparece viendo todas las tareas o una sección que no es un sprint (backlog).

### 2. Archivos

| Archivo | Estado | Propósito |
|---|---|---|
| `app/Actions/Sprints/CloseSprint.php` | editado | Parámetro `$startsAt`: el actual cierra ese día y el nuevo empieza ahí. |
| `app/Http/Controllers/AreaController.php` | editado | `startSprint()` valida `start_date`; `store()` usa `sprint_start`. |
| `app/Http/Requests/AreaRequest.php` | editado | `sprint_start`, solo al crear un área de sprints. |
| `resources/js/components/projects/NewSprintButton.vue` | nuevo | Recuadro "Nuevo sprint" con el día de inicio. |
| `resources/js/components/projects/AreasPanel.vue` | editado | Usa `NewSprintButton`; campo "Inicio del primer sprint". |
| `resources/js/components/tasks/TaskAreasPanel.vue` | editado | Usa `NewSprintButton`. |
| `resources/js/components/tasks/FilterSelect.vue` | nuevo | Filtro con colores, banderas y avatares. |
| `resources/js/pages/tasks/Index.vue` | editado | Filtros con `FilterSelect`; Sprint al final, condicionado. |
| `app/Support/SelectOptions.php` | editado | `users()` envía `avatar`. |
| `tests/Feature/SprintTest.php` | editado | Día de inicio (área y "+") y su validación. |

### 4. Verificaciones

- Suite completa: 223 tests pasan.
- `types:check`, `vp check`, `pint` y `vite build`: OK.
- No se revisó en el navegador.

---

## Cambio posterior: grupo de copia por defecto, tope de fechas en sprints, sprint en la tabla

### 0. Prompts

> "las tareas y subtareas que estan en un sprint no pueden superar la fecha de cierre mas de la que tiene el sprint"

> "si la tarea ya tiene fecha de cierre y se le asigna el sprint se le debe de advertir al usuario que la fecha de cierre
> se reacomodara o si se quiere que se quite las fechas, dar estas dos opciones en un modal..."

> "en la tabla se podra seleccionar el sprint que se quiere que la tarea este"

> "al crear el sprint siempre preguntar el grupo de copia, si no hay pues se quedara sin copia" / "al momento de crear el
> area de sprints se debe de preguntar cual es el grupo por defecto de copia ... esto modifica la base de datos hazlo"

> "el mas de crear tarias en el menu de los grupos quitalo."

### 1. Qué se hizo

- **BD:** nueva columna `areas.id_copy_group` (nullable, FK a `groups` con `nullOnDelete`). Es el grupo de copia por
  defecto de los sprints.
- **Grupo de copia:**
  - el formulario del área de sprints (crear y editar) pide "Grupo de copia por defecto", que puede ser cualquier sección
    que no sea sprint, o "Sin copia";
  - todo sprint nuevo nace con esa copia: el primero, el del "+" y el automático;
  - el "+" de sprint pregunta "Copiar sus tareas a", con el grupo del área precargado; vacío significa sin copia;
  - si el área no tiene grupo por defecto, el sprint automático hereda la copia del anterior, como antes.
- **Tope de fechas:** la fecha de cierre de una tarea (o subtarea) en un sprint no puede pasar el fin del sprint. Si
  está en varios sprints, cuenta el que termina primero.
  - Al asignar un sprint a una tarea que ya tiene fecha posterior, el servidor responde con el error `sprint_dates` y se
    abre un modal con dos opciones (o Cancelar):
    - "Reacomodar la fecha": la fecha de cierre pasa al fin del sprint; si el inicio quedaba después, pasa al inicio
      del sprint.
    - "Quitar fechas".
  - En cualquier otro caso (cambiar la fecha estando en un sprint, crear la tarea) el error sale en la fecha de cierre.
- **Columna Sprint:** en la tabla es un selector con los sprints no cerrados, más el actual de la tarea si ya cerró, y
  "Sin sprint". Al cambiarlo se reemplaza la sección de sprint y se conservan las demás.
- **Menú de grupos:** se quitó el "+" de crear tarea.

### 2. Archivos

| Archivo | Estado | Propósito |
|---|---|---|
| `database/migrations/2026_12_08_190000_add_copy_group_to_areas_table.php` | nuevo | `areas.id_copy_group`. |
| `app/Models/Area.php`, `app/Http/Resources/AreaResource.php` | editado | `id_copy_group`. |
| `app/Http/Requests/AreaRequest.php` | editado | Valida `id_copy_group` (secciones que no son sprints). |
| `app/Actions/Sprints/StartSprint.php` | editado | El sprint nace con la copia por defecto del área. |
| `app/Actions/Sprints/CloseSprint.php` | editado | Hereda la copia solo si el área no tiene una por defecto. |
| `app/Http/Controllers/AreaController.php` | editado | El "+" recibe `out_groups`. |
| `app/Http/Requests/TaskRequest.php` | editado | Tope de fecha de cierre por sprint; `sprint_dates` = `adjust` o `clear`. |
| `resources/js/composables/useSprintDatesPrompt.ts` | nuevo | Pregunta compartida (estado del modal). |
| `resources/js/components/tasks/SprintDatesDialog.vue` | nuevo | Modal "Reacomodar la fecha" / "Quitar fechas". |
| `resources/js/composables/useTaskInlineEdit.ts` | editado | Con `sprint_dates` abre el modal y reintenta. |
| `resources/js/components/tasks/TaskListRow.vue`, `TaskList.vue` | editado | Selector de sprint (`sprintChoices`). |
| `resources/js/pages/tasks/Index.vue` | editado | `sprintChoices`; monta el modal; sin `@create-task`. |
| `resources/js/components/tasks/TaskAreasPanel.vue` | editado | Sin el "+" de tarea; opciones de copia para el "+" de sprint. |
| `resources/js/components/projects/AreasPanel.vue`, `NewSprintButton.vue` | editado | Grupo de copia por defecto y grupo de copia al crear. |
| `resources/js/types/models.ts` | editado | `AreaRow.id_copy_group`. |
| `tests/Feature/SprintTest.php` | editado | Copia por defecto (área, automático y "+") y tope de fecha (adjust/clear/error). |

### 4. Verificaciones

- Migración aplicada.
- Suite completa: 225 tests pasan.
- `types:check`, `vp check`, `pint` y `vite build`: OK.
- No se revisó en el navegador.

---

## Cambio posterior: inicio por defecto del sprint nuevo = fin del anterior

### 0. Prompt

> "el inicio por defecto del otro sprint debe de ser el mismo dia que se termina el pasado"

### 1. Qué se hizo

- El "+" de sprint abre con "Día de inicio" igual al día en que termina el sprint actual. Si no hay sprint, abre con hoy.
  La fecha se puede cambiar, pero no a antes del inicio del sprint actual.

### 2. Archivos

| Archivo | Estado | Propósito |
|---|---|---|
| `resources/js/components/projects/NewSprintButton.vue` | editado | Valor por defecto del día de inicio. |

### 4. Verificaciones

- `types:check` y `vp check`: OK. No se revisó en el navegador.
