# Plan: Pendientes después del MVP

> Fuente de verdad: `AGENTS.md`, `.agents/rules/`, `.agents/skills/`.
> Recoge todo lo que quedó fuera de las fases del plan `arena-mvp` (ver la sección 5 de cada reporte en
> `.plans/results/arena-mvp/`). El antivirus tiene su propio plan: `.plans/context/antivirus/plan.md`.
> La auditoría de cambios ya es la Fase 10 de `arena-mvp`.
> Reportes: `.plans/results/post-mvp/<bloque>.md`.

## 1. Objetivo

Tener en un solo lugar las mejoras pendientes, ordenadas por valor para el usuario final, para decidir
qué entra en la siguiente iteración. Cada bloque es independiente y se puede implementar por separado.

## 2. Bloques (de mayor a menor valor recomendado)

### 0. Rediseño de tareas (pedido del usuario, revisión del MVP) — PRIORIDAD 1

Pedido textual: "la descripción debe admitir formato html, el título de la tarea debe verse cuando se
escribe en negrita, la lista debe mostrar todos los atributos y debe mostrar los estados como un acordeón
aunque sean vacíos, el crear de un sprint se puede hacer desde el mismo listado de área no necesariamente
desde la configuración, también el sprint debe ir del más nuevo al más antiguo, el sprint debe colocar la
fecha de apertura y de cierre en un formato más humano, que al crear la tarea se abra un modal no esa barra
lateral, que al ver la tarea no se vea como con campos o inputs sino como que todo está ya y se pueda
editar y que haya donde arrastrar los archivos, (…) si yo estoy encima de un grupo y le doy crear tarea que
por defecto venga seleccionado ese grupo, solo puede ser una sola responsable de la tarea para eso se crean
las personas vinculadas que estas sí deben estar en los mismos team que ya este proyecto debe tener
asociados, la descripción debe ser el segundo campo".

**0.1 Formulario y detalle de la tarea**
- **Crear tarea en un modal** (Dialog centrado), no en el panel lateral. Orden de campos: 1) título,
  2) descripción, luego el resto.
- **Título grande y en negrita mientras se escribe** (input sin borde, estilo encabezado, como ClickUp).
- **Descripción con formato (HTML)** usando una **librería de frontend** de editor enriquecido:
  **TipTap v3 para Vue 3** (`@tiptap/vue-3` + `@tiptap/starter-kit`, y aparte subrayado, enlace,
  checklist, imagen y `TableKit` de `@tiptap/extension-table`). Solo piezas gratuitas, **sin TipTap Pro**.
  Versión exacta fijada al instalar (la última estable de la v3).
  Se guarda **HTML** (decisión Q10: HTML o MD; se elige HTML porque TipTap lo produce nativo).
  **No hace falta migrar datos viejos** (Q10).
- **Seguridad del HTML (auditor):** se limpia en el servidor antes de guardar con `symfony/html-sanitizer`
  **fijado a 8.1.11 o superior** (CVE y bypass de `srcset` indicados por el auditor; confirmar con
  `composer audit` al instalar). **No usar `allowSafeElements()`**: lista blanca explícita de lo que
  TipTap emite: `p, br, strong, em, u, s, h1–h6, ul, ol, li, blockquote, pre, code, a[href],
  table, thead, tbody, tr, th, td, img[src][alt]` y los `data-type` / `data-checked` del checklist.
  **Sin** `style`, `srcset`, `javascript:` ni `data:`. Las imágenes **solo** pueden apuntar a un archivo
  de esa misma tarea servido por `files.show` (el sanitizer descarta cualquier otro `src`).
  Se muestra con `v-html` solo el HTML ya sanitizado. Mismo sanitizer para la descripción pública del
  formulario (bloque X).
- **Imágenes en el modal de crear:** la tarea todavía no existe, así que **no se permiten imágenes
  dentro de la descripción hasta que la tarea exista** (al crear se adjuntan con el flujo actual de
  archivos; en el detalle ya se pueden pegar/arrastrar dentro del texto).
- **Ver tarea como documento, no como formulario**: los datos se muestran como texto/etiquetas (estado,
  prioridad, responsable, fechas…) y se editan **en el lugar** al hacer clic (popover/select en línea,
  guardado automático por campo). Título y descripción editables en línea.
  **Sin endpoints nuevos por atributo (auditor):** cada edición reutiliza el `update` de la tarea
  enviando solo ese campo (un request por guardado). `TaskRequest` usa reglas **`sometimes`** en la
  edición y el update **solo escribe los campos que vienen**: guardar la prioridad nunca vacía el
  título ni otros campos (incluidos los vínculos: si no viene `id_responsible`/vinculados, no se tocan).
- **Zona para arrastrar archivos** visible en el detalle (toda la vista acepta soltar archivos).
- **Detalle en modal grande** con enlace compartible `?task=ID` (Q5: sí). Es un componente propio, **no**
  el `FormDialog` común del bloque Y. Distribución:
  - izquierda: título, descripción, atributos, archivos;
  - **derecha, al lado del modal: comentarios y actividad** (pestañas "Comentarios" / "Actividad").
