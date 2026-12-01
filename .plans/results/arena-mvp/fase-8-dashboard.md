# Fase 8 — Dashboard (pantalla de inicio)

## 0. Plan utilizado

`.plans/context/arena-mvp/plan.md`, sección "Fase 8": mis tareas, vencidas, por vencer y sprint actual,
solo con los scopes `visibleTo` y sin gráficos complejos.

## 1. Qué se pidió, qué se hizo y por qué

La pantalla de **Inicio** dejó de ser el relleno del starter kit y ahora muestra:
- **Saludo** con tu nombre.
- **Tres contadores:** mis tareas abiertas (donde soy responsable), vencidas (entrega antes de hoy) y
  que vencen en los próximos 7 días (configurable).
- **Mis tareas:** lista ordenada por fecha de entrega (las sin fecha al final), con proyecto, estado,
  prioridad y etiqueta "Vencida" o fecha resaltada si vence pronto. Clic → abre la tarea en su proyecto.
- **Sprints actuales:** el sprint en curso de cada proyecto que ves, con fechas, días restantes y una
  barra de avance (cerradas vs abiertas). Clic → tareas de ese sprint.

Todo usa la misma regla de "quién ve qué" del resto de la app, así nadie ve tareas ni sprints ajenos.

## 2. Archivos

**Creados**
- `app/Actions/Dashboard/BuildDashboard.php`: arma contadores, tareas y sprints.
- `app/Http/Controllers/DashboardController.php` (invocable).

**Editados**
- `routes/web.php`: `dashboard` ahora usa `DashboardController`.
- `config/arena.php`: `dashboard.due_soon_days` (7) y `dashboard.tasks_limit` (20) — `.env`
  `ARENA_DASHBOARD_DUE_SOON_DAYS`, `ARENA_DASHBOARD_TASKS_LIMIT`.
- `resources/js/pages/Dashboard.vue`: nueva pantalla.
- `tests/Feature/DashboardTest.php`: nuevo caso completo (se conservan los 2 del starter kit).

## 3. Comportamiento

- "Mis tareas" = `Task::visibleTo($user)->filter(['responsible' => yo, 'closed' => 'open'])` (reutiliza el
  scope de filtros de la Fase 3).
- Vencida: `end_date < hoy`. Por vencer: `hoy ≤ end_date ≤ hoy + N días`.
- Sprint actual: el de mayor `sprint_number` en cada área sprint de `Project::visibleTo($user)`, con
  `withCount` de tareas abiertas/cerradas.

## 4. Verificaciones

- `php artisan test`: 108 pasan, 2 saltados. Nuevo: contadores (2 abiertas, 1 vencida, 1 por vencer),
  orden (la vencida primero), tarea cerrada y tarea ajena excluidas, un solo sprint (el de otra empresa
  no aparece), conteos del sprint y días restantes.
- `phpstan` 0, `pint` OK, `vue-tsc` OK, `vp lint` OK, `npm run build` OK.

## 5. Pendientes, riesgos y desde dónde seguir

- Sin gráficos ni métricas históricas (fuera del MVP).
- **Continuar desde:** Fase 9 (logs y Sentry, con sourcemaps en CI — P16 sí, sin tracing — P17 no).

## 6. Sección técnica

- `BuildDashboard::handle(User)` devuelve `stats`, `tasks`, `sprints`, `due_soon_days`; `$mine` es un
  closure que crea un builder nuevo por consulta (evita reutilizar builders mutados).
- Orden: `orderByRaw('end_date is null')` → `orderBy('end_date')` → `latest('id')`.
- `days_left` = `ceil(diffInDays(now, end_date, false))` acotado a ≥ 0.
- Sprints: una consulta por área sprint visible (normalmente pocas); si crecen, pasar a subconsulta de máximo por área.
