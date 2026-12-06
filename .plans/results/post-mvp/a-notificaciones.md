# Bloque A — Notificaciones (campanita + correo)

## 0. Plan utilizado

`.plans/context/post-mvp/plan.md`, bloque **A**, recortado por el auditor:

- **Mecanismo:** `Notification` de Laravel con `ShouldQueue` + `afterCommit()`. Canal `database` para la
  campanita y canal `mail` para el correo.
- **Reglas por proyecto:** una sola tabla `project_notification_rules` (con soft delete). Los eventos son
  un enum; sin reglas se usan los valores de `config/arena.php`.
- **Preferencias:** por persona, en `users.preferences.notifications`.
- **Q9:** hay avisos generales (del sistema) y avisos por proyecto. Nunca se avisa a quien hizo la acción
  ni a quien no puede ver la tarea.
- **Fuera de esta vuelta:** el motor multicanal (A.1, con WhatsApp/SMS e historial de envíos) y el resumen
  agrupado.

## 1. Qué se pidió, qué se hizo y por qué

- **Campanita** arriba a la derecha (en los dos diseños de menú). Tiene una **bolita roja** con cuántos
  avisos faltan por leer.
  - Al abrirla salen los últimos 10.
  - Clic en uno: queda leído y te lleva a la tarea, con su detalle abierto.
  - Tiene "Marcar todas como leídas" y "Ver todas".
- **Módulo "Notificaciones"** en el menú: la lista completa, por páginas.
  - Filtros: solo no leídas, tipo de aviso y proyecto.
  - Cada aviso tiene un botón para marcarlo leído o no leído.
  - Cada persona solo ve sus propios avisos. Si alguien intenta abrir uno ajeno, le sale 404.
- **Tipos de aviso por proyecto:**
  - tareas: tarea creada, tarea asignada (te dejaron como responsable), cambio de estado, tarea cerrada;
  - conversación y archivos: comentario nuevo, te mencionaron, archivo adjunto;
  - fechas: entrega próxima, entrega vencida;
  - formularios: tarea creada por formulario;
  - sprints: sprint cerrado, sprint abierto.
- **Aviso general (del sistema):** "Te agregaron al team X", con enlace a Proyectos.
- **Cada proyecto decide a quién se avisa.** En su Configuración hay una pestaña nueva, **"Avisos"**, con
  una tabla.
  - Filas: las acciones.
  - Columnas: Responsable, Creador, Personas vinculadas, Mencionados y Teams del proyecto.
  - Los sprints solo tienen la columna "Teams del proyecto", porque no son de una tarea.
  - Mientras el proyecto no guarde la tabla, usa los valores por defecto. Si guarda con todo desmarcado,
    no avisa nada; no vuelve a los valores por defecto.
- **Cada persona decide cómo le llega cada aviso.** En Configuración → **Notificaciones** hay casillas
  **App** y **Correo** por tipo de aviso. Si no marca ninguna, ese aviso queda en silencio.
  - Por defecto todo llega a la app.
  - Por correo llegan por defecto: tarea asignada, mención, entrega próxima, entrega vencida y "te
    agregaron a un team".
- **Reglas que siempre se cumplen:**
  - Nunca se avisa a quien hizo la acción.
  - Nunca se avisa a quien no puede ver la tarea.
  - Nunca se avisa a usuarios de empresas desactivadas.
  - Si te mencionan en un comentario, recibes solo "te mencionaron", no también "comentario nuevo".
  - Al crear una tarea, el responsable recibe "tarea asignada" y no también "tarea creada".
- **Entregas:** un proceso diario, a las 8:00, avisa de las tareas abiertas que vencen mañana y de las
  que vencieron ayer. Cada tarea recibe cada aviso una sola vez.
- **Si falla un aviso, no falla lo que hiciste.** Por ejemplo, si el correo no está configurado, la tarea
  se guarda igual y el error queda registrado.

## 2. Archivos

