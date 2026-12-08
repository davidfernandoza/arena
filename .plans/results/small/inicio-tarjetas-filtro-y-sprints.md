# Inicio: próximas a vencer (1 día), sin fecha de cierre, tarjetas como filtro y proyecto del sprint

## 0. Prompt inicial

> "tareas en el dashboard de vencen en 7 dias, hay que colocarle proximas a vencer faltando 1 día, y otro boton que diga
> tareas sin asignacion de fecha de cierre."

> "el conteo de tareas abiertas son tareas que estan en proceso sin cerrar"

> "en el listado de sprints actuales debe de aparecer de que proyecto es"

## 1. Qué se hizo

- **"Vencen en 7 días"** pasa a ser **"Próximas a vencer (falta 1 día)"**: vencen hoy o mañana. El número de días sale de
  `ARENA_DASHBOARD_DUE_SOON_DAYS`, que ahora vale 1 por defecto.
- **Tarjeta nueva "Sin fecha de cierre":** mis tareas abiertas sin fecha de entrega.
- **"Mis tareas abiertas (en proceso, sin cerrar)":** cuenta las tareas cuyo estado no es de cierre.
- **Las 4 tarjetas son botones:** filtran la lista "Mis tareas"; tocar otra vez la activa quita el filtro. El título de la
  lista indica qué filtro está aplicado.
- **Sprints actuales:** cada sprint muestra arriba "Proyecto: <avatar> <nombre>".

## 2. Archivos

| Archivo | Estado | Propósito |
|---|---|---|
| `app/Actions/Dashboard/BuildDashboard.php` | editado | Filtros `overdue`, `due_soon` y `no_date`; stat `no_date`; prop `filter`. |
| `app/Http/Controllers/DashboardController.php` | editado | Pasa `?filter=`. |
| `config/arena.php` | editado | `due_soon_days` por defecto 1. |
| `resources/js/pages/Dashboard.vue` | editado | Tarjetas como botones, tarjeta nueva y proyecto del sprint. |
| `tests/Feature/DashboardTest.php` | editado | Valores con 1 día, sin fecha, filtros y proyecto del sprint. |

## 4. Verificaciones

- Suite completa: 221 tests pasan.
- `types:check`, `vp check`, `pint` y `vite build`: OK.
- No se revisó en el navegador.

## 6. Detalle técnico

- El filtro recarga solo `tasks` y `filter` (`only`), con `preserveState` y `replace`.
- "Abiertas" sigue la regla de antes: `is_closed = false`. Así incluye "Por hacer" y "En progreso".