- **La actividad debe aparecer en el modal** (hoy no se ve: revisar que la tarea muestre su historial
  aunque esté vacío, con mensaje "Sin actividad todavía").
- **Listas para seleccionar** (selectores múltiples, popovers): botón **"Cerrar" / "Listo"** visible
  para cerrarlas (además de clic afuera y Esc). Aplica a todo `MultiSelect` del sistema.

**0.2 Responsable y personas vinculadas**
- **Un solo responsable** por tarea (hoy se permiten varios). Selector simple. **Sin columna nueva
  (auditor):** se sigue usando `task_has_user.is_responsible`; `TaskRequest` pasa a exigir un solo id
  (`id_responsible`) y `Task::syncLinkedUsers` sigue siendo el único que escribe ese pivote.
- **Personas vinculadas** (las demás): solo usuarios que estén en los **teams asociados al proyecto**
  (validación en servidor + opciones filtradas). El responsable también cumple esa regla (Q6: sí).
- Migración de datos: tareas con varios responsables → queda como responsable el **vínculo activo más
  antiguo (menor id del pivote, sin `deleted_at`)** y los demás pasan a vinculados (`is_responsible =
  false`; nadie pierde acceso). Nunca "el primero" sin un orden definido.
- Ajustar `Task::syncLinkedUsers`, `TaskRequest`, filtros, dashboard y formularios (`SubmitForm`).

**0.3 Lista de tareas**
- **Mostrar todos los atributos** en columnas: título, estado, prioridad, responsable, vinculados, inicio,
  entrega, horas, grupos, teams, dependencias, creador. **La descripción no se muestra en la lista.**
- **Columnas configurables por usuario (Q7)**: todas visibles por defecto; el usuario puede quitarlas,
  ponerlas y **cambiar su orden** con flechas subir/bajar en el menú de columnas (sin arrastrar, para no
  sumar una librería de drag; ver bloque E). Se **guarda en base de datos** en una **columna JSON
  `users.preferences`** (auditor: una tabla con soft delete para una preferencia no aporta; al no ser
  tabla nueva, no aplica la regla de soft delete). Claves: `tasks.columns` y `tasks.collapsed_statuses`.
- **Estados como acordeón**: una sección plegable por estado, **aunque esté vacía**, en el orden del
  proyecto. **Por defecto: estados cerrados (`is_closed`) plegados y abiertos desplegados**; si el
  usuario cambia uno, se recuerda en `users.preferences` (`tasks.collapsed_statuses`).
- **Panel de áreas y grupos** (izquierda de la pantalla de tareas): cada **área se puede plegar/desplegar**,
  sus **grupos se ven indentados** dentro del área y hay un **"+" para crear un grupo nuevo** en el área
  (solo con permiso `groups.create`; en el área de sprints el "+" es "Nuevo sprint").
- **Crear tarea desde un grupo**: botón "+" al pasar sobre un grupo (y dentro de cada sección de estado)
  que abre el modal con **ese grupo** (y ese estado) ya seleccionados.

**0.4 Sprints (son grupos) en el listado de la pantalla de tareas**
- Aclaración del usuario: **los sprints son los grupos**, no las áreas. En el listado de grupos del área
  de sprints (panel izquierdo de la pantalla de tareas) habrá **"Nuevo sprint"** = cerrar el sprint
  actual y abrir el siguiente, sin ir a Configuración (Q8: sí; misma acción `CloseSprint`).
- Se puede cerrar **tenga o no tareas cerradas**.
- **Cambio de comportamiento (Q11 respondida):** al cerrar un sprint las tareas **ya no pasan solas** al
  siguiente. Cuando el sprint concluyó, aparece el botón **"Pasar al siguiente sprint"** que mueve las
  tareas sin cerrar al sprint actual (mismo mecanismo: `softDetach` + `AddTaskToGroups`).
  Ajustar `CloseSprint` (quitar `moveOpenTasks`) y crear la acción `MoveOpenTasksToNextSprint`; el botón
  es **la única** acción que mueve tareas.
- **El cron `arena:rollover-sprints` también cambia (auditor):** al vencer un sprint abre el siguiente y
  **no mueve tareas** (usa el mismo `CloseSprint`).
- El botón mueve **siempre hacia el sprint actual** (nunca a uno cerrado). Se permite en cualquier sprint
  cerrado con tareas sin cerrar, no solo en el recién cerrado (diferencia con el auditor: si no, la
  bombita de sprints más viejos no se podría quitar nunca salvo cerrando cada tarea a mano).
- **Bombita roja** en cada sprint ya cerrado: cuenta sus tareas cuyo estado **no** es `is_closed`;
  desaparece al pasarlas o cerrarlas.
