# Modal de bienvenida y recorrido guiado

## 0. Prompt inicial

> "quiero que despues de que termine el registro siempre haya un modal de bienvenida que solo se abra una vez por usuario"

> "y quiero que haya un tutorial paso por paso del sistema, tutorial de recorrido"

Cambio pequeño, sin plan previo.

## 1. Qué se pidió, qué se hizo y por qué

- **Modal de bienvenida:**
  - sale una sola vez por persona, al terminar el registro: el asistente de empresa o la aceptación de una invitación;
  - si se le pide cambiar la contraseña, espera a que la cambie;
  - tiene dos botones: "Hacer el recorrido" y "Ahora no";
  - al cerrarlo por cualquier vía queda marcado como visto y no vuelve a salir.
- **Recorrido guiado** (tutorial paso a paso):
  - oscurece la pantalla y resalta cada módulo del menú lateral con una tarjeta explicativa;
  - la tarjeta tiene "Anterior", "Siguiente" y "Saltar";
  - Esc cierra el recorrido y las flechas cambian de paso;
  - abre el menú lateral mientras dura;
  - salta los módulos que la persona no ve por permisos;
  - se puede repetir desde el menú de la persona: "Ver recorrido".
- Las cuentas que ya existían quedan marcadas como vistas en la migración: solo ven el modal las cuentas nuevas.

## 2. Archivos

| Archivo | Estado | Propósito |
|---|---|---|
| `database/migrations/2026_12_08_170000_add_welcomed_at_to_users_table.php` | nuevo | Columna `users.welcomed_at`; marca a los existentes. |
| `app/Models/User.php` | editado | Cast y `@property` de `welcomed_at`. |
| `app/Http/Middleware/HandleInertiaRequests.php` | editado | Prop compartida `showWelcome`. |
| `app/Http/Controllers/WelcomeController.php` | nuevo | `store()`: marca el modal como visto. |
| `routes/web.php` | editado | `POST /welcome` (`welcome.store`). |
| `resources/js/components/WelcomeDialog.vue` | nuevo | El modal. |
| `resources/js/components/AppTour.vue` | nuevo | El recorrido: resalte, tarjeta y teclado. |
| `resources/js/composables/useTour.ts` | nuevo | Pasos y estado compartido (`start` y `stop`). |
| `resources/js/layouts/app/AppSidebarLayout.vue` | editado | Monta `WelcomeDialog` y `AppTour`. |
| `resources/js/layouts/app/AppHeaderLayout.vue` | editado | Lo mismo. |
| `resources/js/components/NavMain.vue` | editado | Marcas `data-tour` en los módulos. |
| `resources/js/components/NavNotifications.vue` | editado | Marca `data-tour`. |
| `resources/js/components/NavUser.vue` | editado | Marca `data-tour`. |
| `resources/js/components/AppSidebar.vue` | editado | Clic en el recorrido no cierra el menú superpuesto. |
| `resources/js/components/UserMenuContent.vue` | editado | Opción "Ver recorrido". |
| `resources/js/types/global.d.ts` | editado | Tipo `showWelcome`. |
| `tests/Feature/WelcomeTest.php` | nuevo | Sale una vez tras el registro; espera el cambio de contraseña. |

## 4. Verificaciones

- Suite completa: 221 tests pasan.
- `types:check`, `vp check`, `pint` y `vite build`: OK.
- No se revisó en el navegador.

## 6. Detalle técnico

- `showWelcome` es true cuando `welcomed_at` es null, no hay `must_change_password` y `needsOnboarding()` da false.
- Al cerrar, `router.post` va con `only: ['showWelcome']`.
- El resalte usa un recuadro `fixed` con `box-shadow` de 9999px. Su posición se recalcula en cada frame con
  `requestAnimationFrame`, porque el menú se anima al abrirse.
- `useSidebar()` va en `try/catch`, porque `AppHeaderLayout` no tiene contexto de menú lateral.
- **Incidente durante el cambio:** un `preg_replace` falló y dejó `routes/web.php` vacío. Se reconstruyó con la última
  copia completa del historial de la sesión más los cambios posteriores, en orden. Se verificó con Wayfinder (no
  desapareció ninguna ruta generada), `types:check` y la suite completa.
