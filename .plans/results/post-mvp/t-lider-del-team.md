# Bloque T — Teams con líder

## 0. Plan utilizado

`.plans/context/post-mvp/plan.md`, bloque **T** (Q12 respondida): el líder es **del team**, uno por team,
se marca al elegir los miembros. Un proyecto tiene **varios líderes**: los de sus teams. No hay líder
propio del proyecto. Test obligatorio: "Un team no puede quedar con dos líderes".

## 1. Qué se pidió, qué se hizo y por qué

- **Cada team puede tener un líder.** En Teams, al crear o editar, debajo de "Miembros" hay un campo
  **"Líder"** que solo deja elegir entre los miembros ya escogidos (o "Sin líder").
- **Solo un líder por team.** Al elegir uno nuevo, el anterior deja de serlo automáticamente.
- **Si sacas al líder del team**, el team queda sin líder (en el formulario se limpia solo). Si esa persona
  vuelve después, regresa como miembro normal, no como líder.
- **La lista de Teams** tiene una columna "Líder" con una coronita.
- **Proyectos:** al elegir teams para un proyecto (crear o editar), debajo aparece cada team con su líder
  ("Backend: Ana", "Diseño: sin líder"). En la configuración del proyecto, cada team se ve con su líder.
  Así se sabe quiénes lideran ese proyecto.
- **Auditoría:** cambiar el líder queda registrado como cambio de "líder" del team.
- **Asistente de empresa (R):** no cambia. Ahí los teams se crean sin miembros (los invitados aún no tienen
  cuenta), así que el líder se pone luego en Teams.

## 2. Archivos

**Creados**
- `database/migrations/2026_12_02_003203_add_is_leader_to_user_in_team_table.php` (`is_leader` bool
  default false + índice `id_team, is_leader`).
- `resources/js/components/teams/TeamLeaders.vue` (lista "team: líder" de los teams elegidos).

**Editados**
- `app/Models/Team.php`: `users()` con `withPivot('is_leader')`; nuevos `leaders()` y `setLeader()`.
- `app/Http/Requests/TeamRequest.php`: `id_leader` nullable, entero, debe estar en `users`; mensaje en español.
- `app/Http/Controllers/TeamController.php`: `setLeader()` tras sincronizar miembros; carga `leaders:id`.
- `app/Http/Resources/TeamResource.php` (`id_leader`), `app/Http/Resources/ProjectResource.php` (cada team con `leader`).
- `app/Http/Controllers/ProjectController.php` (`show` carga `teams.leaders`), `app/Support/SelectOptions.php` (`teams()` con `leader`).
- `lang/es/activity.php` (relación `leader` = "líder").
- Vue: `pages/teams/Index.vue`, `pages/projects/Index.vue`, `pages/projects/Show.vue`; tipos `types/models.ts`, `types/pagination.ts`.
- `tests/Feature/TeamManagementTest.php`.

## 3. Rutas y reglas

Sin rutas nuevas. `POST /teams` y `PUT /teams/{team}` aceptan `id_leader` (opcional).

- `id_leader` debe ser uno de los `users` enviados → si no, error "El líder debe ser uno de los miembros del team."
- Vacío / null → team sin líder.

## 4. Verificaciones

- `php artisan test`: **133 pasan** (130 + 3 nuevos):
  - el team nunca queda con dos líderes (crear, cambiar, sacar y volver a meter a la anterior, quitar líder);
  - el líder debe ser miembro;
  - la configuración del proyecto muestra el líder de cada team.
- `phpstan` 0, `pint` OK, `vue-tsc` OK, `vp lint` OK, `vp fmt` aplicado, `npm run build` OK.
- **Base de datos local NO migrada** (MySQL apagado).

## 5. Pendientes, riesgos y desde dónde seguir

- Correr `php artisan migrate` con MySQL encendido (solo agrega una columna; todos los teams quedan sin líder
  hasta que se elija).
- El límite de "un líder" lo garantiza `Team::setLeader()` (no hay índice único en la base: con soft delete
  en el pivote no se puede expresar simple en MySQL). Todo cambio de líder debe pasar por ese método.
- Si un usuario se quita de un team desde la pantalla Usuarios, su fila queda borrada: si era líder, el team
  queda sin líder (no se muestra porque `leaders()` ignora filas borradas).
- Bloque **U** (copiar proyecto) no copia líderes: vienen con los teams.
- Siguiente bloque según 3.1: **V** (avatares / logos con recorte).

## 6. Sección técnica

- `user_in_team.is_leader` boolean default false, índice (`id_team`, `is_leader`).
- `Team::leaders()` = `users()->wherePivot('is_leader', true)` (hereda `wherePivotNull('deleted_at')`).
- `Team::setLeader(?int)`: lee líderes activos previos; `update is_leader=false` en **todas** las filas del
  team (incluidas borradas, para que una fila restaurada por `attachWithoutDuplicating` no traiga
  `is_leader=true`); `update is_leader=true` solo en la fila activa del elegido; `logRelationChange('leader', added, removed)`.
- `TeamResource.id_leader` usa `whenLoaded('leaders')` (evita leer `$user->pivot` dinámico; phpstan).
- `SelectOptions::teams()` eager-load `leaders:id,full_name` → `leader: string|null` en cada opción.
- `ProjectResource.teams[].leader`: null si `leaders` no está cargado (lista de proyectos no lo carga).