- **Orden de sprints: `sprint_number` descendente** (el actual arriba, marcado "Actual").
- **Fechas en formato humano**: "1 – 15 dic 2026" / "28 nov – 12 dic 2026", y "quedan 5 días" en el actual.

### R. Registro y onboarding de empresas (pedido del usuario) — PRIORIDAD 1

Referencia (solo como ejemplo, no copiar): Aurora (`C:\Users\Accedo Digital DEV 1\www\aurora`) guarda
el paso de onboarding de cada usuario (`StepName` + `StepProgressService`) y un middleware
(`EnsureOnboardingIsComplete`) lo redirige al paso pendiente.

- **Registro público abierto** (Q14 respondida; se reactiva Fortify `registration`) con verificación de
  correo: quien se registra queda como **administrador de su empresa** (rol de compañía). El
  super-administrador puede desactivar empresas.
- **Más adelante (no en este plan):** pasarela de pagos con **Efipay** (planes/suscripción por empresa).
  Dejar el registro preparado para insertar un paso de pago sin reescribir el onboarding.
- **Formulario de registro:** solo nombre, correo y contraseña. La empresa nace con un **nombre
  temporal** y el paso 1 lo cambia (el nombre de la empresa no se pide dos veces).
- **A quién atrapa el asistente (auditor):** el middleware que manda al paso pendiente aplica **solo al
  administrador de una empresa con `onboarded_at` vacío**. Un **invitado** y el **super-administrador**
  nunca entran al asistente.
- **Verificación de correo:** quien se registra por la página pública verifica su correo con Fortify
  **antes del paso 1**. **Aceptar una invitación marca el correo como verificado** (el enlace ya demuestra
  que el correo es suyo).
- **Onboarding guiado en este orden** (cada paso se puede retomar; middleware redirige al paso pendiente):
  1. **Empresa**: solo cambia el **nombre temporal** de la empresa. (El logo lo agrega el bloque V a este
     mismo paso; en R no se instala `cropperjs`.)
  2. **Teams** de la empresa.
  3. **Usuarios**: el administrador escribe nombre y correo, elige **team(s)** y **rol (de compañía)**.
     A cada uno le llega **invitación por correo** (mail de Laravel en cola; **no espera al bloque A**)
     con un enlace con token y vencimiento que abre un **formulario para terminar su registro**
     (**solo la contraseña**; el avatar lo agrega el bloque V a este mismo formulario). La cuenta se
     **crea al aceptar** (no se reutiliza el
     "olvidé mi contraseña" de Fortify, que exige que el usuario ya exista). Reenviar/cancelar invitación.
  4. **Proyectos**: crear proyectos y asignarles teams (los líderes vienen de cada team, bloque T).
- El paso de pago de Efipay (bloque N), cuando llegue, será **un paso más en esta lista ordenada**; no se
  arma ahora ninguna interfaz de pagos.
- **Registro:** `CreateNewUser` crea la empresa (nombre temporal), asigna el rol de compañía
  "administrador" y deja el onboarding en el paso 1. **Verificación de correo de Fortify
  (`MustVerifyEmail`)** va antes del middleware de onboarding.
- **Invitaciones (auditor):** tabla `invitations` (email, id_company, id_role (rol de compañía), **hash**
  del token (el token en claro nunca se guarda), expires_at, accepted_at, invited_by) + pivote
  `invitation_has_team`. Ruta de aceptar con **throttle**. El enlace no sirve si está vencido, aceptado,
  cancelado o si **la empresa está desactivada**. Con soft delete (regla del sistema).
- Progreso de onboarding: columnas en la empresa (`onboarding_step`, `onboarded_at`), sin tabla nueva.
- **Empresa desactivada:** sus usuarios no pueden entrar (se valida al iniciar sesión y en cada request).
- Esto reemplaza la decisión P3 del MVP (contraseña inicial escrita por el admin) para el flujo de
  empresas nuevas; el admin igual puede crear usuarios desde la pantalla Usuarios (vía invitación).

### S. Roles con tipo: de compañía y administrativos (pedido del usuario)

- Columna `roles.type` enum(`company`, `platform`):
  - **De compañía**: los que se asignan dentro de una empresa ("administrador", "product manager",
    "cliente"); son los que se usan en el registro/onboarding y en la pantalla Usuarios del admin de
    empresa.
  - **Administrativos (plataforma)**: para administrar la plataforma (ej. "super-administrador"). Solo
    los asigna quien ya es de plataforma.
- Reemplaza la detección actual por permiso (`Role::scopePlatform()` por `companies.view-all`) por el
  tipo explícito; migración que marca "super-administrador" como `platform` y el resto como `company`.
- Pantalla Roles: filtro y campo "tipo". Validación: un rol de compañía no puede tener permisos de
  plataforma (`companies.view-all`).