| Archivo | Cambio |
|---|---|
| `app/Enums/NotificationEvent.php`, `NotificationRecipient.php` | **Nuevos.** Tipos de aviso y destinatarios. |
| `lang/es/notifications.php` | **Nuevo.** Nombres y textos de los avisos. |
| `config/arena.php` | `notifications`: `default_rules`, `default_channels`, `due_soon_days`, `recent`. |
| `database/migrations/2026_12_02_180000_create_notifications_table.php` | **Nueva.** Tabla estándar de Laravel. |
| `database/migrations/2026_12_02_180001_create_project_notification_rules_table.php` | **Nueva.** |
| `app/Models/ProjectNotificationRule.php` | **Nuevo.** Alias de morph `project_notification_rule`. |
| `app/Models/Project.php` | `notificationRules()`, `hasCustomNotificationRules()`, `notificationRecipients()`. |
| `app/Models/User.php` | `notificationChannels($event)`. |
| `app/Models/Task.php` | `booted()`: al cambiar de estado avisa "cambio de estado" o "tarea cerrada". |
| `app/Notifications/ArenaNotification.php` | **Nuevo.** Una clase para todos los avisos (cola, afterCommit, database + mail). |
| `app/Actions/Notifications/NotifyProjectEvent.php` | **Nuevo.** Punto único: a quién avisar, filtros y envío. |
| `app/Actions/Tasks/CreateTask.php`, `SaveTaskRelations.php`, `app/Actions/Forms/SubmitForm.php` | Avisos de tarea creada, asignada y creada por formulario. |
| `app/Actions/Sprints/CloseSprint.php` | Avisos de sprint cerrado y abierto (después de la transacción). |
| `app/Http/Controllers/CommentController.php`, `FileController.php`, `TeamController.php` | Avisos de comentario, mención, archivo y "te agregaron al team". |
| `app/Console/Commands/NotifyDueTasks.php` + `routes/console.php` | **Nuevo** `arena:notify-due-tasks`, diario a las 8:00. |
| `app/Http/Controllers/NotificationController.php` + `NotificationResource`, `NotificationFilterRequest` | **Nuevos.** Módulo, campanita (JSON), abrir, leído/no leído, todas leídas. |
| `app/Http/Controllers/ProjectNotificationRuleController.php` + `ProjectNotificationRulesRequest` | **Nuevos.** Guardar la tabla de avisos del proyecto. |
| `app/Http/Controllers/Settings/NotificationPreferenceController.php` + `NotificationPreferenceRequest` | **Nuevos.** Preferencias por persona. |
| `app/Http/Controllers/ProjectController.php` | Props de la tabla de avisos en `show`. |
| `app/Http/Middleware/HandleInertiaRequests.php` | Prop compartida `unreadNotifications`. |
| `routes/web.php`, `routes/settings.php` | Rutas `notifications.*`, `projects.notification-rules.update`, `notification-preferences.*`. |
| `resources/js/components/notifications/NotificationBell.vue` | **Nuevo.** Campanita. |
| `resources/js/components/AppSidebarHeader.vue`, `AppHeader.vue` | Campanita en el encabezado. |
| `resources/js/pages/notifications/Index.vue` | **Nueva.** Módulo Notificaciones. |
| `resources/js/pages/settings/Notifications.vue` + `layouts/settings/Layout.vue` | **Nueva.** Preferencias y su enlace. |
| `resources/js/components/projects/NotificationRulesPanel.vue` + `pages/projects/Show.vue` | **Nuevo.** Pestaña "Avisos". |
| `resources/js/composables/useMainNavigation.ts`, `types/*` | Menú y tipos. |
| `tests/Feature/NotificationTest.php` | **Nuevo**, 8 pruebas. |

## 3. Rutas y reglas

- `GET /notifications` → módulo.
- `GET /notifications/recent` → JSON de la campanita.
- `GET /notifications/{uuid}/open` → marca leído y redirige. Solo redirige a URLs de la misma app; si no,
  manda a la lista.
