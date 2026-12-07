# Mostrar el rol en el inicio (dashboard)

## 0. Prompt inicial

> "necesito saber que role soy, ponlo debajo del nombre en el dashboard"

Cambio pequeño, sin plan previo.

## 1. Qué se pidió, qué se hizo y por qué

En la pantalla de Inicio, debajo del saludo "Hola, <nombre>" y su descripción, ahora aparece "Tu rol:" con el rol
de la persona en una etiqueta. Si tiene varios roles, dice "Tus roles:" y muestra una etiqueta por rol.

## 2. Archivos

| Archivo | Estado | Propósito |
|---|---|---|
| `app/Http/Controllers/DashboardController.php` | editado | Envía `roles` (nombres de los roles del usuario). |
| `resources/js/pages/Dashboard.vue` | editado | Muestra los roles como `Badge` debajo del saludo. |
| `resources/js/components/Heading.vue` | editado | Slot opcional debajo de la descripción (reutilizable). |
| `tests/Feature/DashboardTest.php` | editado | Comprueba que el inicio envía los roles. |

## 3. Comportamiento relevante

- Los roles vienen de Spatie (`getRoleNames()`). Se muestran con mayúscula inicial (`capitalize`).
- Sin roles, no se muestra nada.

## 4. Pruebas y verificaciones

- `php artisan test tests/Feature/DashboardTest.php`: **4 pasan, 41 aserciones**.
- `npm run types:check`: OK. `vp check` en los 2 archivos de frontend: OK. `pint`: OK.

## 5. Pendientes, limitaciones y riesgos

Ninguno.

## 6. Detalle técnico (para agentes)

- La prop `roles: string[]` se agrega al resultado de `BuildDashboard::handle()` en el controlador, sin tocar la acción.
- `Heading.vue` ahora tiene un `<slot />` dentro del `<header>`. Las páginas que no lo usan no cambian.