- **Roles de compañía que crea el seeder (Q12):** además de "administrador":
  - **"product manager"**: gestiona proyectos y tareas de su empresa (proyectos, estados, áreas, grupos,
    tareas, comentarios, archivos, formularios y ver actividad), sin administrar usuarios, roles ni
    empresa.
  - **"cliente"**: acceso limitado para clientes externos de la empresa: ve proyectos/tareas donde está
    vinculado o en su team, comenta y sube archivos; no crea ni borra configuración.
  - Permisos iniciales en `config/arena.php` (editables luego desde Roles, el seeder no pisa cambios).
- **Roles globales (auditor, segunda revisión):** en S **no** se activan los teams de Spatie.
  - `RolePolicy` **no cambia**: solo un usuario de plataforma ve, crea, edita o borra roles. Un
    administrador de empresa **no** crea ni edita roles; solo **asigna** las plantillas "administrador",
    "product manager" y "cliente".
  - "administrador", "product manager" y "cliente" entran en `Role::isSystem()` junto a
    "super-administrador": **no se borran ni se renombran** (se ajusta también `RolePolicy::update` /
    `RoleRequest` para impedir cambiar el nombre de un rol del sistema; sus permisos sí se editan).
  - El seeder **no** crea un rol "miembro".
  - **K (teams de Spatie con `id_company`) es condición** para permitir roles propios por empresa.
    Mientras K no exista, nadie fuera de plataforma toca la pantalla Roles. Por eso el registro abierto
    (R) puede salir sin K.

### T. Teams con líder (pedido del usuario)

- "Quiero que cada team haya un líder y este se marque a la hora de asignarlo".
- **Q12 respondida:** el líder es **del team** (no por proyecto). Columna `is_leader` en `user_in_team`
  (uno por team, validado) que se marca al elegir los miembros del team.
- Un proyecto tiene **varios líderes**: los líderes de los teams asignados al proyecto (se muestran al
  asignar el team y en la configuración del proyecto). No hay líder propio del proyecto.

### U. Proyectos: copiar configuración de otro proyecto (pedido del usuario)

- Al crear un proyecto, desplegable **"Copiar configuración de…"** con los proyectos visibles de la
  empresa. Copia **solo la configuración**: estados (nombre, color, orden, cerrado), áreas (tipo, días de
  sprint), grupos (no sprints: el sistema crea el Sprint 1, como hoy), dependencias entre grupos
  (remapeando ids) y teams asignados. El **líder no se copia** (vive en `user_in_team`, bloque T: al
  asignar el team ya vienen sus líderes). **No** copia tareas, comentarios, archivos ni formularios.
- Acción `CopyProjectConfiguration` dentro de `CreateProject` (una transacción). Si no se elige proyecto,
  se usan los valores por defecto de `config/arena.php` (como hoy).
- **Pestaña "Formularios" dentro del proyecto** (como "Documentos"): formularios cuyo grupo destino es de
  ese proyecto, con crear/editar desde ahí.

### V. Avatares de usuario y logo de empresa (pedido del usuario)

- Foto de perfil del usuario y logo de la empresa. **No son obligatorios**, pero deben funcionar igual en
  ambos. **V agrega estos campos a formularios que ya existen** (auditor): paso 1 del onboarding (logo),
  aceptar invitación (avatar), Perfil (avatar) y Empresas (logo). R no los incluye.
- **Recortador de imagen en el frontend: `cropperjs`** envuelto en un componente Vue propio (auditor:
  `vue-advanced-cropper` lleva dos años sin publicaciones). Misma salida para avatar y logo: **cuadrado**,
  tamaño acotado (ej. 512×512), zoom; se muestra circular con CSS.
- El archivo recortado pasa por la **validación actual** (image, extensión y MIME, tamaño) y se guarda en
  el **disco privado** (sistema de archivos de la Fase 6); se sirve por la app con caché.
  Columnas `users.id_avatar_file` y `companies.id_logo_file` (FK a `files`, nullable).
- Se muestran en menú de usuario, listas, comentarios, responsables, selector de empresa.

### W. Módulo Documentos de la empresa (menú principal) (pedido del usuario)

- Nueva opción **"Documentos"** en el menú principal: todos los documentos de la empresa
  (de todos los proyectos que el usuario puede ver + documentos administrativos de la empresa).
  - **Super-administrador**: ve y filtra entre empresas.
  - **Rol de compañía**: solo su empresa.
- **Áreas de documentos de empresa** (no ligadas a un proyecto) para documentos administrativos, con sus
  carpetas (grupos). Cambio de esquema: `areas.id_project` pasa a nullable + `areas.id_company`
  (área de empresa cuando `id_project` es null).
  **Ojo (auditor):** `Group::projectId()` hoy hace `(int)` sobre `id_project` y devolvería 0. Hay que
  ajustar `Group::projectId()` (nullable) y enseñarle a **actividad** (`RecordsActivity`, `id_company`) y
  a **archivos** (`FileOwner`, permisos de `files.show`) a usar `areas.id_company` cuando no hay proyecto.