- `PATCH /notifications/{uuid}/read` (`read` true/false) y `POST /notifications/read-all`.
- Todas las rutas buscan el aviso **dentro de los de la persona**.
- `PUT /projects/{project}/notification-rules` requiere `ProjectPolicy::update`.
  - Formato: `rules[evento][] = destinatario`.
  - Solo acepta eventos de proyecto y destinatarios válidos.
  - Desmarcar una regla la borra con soft delete; volver a marcarla la restaura.
- `GET` y `PATCH /settings/notifications` → preferencias de la persona.

## 4. Verificaciones

- `php artisan test --compact`: **162 pruebas OK**, 975 aserciones. Las 8 nuevas cubren:
  - el responsable nuevo recibe "asignada" (y no "creada"), y quien actuó no recibe nada;
  - una mención da solo "te mencionaron", y los vinculados reciben "comentario nuevo";
  - al cerrar una tarea, las reglas del proyecto deciden a quién se avisa;
  - un proyecto con todo desmarcado no envía nada;
  - las preferencias por defecto son app + correo, se puede quitar el correo, y sin casillas queda en
    silencio;
  - la campanita da JSON y conteo, un aviso ajeno da 404, abrir lleva a la tarea y lo marca leído, y el
    filtro "no leídas" funciona;
  - el comando diario manda "próxima" y "vencida" solo a las tareas del día que toca;
  - "te agregaron al team".
- `pint`, `phpstan` (0 errores), `vp fmt`, `vue-tsc`, `vp lint`, `npm run build`: OK.
- No probado en navegador real.

## 5. Pendientes, riesgos y desde dónde seguir

- Correr **`php artisan migrate`**: son 2 tablas nuevas y no se toca nada existente.
- **Los avisos salen por cola.** En el `.env` de ejemplo `QUEUE_CONNECTION=database`, así que en local y
  en producción tiene que correr **`php artisan queue:work`**; sin él, los avisos se quedan esperando.
  Para probar rápido en local se puede usar `QUEUE_CONNECTION=sync`.
- **Correo:** hay que configurar `MAIL_*` en `.env`; por defecto `MAIL_MAILER=log` (los correos van al
  log). Nunca se ponen credenciales en el código.
- **Scheduler:** el aviso diario necesita el cron `schedule:run`, el mismo que ya usan los sprints.
- La tabla `notifications` es la estándar de Laravel y no tiene soft delete, como aceptó el plan. Hoy no
  hay botón para borrar avisos.
- Si un proyecto desmarca todo sin haber tenido reglas antes, se guarda una regla borrada como marca de
  "ya configurado". Así no vuelve a los valores por defecto.
- **Fase posterior:** A.1 (WhatsApp/SMS con Twilio, plantillas e historial de envíos) y el resumen
  agrupado de muchos avisos.

## 6. Sección técnica

- `NotifyProjectEvent` tiene tres entradas:
  - `forTask($event, $task, $replace, $mentionedIds, $excludeIds)`;
  - `forProject($event, $project, $replace)`, solo para "teams del proyecto";
  - `toUsers($event, $ids, $replace, $url)`, para avisos generales.
- Todo corre dentro de `safely()`: un error se reporta con `report()` y no se propaga.
- Filtros que aplica:
  - quien actuó (`Auth::id()`);
  - usuarios borrados;
  - empresa inactiva;
  - visibilidad, con `Task::visibleTo($user)` o `Project::isVisibleTo($user)`.
- `ArenaNotification`:
  - `databaseType()` = valor del evento, que se guarda en `notifications.type` y sirve para filtrar;
  - `via()` según `User::notificationChannels()`;
  - `afterCommit()` en el constructor: si la transacción se revierte, no sale nada.
- El cambio de estado se detecta en `Task::booted()`, en el evento `updated` cuando `id_status` cambió.
  Así cubre el detalle, la edición en línea y el kanban (`MoveTask`).
- El filtro por proyecto del módulo usa `where('data->project_id', …)`.
