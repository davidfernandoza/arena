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
  **TipTap (Vue 3)** con: negrita, cursiva, subrayado, tachado, títulos, listas, checklist, citas,
  código, enlaces, tablas e imágenes pegadas/arrastradas (se suben como archivo de la tarea).
  Se guarda **HTML** (decisión Q10: HTML o MD; se elige HTML porque TipTap lo produce nativo).
  **Seguridad:** el HTML se limpia en el servidor con lista blanca (`symfony/html-sanitizer`) antes de
  guardar; nunca `<script>`, `on*` ni `javascript:`. **No hace falta migrar datos viejos** (Q10).
- **Ver tarea como documento, no como formulario**: los datos se muestran como texto/etiquetas (estado,
  prioridad, responsable, fechas…) y se editan **en el lugar** al hacer clic (popover/select en línea,
  guardado automático por campo). Título y descripción editables en línea.
- **Zona para arrastrar archivos** visible en el detalle (toda la vista acepta soltar archivos).
- **Detalle en modal grande** con enlace compartible `?task=ID` (Q5: sí). Distribución:
  - izquierda: título, descripción, atributos, archivos;
  - **derecha, al lado del modal: comentarios y actividad** (pestañas "Comentarios" / "Actividad").
- **La actividad debe aparecer en el modal** (hoy no se ve: revisar que la tarea muestre su historial
  aunque esté vacío, con mensaje "Sin actividad todavía").
- **Listas para seleccionar** (selectores múltiples, popovers): botón **"Cerrar" / "Listo"** visible
  para cerrarlas (además de clic afuera y Esc). Aplica a todo `MultiSelect` del sistema.

**0.2 Responsable y personas vinculadas**
- **Un solo responsable** por tarea (hoy se permiten varios). Selector simple.
- **Personas vinculadas** (las demás): solo usuarios que estén en los **teams asociados al proyecto**
  (validación en servidor + opciones filtradas). El responsable también cumple esa regla (Q6: sí).
- Migración de datos: tareas con varios responsables → queda el primero como responsable y los demás
  pasan a vinculados (nadie pierde acceso).
- Ajustar `Task::syncLinkedUsers`, `TaskRequest`, filtros, dashboard y formularios (`SubmitForm`).

**0.3 Lista de tareas**
- **Mostrar todos los atributos** en columnas: título, estado, prioridad, responsable, vinculados, inicio,
  entrega, horas, grupos, teams, dependencias, creador. **La descripción no se muestra en la lista.**
- **Columnas configurables por usuario (Q7)**: todas visibles por defecto; el usuario puede quitarlas,
  ponerlas y **cambiar su orden** (arrastrando). La selección se **guarda en base de datos** por usuario
  (tabla nueva, ej. `user_preferences` con clave `tasks.columns` y valor JSON; sirve para futuras
  preferencias). Con created_at/updated_at y soft delete (regla del sistema).
- **Estados como acordeón**: una sección plegable por estado, **aunque esté vacía**, en el orden del
  proyecto. **Por defecto: estados cerrados (`is_closed`) plegados y abiertos desplegados**; si el
  usuario cambia uno, se recuerda (por usuario).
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
  tareas sin cerrar al sprint actual (mismo mecanismo: soft delete del vínculo + `AddTaskToGroups`).
  Ajustar `CloseSprint` (quitar `moveOpenTasks`) y crear la acción `MoveOpenTasksToNextSprint`.
- **Bombita roja** en cada sprint ya cerrado que todavía tenga tareas sin cerrar, con el número de esas
  tareas; desaparece al pasarlas o cerrarlas.
- **Orden de sprints del más nuevo al más antiguo** (el actual arriba, marcado "Actual").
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
- **Onboarding guiado en este orden** (cada paso se puede retomar; middleware redirige al paso pendiente):
  1. **Empresa**: nombre + **logo/foto** (opcional, con recortador — ver bloque V).
  2. **Teams** de la empresa.
  3. **Usuarios**: el administrador escribe nombre y correo, elige **team(s)** y **rol (de compañía)**.
     A cada uno le llega **invitación por correo** (y notificación general, bloque A) con un enlace
     firmado y con vencimiento que abre un **formulario para terminar su registro** (contraseña, avatar
     opcional con recortador). Reenviar/cancelar invitación.
  4. **Proyectos**: crear proyectos y asignarles teams, marcando el **líder** (ver abajo).
- Tablas nuevas: `invitations` (email, id_company, id_role, token hash, expires_at, accepted_at,
  invited_by + teams en pivote `invitation_has_team`) y progreso de onboarding (ej. `onboarding_progress`
  o columna `onboarded_at` + paso en la empresa). Todo con soft delete.
- Esto reemplaza la decisión P3 del MVP (contraseña inicial escrita por el admin) para el flujo de
  empresas nuevas; el admin igual puede crear usuarios desde la pantalla Usuarios (vía invitación).