- **Acceso por área de documentos**: checkbox **"Visible para toda la empresa"** (desmarcado por
  defecto). Si está desmarcado, solo entran los **teams** y **personas** asignados (tablas nuevas
  `area_has_team` y `area_has_user`, con soft delete). Se reemplaza la idea "si no hay nadie asignado, lo
  ve toda la empresa" porque es fácil dejarla abierta por error.
- **Documentos de cada proyecto**: quedan ligados a los teams del proyecto (los ve quien ve el proyecto,
  como hoy).
- **Visores en línea** (sin descargar), en un modal grande; los archivos siguen saliendo por la ruta
  protegida (`files.show`), nunca URL pública:
  - **PDF e imágenes**: el navegador, como ya sale hoy por `files.show` (sin pdf.js).
  - **TXT, JSON y CSV**: texto plano (JSON formateado; CSV como tabla simple, sin SheetJS).
  - **Markdown**: `markdown-it` con **`html: false`** (no deja pasar HTML crudo), así no hace falta otra
    librería de sanitizado en el cliente.
  - **Word .docx**: `docx-preview` (0.4.x).
  - **Excel .xlsx**: **no** el paquete npm `xlsx` (quedó en 0.18.5, CVE-2024-22363). Se usa SheetJS
    **0.20.3 o superior desde el CDN oficial de SheetJS**, solo lectura y con **tope de tamaño** (config).

### X. Formularios: descripción con formato y modales (pedido del usuario)

- **Descripción del formulario** (constructor) guarda HTML o MD con la misma librería del frontend que la
  descripción de tareas (TipTap) y se muestra con formato en la página pública (sanitizado en servidor).
- **Pestaña "Formularios" dentro del proyecto** (ver bloque U).

### Y. Todos los formularios en modales centrados (pedido del usuario)

- Todos los formularios del sistema (crear/editar teams, usuarios, roles, empresas, proyectos, estados,
  áreas, grupos, tareas, campos de formularios…) pasan del **panel lateral** (`FormSheet`) a un **modal
  centrado** (Dialog). Se reemplaza `FormSheet` por un componente común `FormDialog` con **la misma
  interfaz** (reemplazo mecánico, cambiarlo en un solo lugar). El detalle de la tarea **no** usa este
  componente (es el modal grande con `?task=ID`, bloque 0.1).
- Excepción: la descripción con formato y la pestaña de formularios del proyecto (bloque X) se rigen por
  su propio diseño.

### A. Notificaciones configurables (P9 lo dejó fuera del MVP) — PRIORIDAD 2

> **Recortado por el auditor:** esta vuelta usa lo que Laravel ya trae. El motor multicanal con
> historial de envíos (A.1, diagrama del usuario) y WhatsApp/SMS quedan **para una fase posterior**,
> con su diseño conservado abajo.

Pedido del usuario: "que haya un sistema de notificaciones y que se pueda configurar a quién se notifica
dependiendo de qué tipo de acción".

- **Campanita** dentro de la app (tabla `notifications` de Laravel): contador de no leídas, marcar como
  leída / todas leídas, clic lleva a la tarea.
- **Módulo "Notificaciones"** (menú): lista completa paginada con filtros (no leídas, tipo, proyecto),
  cada una con enlace directo a su tarea (`?task=ID`), marcar leída/no leída.
- **Tipos de acción (eventos)**: tarea creada, tarea asignada (cambio de responsable), cambio de estado,
  tarea cerrada, comentario nuevo, mención, archivo adjunto, fecha de entrega próxima/vencida, tarea
  creada por formulario, sprint cerrado/abierto.
- **Configuración de destinatarios por tipo de acción** (matriz evento × destinatario):
  destinatarios posibles = responsable, creador, personas vinculadas, mencionados, miembros de los teams
  del proyecto, usuarios/teams específicos. **Q9 respondida:** hay dos tipos de notificaciones:
  - **Generales (del sistema):** invitación al sistema, invitación/asignación a un proyecto, cambios de
    cuenta, etc. Las define el sistema (no se configuran por proyecto).
  - **Por proyecto:** en cada proyecto se decide **a quién** se notifica y **por qué acción**.
  Nunca se notifica a quien hizo la acción ni a quien no puede ver la tarea.
- **Implementación (auditor):** clases `Notification` de Laravel con `ShouldQueue` y `afterCommit()`;
  canal `database` para la campanita (su historial es la tabla `notifications` de Laravel) y canal `mail`
  para el correo. Sin tablas de tipos, plantillas ni envíos en esta vuelta.
- **Reglas por proyecto:** una sola tabla `project_notification_rules` (id_project, evento, destinatario
  (responsable, creador, vinculados, mencionados, teams del proyecto) + created_at/updated_at/soft
  delete). Los eventos son un enum en código. Si un proyecto no tiene reglas, se usan valores por defecto
  de `config/arena.php`.
