# Actividad oculta al rol "usuario", Notificaciones al final y giro del logo

## 0. Prompt inicial

> "la actividad no puede verlo el usuario" / "cambia el seeder"
> "el campo de notificaciones debe de quedar abajo del menu"
> "el logo se debe de mover automaticamente al pasar el dedo por todo arriba del nombre y todo"

Cambios pequeños, sin plan previo.

## 1. Qué se pidió, qué se hizo y por qué

- **Actividad:**
  - El rol "usuario" del seeder ya no trae el permiso `activity.view`, así que no ve el módulo "Actividad" en el menú.
    Si abre la dirección directo, recibe "prohibido".
  - "Cliente" tampoco lo tiene, como antes.
  - Lo siguen viendo "administrador" y "product manager".
- **Notificaciones** pasó a ser el último elemento del menú.
- **Logo:** el giro empresa ↔ Arena ya no responde solo sobre el cuadrito del logo. Ahora responde sobre todo el
  encabezado: logo, "arena" y nombre de la empresa.
  - Usa eventos de puntero, que también cubren el dedo en pantallas táctiles.

## 2. Archivos

| Archivo | Estado | Propósito |
|---|---|---|
| `config/arena.php` | editado | Plantilla `usuario` sin `activity.view` (la lee `RolesAndPermissionsSeeder`). |
| `tests/Feature/ActivityTest.php` | editado | "usuario" y "cliente" no tienen `activity.view` y reciben 403. |
| `resources/js/composables/useMainNavigation.ts` | editado | "Notificaciones" al final de la lista. |
| `resources/js/components/AppLogo.vue` | editado | Contenedor flex con `pointerenter`/`pointerleave` que envuelve logo y textos. |

## 3. Comportamiento relevante

- El seeder solo **agrega** permisos a roles que ya existen; nunca quita.
  - En una base ya sembrada, el rol "usuario" conserva `activity.view` hasta que se vuelva a sembrar desde cero
    (`migrate:fresh --seed`) o se le quite desde la pantalla Roles.
- La pestaña de actividad dentro del detalle de una tarea no depende de `activity.view`: la siguen viendo todos.

## 4. Pruebas y verificaciones

- `php artisan test` completo: **211 pasan**.
- `types:check`, `vp check`, `pint` y `vite build`: OK.
- No se revisó en el navegador.

## 5. Pendientes, limitaciones y riesgos

- La base local no se modificó (ver sección 3).
- Falta decidir si también se oculta la pestaña de actividad de las tareas.

## 6. Detalle técnico (para agentes)

- `company_role_templates.usuario` ya no incluye `activity.view`.
- `seedCompanyRole()` hace `syncPermissions` solo si el rol es nuevo; si ya existe, hace `givePermissionTo` con los
  permisos nuevos.
- `AppLogo.vue`:
  - raíz `div.flex.min-w-0.flex-1.items-center.gap-2` con `@pointerenter="hovered = true"` y `@pointerleave="leave"`;
  - adentro, la tarjeta 3D y el bloque de textos.
- Usos del componente: `AppSidebar` (dentro de `SidebarMenuButton`) y `AppHeader`.

---

## Cambio posterior: Notificaciones fijo al fondo del menú

### 0. Prompt

> "el simbolo de notificaciones debe de estar fuera del conjunto de botones, debe estar abajo en el menu bien abajo"

### 1. Qué se hizo

- "Notificaciones" salió de la lista de módulos.
- Ahora es un botón aparte, al fondo del menú lateral, justo encima de la persona.
- Muestra cuántos avisos hay sin leer (hasta "99+").
- La campanita de la barra de arriba sigue igual.

### 2. Archivos

| Archivo | Estado | Propósito |
|---|---|---|
| `resources/js/components/NavNotifications.vue` | creado | Botón con `Bell`, estado activo y `SidebarMenuBadge` de no leídas. |
| `resources/js/components/AppSidebar.vue` | editado | `<NavNotifications />` en `SidebarFooter`, antes de `NavUser`. |
| `resources/js/composables/useMainNavigation.ts` | editado | Se quitó el item "Notificaciones" y los imports `Bell` y `NotificationController`. |

### 4. Verificaciones

- `types:check`, `vp check` y `vite build`: OK.
- Cambio solo de frontend; no se corrieron tests de PHP.
- No se revisó en el navegador.

### 5. Limitaciones

- En el layout con menú superior (`AppHeader`) ya no hay item "Notificaciones" en la lista. Ahí se entra por la
  campanita.

### 6. Detalle técnico

- `unread` sale de `page.props.unreadNotifications`, la misma prop que usa `NotificationBell`.
- Con el sidebar colapsado, el botón muestra el tooltip "Notificaciones".
