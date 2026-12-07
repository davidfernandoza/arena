# Rol debajo del nombre en el menú de usuario

## 0. Prompt inicial

> "abajo donde dice David no veo que se ponga el role, ya que yo fui el que creo la cuenta, pon ahi debajo del nombre
> mi role, si soy administrador de una empresa puedo ver todo lo de mi empresa."

Cambio pequeño, sin plan previo.

## 1. Qué se pidió, qué se hizo y por qué

- En el menú lateral, abajo, junto a tu foto, ahora aparece tu **rol** debajo de tu nombre, en el color de marca.
  También aparece en el menú desplegable de usuario, con el correo debajo.
- Los roles llegan a todas las páginas en `auth.user.roles`. El inicio ahora usa ese mismo dato, en vez de enviarlo aparte.
- **Administrador de empresa:** se comprobó que el rol `administrador` tiene todos los permisos menos
  `companies.view-all` (ver otras empresas). Así que ve todo lo de su empresa: todos los proyectos (`projects.view-all`),
  todas las tareas (`tasks.view-all`), todos los documentos (`documents.view-all`), actividad, usuarios, teams y roles.
  Quien registra una empresa queda con este rol (`CreateNewUser`).

## 2. Archivos

| Archivo | Estado | Propósito |
|---|---|---|
| `app/Http/Middleware/HandleInertiaRequests.php` | editado | `auth.user.roles` (nombres de los roles). |
| `app/Http/Controllers/DashboardController.php` | editado | Ya no envía `roles` aparte. |
| `resources/js/components/UserInfo.vue` | editado | Rol(es) debajo del nombre. |
| `resources/js/pages/Dashboard.vue` | editado | Lee los roles de `auth.user.roles`. |
| `resources/js/types/auth.ts` | editado | `User.roles?: string[]`. |
| `tests/Feature/DashboardTest.php` | editado | Comprueba `auth.user.roles`. |

## 3. Comportamiento relevante

Si la persona tiene varios roles, se muestran separados por coma. La primera letra va en mayúscula.

## 4. Pruebas y verificaciones

- `php artisan test` en Dashboard y CompanyRole: **13 pasan, 127 aserciones**.
- `npm run types:check`: OK. `vp check`: OK. `pint`: OK.
- En tinker, a `administrador` solo le falta `companies.view-all`. `email@gmail.com` (cuenta registrada) es `administrador`
  y `david.torres@pantherahub.com` es `super-administrador`.

## 5. Pendientes, limitaciones y riesgos

Ninguno. No se revisó en el navegador.

## 6. Detalle técnico (para agentes)

`roles` se agrega después de `toArray()` en `share()`, así que pisa la relación `roles` que carga `getRoleNames()`
(no se envían modelos ni pivots).

## Corrección posterior: "[object Object]" en el menú de usuario

- Se reportó "[object Object]" debajo del rol en el menú de usuario.
- **Hallazgo:** al inspeccionar las props reales, `auth.user.roles` llega bien (`["administrador"]`). Pero `auth.user` también
  incluía las relaciones que Spatie deja cargadas en el modelo (por ejemplo, `permissions` como lista de modelos con pivots).
  No se encontró en el código otro lugar que pinte un objeto entero.
- **Cambio:** `HandleInertiaRequests` ahora arma el usuario con `$user->withoutRelations()->toArray()`. Así solo se envían
  las columnas del usuario más `avatar`, `roles` (texto) y `company` (id, nombre y logo). Ya no viajan modelos de roles
  ni de permisos al navegador.
- **Pruebas:** `php artisan test` en Dashboard, ProfileImage, UserDocument y Settings/*: 26 pasan, 170 aserciones.
- **Pendiente:** confirmar en el navegador con recarga completa (Ctrl+F5). No se pudo reproducir el "[object Object]" sin navegador.