- **Preferencias del usuario**: por tipo de evento, recibir en la app y/o por correo (o silenciar).
  Se guardan en `users.preferences` (JSON, clave `notifications`; mismo campo del bloque 0.3).
- Correo con colas; el resumen agrupado ("muchos avisos en poco tiempo") queda para después.
- Base ya lista: menciones en `comment_has_user`, vínculos en `task_has_user`, auditoría (Fase 10) para
  detectar los cambios, `Task::visibleTo` para no notificar a quien no ve.

#### A.1 Motor de notificaciones multicanal — FASE POSTERIOR (pedido del usuario, diagrama `.plans/resource/img/notificaciones.png`)

> **Fuera de esta vuelta (auditor).** Se conserva el diseño para cuando entren WhatsApp/SMS. Al hacerlo:
> plantilla aprobada por Meta (Content SID), webhook público, firma `X-Twilio-Signature` validada con
> `RequestValidator`, excepción de CSRF **solo** en esa ruta, estados que llegan desordenados (no bajar
> de "leído" a "entregado"), y credenciales leídas desde `config/services.php` (nunca `env()` en el
> código; los valores viven en `.env`).

Se almacena **todo lo que el sistema envía** (cada envío, a quién, por qué canal, con qué datos y su
estado), con canales **app (campanita), email, WhatsApp y SMS**. Tablas propuestas a partir del diagrama
(prefijo `notification_` porque `options` y `attributes` ya existen para formularios):

| Tabla (propuesta) | Campos | Para qué |
|---|---|---|
| `notification_types` | name | Tipo de evento (tarea asignada, mención, invitación…), con `scope` general/proyecto |
| `notification_templates` | id_notification_type, name (único), version, sid (único, id externo ej. plantilla de WhatsApp), text, type enum(email, whatsapp, sms, app) | Plantilla por canal y versión |
| `notification_template_options` | id_template, data | Opciones de la plantilla (ej. botones) |
| `notification_attributes` | name | Variables disponibles ({{tarea}}, {{proyecto}}, {{usuario}}…) |
| `notification_template_has_attribute` | id_template, id_attribute | Qué variables usa cada plantilla |
| `notification_sender_statuses` | name | Estados del envío: pendiente, enviado, entregado, leído, fallido |
| `notification_senders` | id_user, id_template, id_status, from, to, meta_message_id | Cada envío realizado (historial) |
| `notification_sender_data` | id_sender, id_attribute, data | Valores usados en cada envío |

- Todas con created_at/updated_at/soft delete (regla del sistema).
- Envío por **colas** (job por envío, reintentos con backoff, `failed()` marca `fallido`).
- **Canales** (así se llaman en el sistema y en la interfaz): clases intercambiables con una interfaz
  común `Channel`: **app** (tabla `notifications`), **email** (mail de Laravel), **WhatsApp** y **SMS**.
  **Q13 respondida:** WhatsApp y SMS usan **Twilio con su SDK oficial para PHP** (`twilio/sdk`);
  valores en `.env` (`TWILIO_ACCOUNT_SID`, `TWILIO_AUTH_TOKEN`, `TWILIO_WHATSAPP_FROM`,
  `TWILIO_SMS_FROM`) leídos solo por `config/services.php`; `sid` de la plantilla = Content SID de
  Twilio para WhatsApp.
- **Webhooks de Twilio** (status callback, firma validada con el SDK) para actualizar estados
  (entregado/leído/fallido) por `meta_message_id` (= Message SID de Twilio).
- Preferencias del usuario por tipo y canal (incluye teléfono verificado para WhatsApp/SMS).
- Pantalla de administración (super-administrador): tipos, plantillas, variables y el **historial de
  envíos** con filtros por estado/canal/usuario.

### B. Invitación de usuarios por correo (P3 lo dejó fuera) — **incluido en el bloque R**
- Se hace con la tabla `invitations` del bloque R (la cuenta se crea al aceptar). **No** se reutiliza el
  reset de Fortify (auditor: exige que el usuario ya exista). Requiere `MAIL_*` configurado.

### Fuera del alcance de esta vuelta (auditor)
Tiempo real (I, Reverb), Gantt y calendario (D), árbol en el menú (F), gráficos del dashboard (H),
ordenar arrastrando (E), Efipay (N), WhatsApp y SMS (A.1). El tono "usted/tú" (L) se unifica cuando se
toquen esos textos.

### C. Menciones escribiendo "@" en el comentario
- Autocompletado dentro del texto (hoy se eligen en un selector). Mismas reglas de validación.

### D. Más vistas de tareas (P8)
- Calendario (por fecha de entrega) y Gantt simple (inicio → entrega + dependencias).
- Selector de fecha propio (hoy es el nativo del navegador).

### E. Ordenar arrastrando
- Estados del proyecto (hoy con número), campos de formularios (hoy con número) y grupos.

### F. Árbol del proyecto en el menú lateral
- Proyecto → áreas → grupos en el sidebar (hoy está dentro de la pantalla de tareas).

