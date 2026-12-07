# Submenú de proyectos en el menú lateral

## 0. Prompt inicial

> "quiero que en el menu los proyectos aparezcan en un submenu a los que yo tengo acceso"

Cambio pequeño, sin plan previo.

## 1. Qué se pidió, qué se hizo y por qué

En el menú lateral, "Proyectos" ahora tiene una flecha que abre un submenú con los proyectos a los que la persona
tiene acceso. Al final está "Ver todos", que lleva al listado completo con buscador.

- Al tocar el nombre "Proyectos" se abre el listado, como antes. La flecha abre o cierra el submenú.
- El submenú se abre solo cuando la persona está en alguna página de proyectos, y marca el proyecto actual.
- Con el menú colapsado (solo íconos), el submenú se oculta.

## 2. Archivos

| Archivo | Estado | Propósito |
|---|---|---|
| `app/Http/Middleware/HandleInertiaRequests.php` | editado | Prop compartida `navProjects` (id y nombre de los proyectos visibles, por nombre, con tope). |
| `config/arena.php` | editado | `nav_projects_limit` (20 por defecto, variable `ARENA_NAV_PROJECTS_LIMIT`). |
| `resources/js/types/navigation.ts`, `global.d.ts` | editado | `NavItem.children`, `NavSubItem` y `navProjects`. |
| `resources/js/composables/useMainNavigation.ts` | editado | "Proyectos" recibe los proyectos + "Ver todos" como hijos. |
| `resources/js/components/NavMain.vue` | editado | Render del submenú desplegable (Collapsible + SidebarMenuSub). |
| `tests/Feature/DashboardTest.php` | editado | Una persona con rol `usuario` solo ve en el submenú los proyectos de su team. |

## 3. Comportamiento relevante

- Usa la misma regla que el listado de proyectos (`Project::visibleTo`): proyectos de los teams de la persona,
  o todos los de la empresa si tiene `projects.view-all`. La plataforma ve todos.
- Sin el permiso `projects.view`, no se muestra ni "Proyectos" ni el submenú.
- Si hay más proyectos que el tope (20), los demás están en "Ver todos".

## 4. Pruebas y verificaciones

- `php artisan test` en Dashboard y ProjectManagement: **17 pasan, 122 aserciones**.
- `npm run types:check`: OK. `vp check` en los 4 archivos: OK. `pint`: OK.
- No se revisó en el navegador.

## 5. Pendientes, limitaciones y riesgos

- La lista se consulta en cada carga de página (una consulta liviana con `limit`). Si un día pesa, se puede cachear
  por usuario.
- El menú superior (`AppHeader`, layout poco usado) no muestra el submenú; solo el link "Proyectos".

## 6. Detalle técnico (para agentes)

- `navProjects` es una closure lazy en `share()`. Devuelve `[]` si no hay usuario o falta `projects.view`.
- `useMainNavigation` arma los items dentro del `computed` (`buildItems()`), así los hijos se recalculan con las
  props de cada página.
- `NavMain`: `Collapsible as-child` sobre `SidebarMenuItem`, `default-open = isCurrentOrParentUrl(item.href)`,
  `SidebarMenuAction` con `ChevronRight` que rota con `data-[state=open]`.

## Cambio posterior: los 5 "más trabajados"

- **Prompt:** "en el listado de proyectos en el menu que se vean los 5 mas trabajados y que si quieren ver mas que el
  usuario le de ver todos."
- **Qué cambió:** el submenú ahora muestra los **5 proyectos más trabajados** que la persona puede ver (antes eran 20 por
  nombre). "Más trabajado" = el proyecto con la tarea creada o actualizada más recientemente. Los proyectos sin tareas van
  al final, ordenados por su propia fecha de actualización. El resto está en "Ver todos".
- **Archivos:**
  - `app/Http/Middleware/HandleInertiaRequests.php`: `withMax('tasks','updated_at')` + orden (nulos al final).
  - `config/arena.php`: `nav_projects_limit` pasa a 5 (variable `ARENA_NAV_PROJECTS_LIMIT`).
  - `tests/Feature/DashboardTest.php`: test con 6 proyectos + 1 sin tareas → `P6..P2`.
- **Pruebas:** DashboardTest 6/6 OK. Consulta probada en MySQL local sin errores.
- **Nota técnica:** `orderByRaw('tasks_max_updated_at IS NULL')` funciona igual en MySQL y en SQLite. Las tareas borradas
  (soft delete) no cuentan, porque `withMax` respeta el scope de la relación.
