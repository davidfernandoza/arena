# Bloque U — Copiar configuración de otro proyecto + pestaña Formularios

## 0. Plan utilizado

`.plans/context/post-mvp/plan.md`, bloque **U**:

- Desplegable "Copiar configuración de…" al crear un proyecto.
  - Lo que copia: estados, áreas, grupos (sin sprints), dependencias entre grupos (remapeadas) y teams.
  - Lo que no copia: el líder (llega con el team), tareas, comentarios, archivos y formularios.
- Acción `CopyProjectConfiguration` dentro de `CreateProject`, en una sola transacción.
- Pestaña "Formularios" dentro del proyecto. La lista de formularios ya cumplía lo pedido; ver punto 5.

## 1. Qué se pidió, qué se hizo y por qué

- **"Nuevo proyecto" tiene "Copiar configuración de…".**
  - Lista los proyectos que la persona puede ver, de la misma empresa. Para un usuario de plataforma, de la empresa elegida.
  - Si eliges uno, el proyecto nuevo nace con:
    - sus mismos estados: nombre, color, orden, si es "cerrado" y descripción;
    - sus mismas áreas, con sus grupos;
    - las mismas flechas de dependencia entre grupos;
    - sus teams.
  - Si no eliges nada, se crea como siempre: estados por defecto y Backlog.
- **Al elegir el proyecto origen, sus teams se suman al campo "Teams".** Así ves quién va a entrar y sus
  líderes antes de guardar. Igual el servidor los agrega, aunque el campo se haya borrado a mano.
- **Sprints:** no se copian los sprints viejos. Si el origen tiene área de sprints, se copia con sus días
  y el proyecto nuevo empieza en **Sprint 1 desde hoy**, igual que cuando creas el área a mano.
- **Lo que NO se copia:** tareas, comentarios, archivos, formularios y fechas de los grupos. El líder
  tampoco, porque es del team (bloque T): al copiar el team, su líder viene con él.
- **Seguridad:** no se puede copiar de un proyecto que no ves ni de otra empresa. Si alguien lo intenta
  forzando la petición, sale el error "Elige un proyecto que puedas ver y que sea de la misma empresa." y
  no se crea nada. Al editar un proyecto el campo no se acepta.
- **Nueva pestaña "Formularios" en el proyecto**, junto a Tareas, Documentos y Configuración. Solo la ve
  quien tiene permiso de ver formularios.
  - Muestra los formularios que crean tareas en un grupo de ese proyecto, con su tipo, respuestas y link
    para compartir.
  - El botón **"Nuevo formulario"** abre la ventana de siempre, pero solo ofrece grupos y estados de ese
    proyecto y personas de su empresa.
  - Clic en un formulario abre el constructor para editarlo.

## 2. Archivos

| Archivo | Cambio |
|---|---|
| `app/Actions/Projects/CopyProjectConfiguration.php` | **Nuevo.** Copia estados, áreas, grupos, dependencias (mapa id viejo → nuevo) y teams; Sprint 1 para el área de sprints. |
| `app/Actions/Projects/CreateProject.php` | Parámetro opcional `?Project $copyFrom`; si viene, usa la acción nueva en vez de los valores por defecto (misma transacción). |
| `app/Http/Requests/ProjectRequest.php` | Regla `copy_from` (solo al crear; `prohibited` al editar), `copySource()` y `visibleSourceQuery()` (visible + misma empresa). |
| `app/Http/Controllers/ProjectController.php` | `store` pasa el origen; `index` envía `copyOptions`. |
| `app/Support/SelectOptions.php` | `projectsToCopy($actor)` nuevo; `groups()` y `statuses()` aceptan `?int $projectId`. |
| `app/Http/Controllers/ProjectFormController.php` | **Nuevo.** `index`: formularios del proyecto + opciones filtradas. |
| `routes/web.php` | `GET projects/{project}/forms` → `projects.forms.index`. |
| `resources/js/pages/projects/Index.vue` | Desplegable "Copiar configuración de…", filtrado por empresa, suma teams del origen. |
| `resources/js/pages/projects/Forms.vue` | **Nueva** página de la pestaña. |
| `resources/js/components/projects/ProjectTabs.vue` | Pestaña "Formularios" (`forms.view`). |
| `tests/Feature/ProjectManagementTest.php` | 3 pruebas nuevas. |
| `resources/js/actions`, `resources/js/routes` | Regenerados por Wayfinder. |

## 3. Rutas y reglas

- `POST /projects` acepta `copy_from` (nullable, entero). Debe ser un proyecto de
  `Project::visibleTo($actor)` y de la empresa del proyecto nuevo.
- `GET /projects/{project}/forms` (`projects.forms.index`) requiere `ProjectPolicy::view` y `forms.view`.
- Crear desde la pestaña usa `POST /forms`, la ruta de siempre, que ya valida que el estado sea del
  proyecto del grupo. Para un usuario de plataforma se envía oculta la empresa del proyecto.
- Sin migraciones nuevas.

## 4. Verificaciones

- `php artisan test --compact`: **147 pruebas OK**, 832 aserciones. Son 3 más que en la fase 0:
  - copia completa: estados, sprint 1, dependencias remapeadas, teams y sin tareas;
  - rechazo de un proyecto de otra empresa;
  - la pestaña lista solo los formularios del proyecto.
- `pint`, `phpstan` (0 errores), `vp fmt`, `vue-tsc`, `vp lint`, `npm run build`: OK.
- No probado en navegador real.

## 5. Pendientes, riesgos y desde dónde seguir

- **El plan pide "crear/editar desde ahí".** Crear se hace en la pestaña, en una ventana. Editar abre el
  constructor (`forms.show`), que es donde se editan configuración y campos. No dupliqué el editor dentro
  de la pestaña.
- **Formularios cuyo grupo destino fue borrado** no aparecen en la pestaña del proyecto. Sí siguen en la
  lista general de Formularios.
- La copia queda en la auditoría como creación de cada estado, área y grupo, porque usa los modelos
  normales.
- Siguiente bloque: **X** (descripción del formulario con formato, TipTap, saneada en servidor). La
  pestaña ya está hecha aquí.

## 6. Sección técnica

- `CopyProjectConfiguration::handle(Project $source, Project $target)`:
  - No abre transacción propia; corre dentro de la de `CreateProject`.
  - Recibe `StartSprint` por constructor.
  - Lee las dependencias de `group_dependencies` activas cuyos dos extremos están en el mapa.
  - Las escribe con `Group::syncPivot` para dejar historial.
  - Los teams se agregan con `attachWithoutDuplicating`.
- Al editar, `ProjectRequest` usa `prohibited` para `copy_from`, así nadie lo usa en un update.
- Front: `copyChoices` filtra por `company_id`. Al cambiar de empresa se limpia el origen si ya no
  aplica. El `watch(copyFrom)` une los teams sin duplicar.