### G. Formularios
- Vista previa dentro del constructor (hoy "Abrir" muestra la página real).
- Duplicar formulario. Cerrar/abrir recepción de respuestas sin borrarlo.

### H. Dashboard
- Gráficos e historial: tareas cerradas por semana, avance de sprints anteriores, carga por persona.

### I. Tiempo real (P14 lo dejó fuera)
- Ver cambios de otros sin recargar (Laravel Reverb + Echo) en tablero y comentarios.

### J. Sprints
- Si el cron estuvo apagado varios sprints, ponerse al día en una sola ejecución (hoy avanza uno por hora).

### K. Roles por empresa (si se vende como SaaS)
- Activar "teams" de Spatie con `id_company` para que cada empresa cree sus propios roles (hoy son globales, P2).
- **Condición previa** para dar a una empresa la pantalla Roles. No es requisito del registro abierto (ver S).

### L. Textos
- Unificar el tono: `lang/es.json` (correos/validaciones del paquete) usa "usted"; la interfaz usa "tú".

### N. Pagos con Efipay (más adelante, pedido del usuario)
- Pasarela de pagos **Efipay** para planes/suscripción por empresa. Fuera de este plan; el registro (R)
  debe dejar un punto donde insertar el paso de pago.

### M. Archivos
- Vista previa de más tipos (Office, texto). Hoy: miniatura de imágenes y apertura en el navegador de imágenes/PDF.
- Nota: no habrá limpieza automática de archivos borrados (decisión del usuario: soft delete en todo).

## 3. Preguntas (con recomendación)

> Q1 y Q2 se actualizaron con el pedido del usuario (bloque 0 y notificaciones configurables).

| # | Pregunta | Recomendación |
|---|---|---|
| Q1 | ¿Qué bloques entran en la siguiente iteración? | **Seguir la sección 3.1:** S, R, T, V, luego Y y el bloque 0; después U, X, W y A (campanita + correo). A.1 en una fase posterior. |
| Q2 | ¿Notificaciones por correo desde el inicio? | Campanita + correo opcional por preferencia del usuario, con colas. |
| Q5 | ¿Detalle en modal grande o página propia? | **Respondida: modal grande** (+ comentarios y actividad al lado). |
| Q6 | ¿El responsable también debe estar en los teams del proyecto? | **Respondida: sí.** |
| Q7 | ¿Columnas de la lista? | **Respondida:** todas por defecto; el usuario quita/pone y reordena; se guarda en BD; la descripción no se muestra. |
| Q8 | "Nuevo sprint" desde el listado | **Respondida:** cierra el actual (con o sin tareas cerradas) y abre el siguiente. |
| Q9 | ¿Quién decide a quién le llegan los avisos? | **Respondida:** dos tipos: generales (del sistema: invitaciones, etc.) y por proyecto (cada proyecto decide a quién y por qué acción). **En esta vuelta:** campanita + correo con notificaciones de Laravel (bloque A). El motor multicanal con WhatsApp/SMS e historial (A.1) va en una fase posterior. |
| Q10 | Formato de la descripción | **Respondida:** HTML (o MD) con librería de frontend (TipTap); no migrar datos viejos. |
| Q11 | ¿Qué pasa con las tareas abiertas al cerrar un sprint? | **Respondida:** ya no pasan solas; botón "Pasar al siguiente sprint" cuando el sprint concluyó; la bombita roja cuenta las sin cerrar. |
| Q12 | ¿Líder del team o por proyecto? | **Respondida:** líder del team; un proyecto tiene varios líderes (los de sus teams). Agregar roles de compañía "cliente" y "product manager". |
| Q13 | Proveedor para WhatsApp y SMS | **Respondida:** Twilio con su SDK para WhatsApp y SMS; se llaman "canales". |
| Q14 | ¿Registro abierto? | **Respondida:** abierto. Pasarela de pagos con Efipay más adelante (bloque N). |
| Q3 | ¿Tiempo real (I) es necesario? | Solo si varios editan el mismo tablero a la vez con frecuencia; si no, posponer. |
| Q4 | ¿Se venderá a otras empresas pronto? | **Resuelta por el auditor:** el registro abre sin K porque las empresas solo asignan las plantillas de rol y la pantalla Roles es solo de plataforma. K entra **antes** de dejar que una empresa cree o edite sus propios roles. |

## 3.1 Orden de implementación (manda sobre cualquier otra sección)

1. **S** (roles con tipo) → **R** (registro/onboarding + invitaciones) → **T** (líder) → **V** (avatares).
2. **Y** (modales) → **0** (rediseño de tareas) → **U** (copiar configuración + pestaña formularios) → **X**.
3. **W** (documentos de empresa + visores).
4. **A** (campanita + correo con notificaciones de Laravel). R no depende de A: la invitación es un mail.
5. Resto de bloques (C, G, J, M) según prioridad. **K** solo cuando una empresa deba crear o editar sus
   propios roles (y antes de darle esa pantalla). A.1, D, E, F, H, I, N quedan fuera de esta vuelta.
   Antivirus en su propio plan.

