# Fase 4 — Sprints automáticos (+ ajustes de la Fase 3: orden del tablero y tareas antiguas)

## 0. Plan utilizado

`.plans/context/arena-mvp/plan.md`, sección "Fase 4". Antes, dos pedidos del usuario sobre la Fase 3:
- "En el tablero … se deberá poder reordenar."
- "Entre más antiguas las tareas, después de las 500 van a pasar a un listado de tareas viejas."

## 1. Qué se pidió, qué se hizo y por qué

**Ajustes de la Fase 3**
- **Reordenar en el tablero:** arrastras una tarjeta sobre otra y queda justo antes; sobre el espacio
  libre de una columna, queda al final. Funciona en la misma columna y entre columnas. El orden se
  guarda para todos (columna nueva `tasks.position`). Las tareas nuevas van al final de su columna; si
  cambias el estado desde el formulario, también va al final de la nueva columna.
- **Tareas antiguas:** la lista y el tablero muestran las 500 tareas más nuevas (según el filtro). Las
  más antiguas pasan a "Tareas antiguas": un aviso dice cuántas hay y un botón abre un listado con
  páginas, donde también puedes abrirlas y editarlas.

**Fase 4: sprints**
- Al crear un área de sprints se crea solo el **Sprint 1**, desde hoy hasta hoy + los días del sprint.
- Cada hora el sistema revisa los sprints: si uno **venció**, lo cierra y crea el **siguiente**
  (Sprint 2, 3…) desde la fecha de cierre del anterior. Si no venció, no hace nada.
- Al cerrar, las **tareas abiertas** pasan al sprint nuevo; las cerradas se quedan en el viejo (como
  historial). Si el sprint copiaba sus tareas al Backlog, el nuevo **hereda** esa copia, así todo sigue
  registrado en el backlog.
- Botón **"Cerrar sprint"** en el sprint actual (marcado "Actual") para cerrarlo antes de tiempo; el
  sprint viejo queda cerrado hoy y el nuevo empieza hoy. Doble clic no crea dos sprints.
- El nombre del sprint se configura (`ARENA_SPRINT_NAME`, por defecto "Sprint :number").

## 2. Archivos

**Creados**
- Migración `2026_11_30_195645_add_position_to_tasks_table.php` (+ índice `id_project, id_status, position`).
- `app/Actions/Tasks/MoveTask.php` (mover/reordenar + `nextPosition()`).
- `app/Http/Requests/TaskMoveRequest.php` (reemplaza a `TaskStatusRequest`, eliminado).
- `app/Actions/Sprints/{StartSprint,CloseSprint}.php`.
- `app/Console/Commands/RolloverSprints.php` (`arena:rollover-sprints`).
- `tests/Feature/SprintTest.php`.

**Editados**
- `app/Models/Task.php` (`position`), `app/Models/Group.php` (`tasks()`).
- `app/Actions/Tasks/CreateTask.php` (posición al final).
- `app/Http/Controllers/TaskController.php`: `move()` (antes `updateStatus`), posición al cambiar estado,
  división recientes/antiguas (`oldTasks`, `oldCount`).
- `app/Http/Requests/TaskFilterRequest.php`: `view=old`.
- `app/Http/Controllers/AreaController.php`: crea Sprint 1 al crear área sprint; `closeSprint()`.
- `routes/web.php`: `PATCH .../tasks/{task}/move`; `POST .../areas/{area}/sprints/{group}/close`.
- `routes/console.php`: programación cada hora.
- `config/arena.php`: `sprint_name`.
- Vue: `components/tasks/TaskBoard.vue` (soltar antes de una tarjeta), `pages/tasks/Index.vue` (aviso
  y vista de antiguas), `components/projects/AreasPanel.vue` (Actual + Cerrar sprint),
  `components/common/ConfirmDelete.vue` (prop `destructive`), `types/models.ts`.
- `tests/Feature/TaskManagementTest.php`: tablero (mover al final, reordenar), tareas antiguas.

**Base de datos local:** migración aplicada; tareas existentes con `position = id` (conservan su orden).

## 3. Rutas y comportamiento

- `PATCH /projects/{project}/tasks/{task}/move` con `id_status` y `before_id` (opcional, tarea del mismo
  proyecto). Bloquea la columna (`lockForUpdate`) y renumera solo lo que cambió.
- `GET /projects/{project}/tasks?view=old`: paginado (`per_page`) de las tareas más viejas que el límite.
- `POST /projects/{project}/areas/{area}/sprints/{group}/close`: `groups.update` en el proyecto; área no
  sprint → 422; el sprint debe ser de esa área (scoped binding, si no 404).
- Comando: solo áreas cuyo último sprint tiene `end_date <= ahora` (o sin sprints). Errores por área se
  reportan (`report()`) y no detienen las demás.

## 4. Verificaciones

- `php artisan test`: 86 pasan, 2 saltados. Nuevos: 3 de tablero/antiguas + 4 de sprints (Sprint 1 al
  crear área; comando no crea N+1 con fecha futura; vencido crea N+1 con fechas correctas e idempotente;
  abiertas pasan, cerradas se quedan, backlog conserva y se heredan dependencias; cierre manual doble = 1 sprint).
- `php artisan arena:rollover-sprints` en local: OK. `php artisan schedule:list`: cada hora.
- `phpstan` 0, `pint` OK, `vue-tsc` OK, `vp lint` OK, `npm run build` OK.

## 5. Pendientes, riesgos y desde dónde seguir

- **Producción:** activar el scheduler (`* * * * * php artisan schedule:run`), si no los sprints no rotan solos.
- Si el cron estuvo apagado varios sprints, cada hora avanza uno (decisión del auditor).
- Cambiar `sprint_days` de un área afecta solo a los sprints siguientes.
- La vista de antiguas es una tabla (no tablero).
- **Continuar desde:** Fase 5 (comentarios).

## 6. Sección técnica

- `MoveTask`: ids de la columna destino (todas las tareas, no solo visibles) ordenadas por `position,id`
  con `lockForUpdate`; `array_splice` antes de `before_id` (o al final); updates solo de posiciones distintas.
- Tareas antiguas: `oldestRecentId = filtered()->latest('id')->skip(limit)->value('id')`; recientes `id > X`
  ordenadas por `position,id`; antiguas `id <= X` `latest('id')->paginate()`. `oldCount` es lazy.
- `CloseSprint::handle(Area, ?expectedSprintId)`: transacción + `lockForUpdate` del área; sin sprint →
  `StartSprint(1)`; `expected` ≠ último → null; inicio = `min(end_date, now)`; copia `outGroups`;
  `moveOpenTasks`: soft delete en `group_has_task` del sprint viejo + `AddTaskToGroups` al nuevo.
- Sin usuario logueado (comando) no aplica `CompanyScope`: procesa todas las empresas.
- `ConfirmDelete` se reutiliza para confirmaciones no destructivas (`:destructive="false"`).