### S. Roles con tipo: de compañía y administrativos (pedido del usuario)

- Columna `roles.type` enum(`company`, `platform`):
  - **De compañía**: los que se asignan dentro de una empresa (ej. "administrador", "miembro"); son los
    que se usan en el registro/onboarding y en la pantalla Usuarios del admin de empresa.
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

### T. Teams con líder (pedido del usuario)

- "Quiero que cada team haya un líder y este se marque a la hora de asignarlo".
- **Q12 respondida:** el líder es **del team** (no por proyecto). Columna `is_leader` en `user_in_team`
  (uno por team, validado) que se marca al elegir los miembros del team.
- Un proyecto tiene **varios líderes**: los líderes de los teams asignados al proyecto (se muestran al
  asignar el team y en la configuración del proyecto). No hay líder propio del proyecto.

### U. Proyectos: copiar configuración de otro proyecto (pedido del usuario)

- Al crear un proyecto, desplegable **"Copiar configuración de…"** con los proyectos visibles de la
  empresa. Copia **solo la configuración**: estados (nombre, color, orden, cerrado), áreas (tipo, días de
  sprint), grupos (no sprints: el sistema crea el Sprint 1), dependencias entre grupos (remapeando ids) y
  teams asignados (con su líder). **No** copia tareas, comentarios, archivos ni formularios.
- Acción `CopyProjectConfiguration` dentro de `CreateProject` (una transacción). Si no se elige proyecto,
  se usan los valores por defecto de `config/arena.php` (como hoy).
- **Pestaña "Formularios" dentro del proyecto** (como "Documentos"): formularios cuyo grupo destino es de
  ese proyecto, con crear/editar desde ahí.

### V. Avatares de usuario y logo de empresa (pedido del usuario)

- Foto de perfil del usuario (en el registro, en la invitación y en Perfil) y logo de la empresa (en el
  onboarding y en Empresas). **No son obligatorios**, pero deben funcionar igual en ambos.
- **Recortador de imagen en el frontend** (recomendado `vue-advanced-cropper`): recorte cuadrado/circular,
  zoom, salida optimizada (ej. 512×512 WebP/PNG) antes de subir.
- Se guardan con el sistema de archivos privado (bloque de la Fase 6) y se sirven por la app con caché;
  columnas `users.id_avatar_file` y `companies.id_logo_file` (FK a `files`, nullable).
- Se muestran en menú de usuario, listas, comentarios, responsables, selector de empresa.

### W. Módulo Documentos de la empresa (menú principal) (pedido del usuario)

- Nueva opción **"Documentos"** en el menú principal: todos los documentos de la empresa
  (de todos los proyectos que el usuario puede ver + documentos administrativos de la empresa).
  - **Super-administrador**: ve y filtra entre empresas.
  - **Rol de compañía**: solo su empresa.
- **Áreas de documentos de empresa** (no ligadas a un proyecto) para documentos administrativos, con sus
  carpetas (grupos). Cambio de esquema: `areas.id_project` pasa a nullable + `areas.id_company`
  (área de empresa cuando `id_project` es null).
- **Acceso por área de documentos**: se puede indicar qué **teams** y qué **personas individuales** pueden
  entrar (tablas nuevas `area_has_team` y `area_has_user`, con soft delete). **Si no se asigna nadie, toda
  la empresa puede verla.**
- **Documentos de cada proyecto**: quedan ligados a los teams del proyecto (los ve quien ve el proyecto,
  como hoy).
- **Visores en línea** (sin descargar): PDF (pdf.js), Word .docx (`docx-preview`), Excel .xlsx/.csv
  (SheetJS, solo lectura), TXT, Markdown (render seguro con `markdown-it` + sanitizado), JSON (formateado
  con resaltado) e imágenes (zoom). Se abren en un modal grande. Los archivos siguen saliendo por la ruta
  protegida (`files.show`), nunca URL pública.

### X. Formularios: descripción con formato y modales (pedido del usuario)

- **Descripción del formulario** (constructor) guarda HTML o MD con la misma librería del frontend que la
  descripción de tareas (TipTap) y se muestra con formato en la página pública (sanitizado en servidor).
- **Pestaña "Formularios" dentro del proyecto** (ver bloque U).

### Y. Todos los formularios en modales centrados (pedido del usuario)

- Todos los formularios del sistema (crear/editar teams, usuarios, roles, empresas, proyectos, estados,
  áreas, grupos, tareas, campos de formularios…) pasan del **panel lateral** (`FormSheet`) a un **modal
  centrado** (Dialog). Se reemplaza `FormSheet` por un componente común `FormDialog` (misma API) para
  cambiarlo en un solo lugar.
- Excepción: la descripción con formato y la pestaña de formularios del proyecto (bloque X) se rigen por
  su propio diseño.

### A. Notificaciones configurables (P9 lo dejó fuera del MVP) — PRIORIDAD 2