## 4. Reglas para implementar cada bloque

Mismas del plan `arena-mvp`: sin overengineering, reutilizar piezas existentes (DataTable, FormSheet,
`visibleTo`, `syncPivot`, `StoreFiles`…), tests solo de reglas clave, checks verdes, reporte por bloque y
preguntar antes de pasar al siguiente.

**Tests obligatorios (uno por regla, auditor):**
- Un rol de compañía no puede recibir `companies.view-all`.
- Invitación vencida, cancelada o de otra empresa no crea usuario.
- El sanitizer elimina `<script>`, atributos `on*` y un `src` de imagen que no es archivo de la tarea.
- No se puede guardar más de un responsable.
- Cerrar sprint (manual o cron) no mueve tareas; el botón "Pasar al siguiente sprint" sí.
- Un team no puede quedar con dos líderes.
- Un usuario de una empresa desactivada no puede entrar.
- Área de documentos sin "visible para toda la empresa" no la ve quien no está asignado.
- Un administrador de empresa no puede ver, crear ni editar roles; un rol del sistema no se borra ni se
  renombra.
- El asistente de onboarding no atrapa a un invitado ni al super-administrador.
- Guardar un solo campo en línea (ej. prioridad) no vacía el título.

Sin tests de columnas, acordeones ni visores.

## 5. Revisión del auditor (1 de diciembre de 2026)

| # | Hallazgo | Decisión |
|---|---|---|
| 1 | Notificaciones: usar `Notification` de Laravel, una tabla de reglas, preferencias en JSON; WhatsApp/SMS fuera | **Aceptado.** El diagrama multicanal del usuario se conserva en A.1 para una fase posterior (se pierde por ahora el historial de correos enviados; la campanita sí queda en `notifications`). `project_notification_rules` lleva soft delete por la regla del sistema. |
| 2 | Invitaciones con tabla propia, no reset de Fortify | **Aceptado** (R y B). |
| 3 | TipTap v3 gratis + sanitizer ≥ 8.1.11 con lista blanca explícita | **Aceptado.** Versión del sanitizer se confirma con `composer audit` al instalar. Imágenes bloqueadas en el modal de crear. |
| 4 | Un responsable con `is_responsible`, migración por menor id | **Aceptado.** |
| 5 | Preferencias en JSON del usuario, no tabla | **Aceptado** (`users.preferences`). Reordenar columnas con flechas en vez de arrastrar. |
| 6 | Sprints: cron no mueve, solo el botón | **Aceptado con un cambio:** el botón funciona en cualquier sprint cerrado (siempre hacia el actual), no solo en el recién cerrado; si no, la bombita de sprints viejos no se puede quitar. |
| 7 | Copiar proyecto sin líder | **Aceptado.** |
| 8 | Documentos de empresa: `projectId()` nullable, checkbox de visibilidad, visores seguros | **Aceptado.** |
| 9 | `cropperjs` en vez de `vue-advanced-cropper` | **Aceptado.** |
| 10 | `FormDialog` misma interfaz; editar en el lugar con el `update` existente | **Aceptado.** |
| 11 | Tests por regla | **Aceptado** (+1 test de visibilidad de áreas de documentos). |
| 12 | Quitar del alcance Reverb, Gantt, árbol, gráficos, arrastrar, Efipay, WhatsApp/SMS | **Aceptado.** Son pedidos del usuario (WhatsApp/SMS, Efipay): quedan documentados para una fase posterior, no se borran. |

### Segunda revisión del auditor (1 de diciembre de 2026)

Decisión del auditor: primera fase S, luego R; en S no se activan los teams de Spatie.

| # | Hallazgo | Decisión |
|---|---|---|
| 1 | Roles globales por escrito en S: `RolePolicy` igual, plantillas en `isSystem()`, sin "miembro", K como condición | **Aceptado.** Se agrega impedir renombrar roles del sistema (hoy `RolePolicy::update` no lo controla). Q4 actualizada. |
| 2 | Q1 y Q9 no coincidían con la 3.1 | **Aceptado.** La 3.1 manda sobre el resto. |
| 3 | El asistente solo para el administrador sin `onboarded_at`; invitación verifica el correo; registro con nombre, correo y contraseña | **Aceptado.** |
| 4 | `sometimes` en la edición en línea; `markdown-it` con `html: false` | **Aceptado.** Se agrega que los vínculos tampoco se tocan si no vienen. |
| — | Botón "Pasar al siguiente sprint" en cualquier sprint cerrado | Confirmado por el auditor. |
| 5 | R sin logo ni avatar: el paso 1 solo cambia el nombre temporal y la invitación solo pide contraseña; V los agrega a paso 1, invitación, perfil y empresas; `cropperjs` se instala en V | **Aceptado.** |