> Ampliado con Q9 respondida y el diseño de envíos multicanal: ver sección **"A.1 Motor de
> notificaciones multicanal"** al final de este bloque.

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
- **Preferencias del usuario**: por tipo de evento, recibir en la app y/o por correo (o silenciar).
- Correo con colas (`ShouldQueue`), agrupado para no saturar (resumen si hay muchos en poco tiempo).
- Base ya lista: menciones en `comment_has_user`, vínculos en `task_has_user`, auditoría (Fase 10) para
  detectar los cambios, `Task::visibleTo` para no notificar a quien no ve.

#### A.1 Motor de notificaciones multicanal (pedido del usuario, diagrama `.plans/resource/img/notificaciones.png`)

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
  credenciales solo en `.env` (`TWILIO_ACCOUNT_SID`, `TWILIO_AUTH_TOKEN`, `TWILIO_WHATSAPP_FROM`,
  `TWILIO_SMS_FROM`); `sid` de la plantilla = Content SID de Twilio para WhatsApp.
- **Webhooks de Twilio** (status callback, firma validada con el SDK) para actualizar estados
  (entregado/leído/fallido) por `meta_message_id` (= Message SID de Twilio).
- Preferencias del usuario por tipo y canal (incluye teléfono verificado para WhatsApp/SMS).
- Pantalla de administración (super-administrador): tipos, plantillas, variables y el **historial de
  envíos** con filtros por estado/canal/usuario.

### B. Invitación de usuarios por correo (P3 lo dejó fuera) — **incluido en el bloque R**
- Al crear un usuario, enviar enlace para que defina su contraseña (reutiliza el reset de Fortify) en
  vez de que el admin escriba una contraseña inicial. Requiere `MAIL_*` configurado.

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
| Q1 | ¿Qué bloques entran en la siguiente iteración? | 0 (rediseño de tareas) y A (notificaciones) primero; luego B y C. |
| Q2 | ¿Notificaciones por correo desde el inicio? | Campanita + correo opcional por preferencia del usuario, con colas. |
| Q5 | ¿Detalle en modal grande o página propia? | **Respondida: modal grande** (+ comentarios y actividad al lado). |
| Q6 | ¿El responsable también debe estar en los teams del proyecto? | **Respondida: sí.** |
| Q7 | ¿Columnas de la lista? | **Respondida:** todas por defecto; el usuario quita/pone y reordena; se guarda en BD; la descripción no se muestra. |
| Q8 | "Nuevo sprint" desde el listado | **Respondida:** cierra el actual (con o sin tareas cerradas) y abre el siguiente. |
| Q9 | ¿Quién decide a quién le llegan los avisos? | **Respondida:** dos tipos: generales (del sistema: invitaciones, etc.) y por proyecto (cada proyecto decide a quién y por qué acción). Motor multicanal email/WhatsApp/SMS con historial (A.1). |
| Q10 | Formato de la descripción | **Respondida:** HTML (o MD) con librería de frontend (TipTap); no migrar datos viejos. |
| Q11 | ¿Qué pasa con las tareas abiertas al cerrar un sprint? | **Respondida:** ya no pasan solas; botón "Pasar al siguiente sprint" cuando el sprint concluyó; la bombita roja cuenta las sin cerrar. |
| Q12 | ¿Líder del team o por proyecto? | **Respondida:** líder del team; un proyecto tiene varios líderes (los de sus teams). Agregar roles de compañía "cliente" y "product manager". |
| Q13 | Proveedor para WhatsApp y SMS | **Respondida:** Twilio con su SDK para WhatsApp y SMS; se llaman "canales". |
| Q14 | ¿Registro abierto? | **Respondida:** abierto. Pasarela de pagos con Efipay más adelante (bloque N). |
| Q3 | ¿Tiempo real (I) es necesario? | Solo si varios editan el mismo tablero a la vez con frecuencia; si no, posponer. |
| Q4 | ¿Se venderá a otras empresas pronto? | Si sí, hacer K antes de abrir el registro de empresas. |

## 3.1 Orden sugerido de implementación

1. **S** (roles con tipo) → **R** (registro/onboarding + invitaciones) → **T** (líder) → **V** (avatares).
2. **Y** (modales) → **0** (rediseño de tareas) → **U** (copiar configuración + pestaña formularios) → **X**.
3. **W** (documentos de empresa + visores).
4. **A + A.1** (notificaciones multicanal; R ya las necesita para invitaciones por correo, empezar por email).
5. Resto de bloques (B–M) según prioridad. Antivirus en su propio plan.

## 4. Reglas para implementar cada bloque

Mismas del plan `arena-mvp`: sin overengineering, reutilizar piezas existentes (DataTable, FormSheet,
`visibleTo`, `syncPivot`, `StoreFiles`…), tests solo de reglas clave, checks verdes, reporte por bloque y
preguntar antes de pasar al siguiente.
