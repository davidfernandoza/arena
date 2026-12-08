# Logos con cortador en el registro, iniciales por defecto y pasos con mínimos

## 0. Prompt inicial

Cambio pequeño, sin plan previo. Prompts (en orden):

> "donde se crean los teams en el registro se debe de pedir el logo con un cortador, si no lo ponen el default el el
> icono de usuarios pero si se carga sin logo el default queda con las letras del nombre, asi debe de ser para los
> usuarios, empresa y proyectos"

> "quiero que la lista de teams, usuarios y proyectos sean al la derecha del formulario"

> "que se pueda quitar e editar"

> "que se vea una linea separadora entre formulario y la lista, si la lista se pone larga se debe de poner un scroll"

> "ya debe de haber un tamaño de todo el contenido de la lista y si esta se pasa que haya escroll"

> "y debe de haber almenos un team, almenos un usuario y almenos un proyecto en el registro"

> "per no tan grande el espacio, quitale la mitad"

> "el espacio quitale los margenes"

## 1. Qué se pidió, qué se hizo y por qué

1. **Logo con cortador en el registro.** En los pasos "Teams" y "Proyectos" del asistente de empresa nueva ahora se
   puede subir un logo (opcional) y recortarlo en cuadrado, igual que la foto de perfil y el logo de la empresa.
   - Mientras no se elige imagen, el campo muestra un ícono: personas (team) o carpeta (proyecto).
   - **Al mostrar un registro ya guardado sin imagen**, en vez del ícono salen **las iniciales del nombre**
     (ej. "Equipo Diseño" → "ED"). Aplica a teams, proyectos, empresas (listado de empresas y encabezado del menú
     lateral) y usuarios (estos ya usaban iniciales).
2. **Lista a la derecha.** En "Teams", "Usuarios" y "Proyectos" el formulario va a la izquierda y la lista a la derecha
   (en celular, la lista va debajo). La página se ensancha solo en esos pasos.
3. **Editar y quitar.** Cada team y proyecto de la lista tiene botón lápiz (carga el registro en el formulario de la
   izquierda: nombre, logo y, en proyectos, sus teams) y botón basura (pide confirmación). Las invitaciones ya tenían
   "Reenviar" y "Cancelar".
4. **Línea separadora y scroll.** Una línea vertical separa formulario y lista (horizontal en celular). La lista tiene un
   alto fijo (`h-48`, la mitad del primer intento) y, si se pasa, hace scroll por dentro. Sin borde alrededor ni
   relleno lateral ("quitar márgenes"), las filas quedan alineadas con el título.
5. **Mínimos obligatorios.** No se puede pasar de "Teams" sin al menos un team, ni de "Usuarios" sin al menos una
   persona (invitación pendiente o usuario ya unido), ni terminar sin al menos un proyecto. El botón
   Siguiente/Terminar queda apagado con un aviso, y el servidor también lo bloquea.

## 2. Archivos

| Archivo | Estado | Propósito |
|---|---|---|
| `resources/js/components/common/EntityAvatar.vue` | editado | Sin imagen muestra iniciales (antes ícono). Se quitó la prop `icon`. |
| `resources/js/components/common/EntityName.vue` | editado | Ya no pasa ícono a `EntityAvatar`. |
| `resources/js/components/NavMain.vue` | editado | Ya no pasa `icon` a `EntityAvatar` (se usa solo como condición). |
| `resources/js/components/AppLogo.vue` | editado | Empresa sin logo → iniciales; sin empresa (plataforma) → marca de Arena. |
| `resources/js/pages/companies/Index.vue` | editado | Columna nombre usa `EntityAvatar` (iniciales si no hay logo). |
| `resources/js/pages/projects/Index.vue`, `projects/Show.vue`, `teams/Index.vue` | editado | Quitado `:icon` de `EntityAvatar` (el `ImageCropField` lo conserva). |
| `resources/js/pages/onboarding/Index.vue` | editado | Logo con cortador en teams/proyectos, dos columnas, editar/quitar, separador, scroll, mínimos. |
| `app/Http/Controllers/OnboardingController.php` | editado | Props `teams[].users`, `teams[].id_leader`, `projects[].teams`, `requirements`; bloqueo en `next()` y `finish()`; método `requirements()`. |
| `app/Http/Controllers/ProjectController.php` | editado | `destroy()` vuelve al asistente si se borró desde allí. |
| `lang/es/onboarding.php` | editado | Mensajes `required.teams/users/projects`. |
| `tests/Feature/OnboardingTest.php` | editado | Mínimos al avanzar/terminar, datos para editar, borrar proyecto desde el asistente. |

## 3. Comportamiento relevante

- `ImageCropField` (el campo para elegir imagen) sigue mostrando ícono; `EntityAvatar` (mostrar) muestra iniciales.
- Editar un team desde el asistente reenvía sus miembros (`users[]`) y su líder (`id_leader`) en campos ocultos: si no,
  `teams.update` los borraría, porque sincroniza la lista completa.
- `POST /onboarding/next` en teams o users vacío y `POST /onboarding/finish` con cualquiera de los tres vacío
  → vuelve atrás con error `step` (se muestra sobre los botones).
- `DELETE /projects/{id}` desde `/onboarding...` vuelve al mismo paso; desde otras pantallas sigue yendo al listado.

## 4. Pruebas y verificaciones

- `php artisan test` completo: **191 pasan, 1299 aserciones**.
- `npm run types:check`: OK. `vp check --fix` en los archivos de frontend tocados: OK. `vite build`: OK. `pint`: OK.
- No se revisó en el navegador.

## 5. Pendientes, limitaciones y riesgos

- Las invitaciones no se pueden editar (no existe ruta `invitations.update`); solo reenviar o cancelar. Si se quiere,
  hay que crear endpoint + request y decidir si se reenvía el correo.
- El dueño puede quitar el último team/proyecto después de avanzar; no se le devuelve al paso, pero "Terminar" queda
  bloqueado con el aviso.
- Los textos de los avisos están duplicados en `lang/es/onboarding.php` y en `onboarding/Index.vue` (para mostrarlos
  sin ir al servidor). Si se cambian, cambiar ambos.
- "Quitar márgenes" se interpretó como quitar el borde y el relleno lateral del cuadro de la lista.

## 6. Detalle técnico (para agentes)

- `EntityAvatar`: contenedor `@container`, iniciales con `text-[40cqw]` para que escalen con `size-*`;
  usa `getInitials` de `composables/useInitials.ts`.
- Onboarding: `editingTeam` / `editingProject` (refs). El `<Form>` lleva `:key` por id en edición para recargar
  `default-value`; `ImageCropField` lleva key `team-{id|nuevo}-{teams.length}` para vaciarse al guardar.
  `@success` vuelve a modo crear. `ConfirmDelete` con slot (botón `Trash2`) y `@deleted` limpia la edición si aplica.
- `missing` (computed): en el último paso revisa las tres claves de `requirements`; en otros, solo la del paso actual.
  Error del servidor leído de `usePage().props.errors.step`.
- `OnboardingController::requirements()`: `exists()` sobre Team, Invitation `pending()` o User (≠ dueño), Project,
  filtrados por `id_company`.
- `ProjectController::destroy()`: `str_starts_with(url()->previous(), route('onboarding.show'))` → `backWithSuccess`.
- Listas: contenedor `h-48 overflow-y-auto`; columna derecha `border-t pt-6 md:border-t-0 md:border-l md:pt-0 md:pl-6`;
  `InvitationList` se ajusta desde fuera con `[&>ul]:border-0 [&>ul]:rounded-none [&_li]:px-0`.

## Cambio posterior: alto de la lista igual al del formulario

- **Prompt:** "el tamaño del espacio de la lista debe de ser proporcional al tamaño del formulario no pasarse pero no
  quedarse mas pequeño"
- **Qué se hizo:** en escritorio, el cuadro de la lista mide exactamente lo mismo que el formulario de al lado. Si el
  formulario crece (por ejemplo, al salir un error), la lista crece con él. Si la lista tiene más filas de las que caben,
  hace scroll por dentro. En celular (una sola columna) se mantiene el alto fijo `h-48`.
- **Cómo (técnico):** fila `md:items-stretch`; columna derecha `relative grid content-start`; cuadro de la lista
  `md:absolute md:top-7 md:right-0 md:bottom-0 md:left-6 md:h-auto` (posicionado absoluto, no aporta altura, así la
  fila la define el formulario). `top-7` = título `text-sm` (20 px) + `gap-2` (8 px); el título lleva `truncate` para
  quedarse en una línea. `left-6` compensa el `md:pl-6` de la columna.
- **Pruebas:** `vp check`, `types:check` y `vite build` OK. No se revisó en el navegador.

## Cambio posterior: fila de invitación en varias líneas

- **Prompt:** "la lista del usuario debajo debe de ir el correo y debajo del correo el role y el listado de teams"
- **Qué se hizo:** en cada invitación pendiente se ve una línea por dato: nombre, correo, rol (y empresa, si se muestra)
  y teams con su miniatura. Antes iban nombre y correo juntos en la primera línea, y rol y teams en la segunda.
  Fecha de vencimiento, "Reenviar" y "Cancelar" siguen a la derecha, alineados arriba.
- **Archivo:** `resources/js/components/invitations/InvitationList.vue`. Lo usan el paso "Usuarios" del asistente y la
  pantalla Usuarios, así que cambia en los dos lugares.
- **Técnico:** `li` pasa de `items-center` a `items-start`; contenido en `grid gap-0.5`; teams en
  `flex flex-wrap gap-x-3 gap-y-1` (se quitó `mr-2`).
- **Pruebas:** `vp check` y `types:check` OK. No se revisó en el navegador.
- **Ajuste ("el role, y los teams van en la misma linea"):** el rol (y la empresa, si se muestra) y las miniaturas de
  los teams comparten la tercera línea (`flex flex-wrap items-center gap-x-3`). Si no caben, los teams bajan a la
  siguiente línea. Orden final: nombre → correo → rol + teams. `vp check` y `types:check` OK.
- **Ajuste ("lo que dice que vence en x dias debe de bajar"):** "Vence …" (o la etiqueta "Vencida") pasa a una cuarta
  línea debajo de rol + teams. A la derecha solo quedan "Reenviar" y "Cancelar". Orden final: nombre → correo →
  rol + teams → vencimiento. `vp check` y `types:check` OK.
- **Corrección ("donde estaba pero al nivel del boton"):** se deshizo la cuarta línea. "Vence …" / "Vencida" vuelve a la
  derecha, pero junto con "Reenviar" y "Cancelar" en un bloque `flex items-center gap-3`. Así el texto queda centrado a
  la altura de los botones (con `items-start` en el `li` quedaba más arriba que ellos). `vp check` y `types:check` OK.

## Cambio posterior: ayuda en el campo Teams del proyecto

- **Prompt:** "en el proyecto donde aparece team, hay que decir elige los equipos que trabajaran en este proyecto"
- **Qué se hizo:** debajo de la etiqueta "Teams" ahora dice "Elige los equipos que trabajarán en este proyecto.".
  Aparece en los tres formularios de proyecto: paso "Proyectos" del asistente, crear proyecto y configuración del
  proyecto. La etiqueta y el resto del campo no cambian.
- **Archivos:** `resources/js/pages/onboarding/Index.vue`, `resources/js/pages/projects/Index.vue`,
  `resources/js/pages/projects/Show.vue`.
- **Técnico:** se agregó `<p class="text-xs text-muted-foreground">` entre el `Label` y el `MultiSelect`.
- **Pruebas:** `vp check` (3 archivos) y `types:check` OK. No se revisó en el navegador.

## Cambio posterior: cantidad de miembros con sus primeros nombres

- **Prompt:** "en el listado de teams debe de aparecer cuantos miembros hay en el, y cuando se pase el puntero por encima
  del numero un title con solo los primeros nombres de los miembros deben de aparecer"
- **Qué se hizo:** en la lista de teams se ve "N miembros" ("1 miembro" en singular). Al pasar el puntero aparece un
  title con el primer nombre de cada miembro (ej. "Ana, Juan, María"), o "Sin miembros" si no hay. El texto lleva
  subrayado punteado para que se note que tiene información extra.
  - En la **pantalla Teams**, la columna "Miembros" antes mostraba todos los nombres completos; ahora muestra la cantidad.
  - En el **paso "Teams" del asistente** ya salía la cantidad; ahora también tiene el title.
- **Archivos:**
  - `resources/js/components/teams/MemberCount.vue` (creado): componente con la cantidad y el title.
  - `resources/js/pages/teams/Index.vue` y `resources/js/pages/onboarding/Index.vue` (editados): usan `MemberCount`.
  - `app/Http/Controllers/OnboardingController.php` (editado): carga `users:id,full_name` y envía `teams[].user_names`.
  - `tests/Feature/OnboardingTest.php` (editado): verifica `teams.0.user_names`.
- **Técnico:** el primer nombre es la primera palabra de `full_name` (`split(/\s+/u)[0]`). Se usa el atributo `title`
  nativo del navegador (lo pedido), no un tooltip de la librería de UI.
- **Pruebas:** `php artisan test` Onboarding + TeamManagement: 19 pasan. `vp check`, `types:check` y `pint` OK. No se
  revisó en el navegador.

## Cambio posterior: miembros al elegir teams de un proyecto (con invitados)

- **Prompts:**
  - "en el proyecto al seleccionar los teams no lo veo"
  - "en la lista de creacion de teams no hay que mostrar cuantos miembros por que siempre seran 0, los miembros se crean en el paso siguiente"
  - "mira que en el paso de usuario meti a un usuario a desarrollo y otro a curro y estos dos teams deben de tener miembros y en el listado de teams de proyectos no aparecen estos 2 miembros"
- **Qué se hizo:**
  1. En el **selector de teams** (crear y editar proyecto, y paso "Proyectos" del asistente), cada opción muestra a la
     derecha "N miembros", con el title de primeros nombres. Las etiquetas de los teams elegidos muestran el ícono de
     personas con el número.
  2. **Ahora cuentan las personas invitadas a un team que todavía no aceptan.** Antes solo contaban los usuarios que ya
     habían entrado, por eso en el asistente salía 0 aunque se invitara gente a "Desarrollo" o "Curro".
  3. En la **lista del paso "Teams"** del asistente se quitó la cantidad de miembros: ahí siempre es 0, porque los
     miembros llegan en el paso siguiente. En la pantalla Teams se mantiene.
  - Como el selector es el mismo componente, también se ve en los demás selectores de teams que usan
    `SelectOptions::teams()`: usuarios, crear/editar tarea y Documentos.
- **Archivos:**

  | Archivo | Estado | Propósito |
  |---|---|---|
  | `app/Models/Team.php` | editado | Relación nueva `pendingInvitations()` (invitaciones sin aceptar del team), constante `MEMBER_RELATIONS` y método `memberNames()` (miembros + invitados). |
  | `app/Support/SelectOptions.php` | editado | `teams()` agrega `members` (precarga `MEMBER_RELATIONS`). |
  | `app/Http/Controllers/OnboardingController.php` | editado | `teamOptions[].members`; se quitó `teams[].user_names` (ya no se usa). |
  | `resources/js/components/common/MultiSelect.vue` | editado | Muestra `MemberCount` si la opción trae `members`. |
  | `resources/js/components/teams/MemberCount.vue` | editado | Prop `compact` (ícono + número) para las etiquetas. |
  | `resources/js/types/pagination.ts` | editado | `SelectOption.members?: string[]`. |
  | `resources/js/pages/onboarding/Index.vue` | editado | Sin cantidad en la lista del paso "Teams". |
  | `tests/Feature/OnboardingTest.php` | editado | Un invitado a un team aparece en `teamOptions[].members`. |

- **Técnico:**
  - `pendingInvitations()` = `belongsToMany(Invitation, 'invitation_has_team', 'id_team', 'id_invitation')`, con
    `wherePivotNull('deleted_at')` y `whereNull('invitations.accepted_at')`.
  - `MEMBER_RELATIONS = ['users:id,full_name', 'pendingInvitations:id,full_name']`.
  - El title no distingue miembros de invitados: muestra solo primeros nombres, como se pidió.
  - Al editar un team, `teams[].users` sigue teniendo solo los usuarios reales: los invitados entran al team al aceptar
    la invitación.
- **Pruebas:** `php artisan test` en Onboarding, TeamManagement, ProjectManagement, UserManagement, TaskManagement,
  CompanyDocument e Invitation: 64 pasan, 434 aserciones. Después se cambió en el test el `use` de
  `Spatie\Permission\Models\Role` por `App\Models\Role` y se volvió a correr Onboarding: 11 pasan.
  `vp check`, `types:check` y `pint` OK. No se revisó en el navegador.
- **Ajuste ("quitale esos punticos debajo que estan donde dice 1 miembro"):** se quitó el subrayado punteado de
  "N miembros" (`underline decoration-dotted`). Se mantiene el cursor de ayuda (`cursor-help`) para indicar que tiene
  title. Archivo: `resources/js/components/teams/MemberCount.vue`. `vp check` OK.

---

## Cambio posterior: quien registra aparece en la lista del paso Usuarios

### 0. Prompt

> "en el listado de usuarios debe de aparecer el actual usuario que esta registrando la empresa con el team
> seleccionado, no se puede borrar"

### 1. Qué se hizo

- En el paso "Usuarios" del registro, la lista de la derecha (ahora "Personas (N)") muestra primero a quien registra
  la empresa: avatar, nombre con "(Yo)", correo, rol, sus teams (por ejemplo "Administrativo") y la etiqueta "Tú".
- Esa fila no tiene botones de quitar ni de reenviar.
- Debajo siguen las invitaciones pendientes.

### 2. Archivos

| Archivo | Estado | Propósito |
|---|---|---|
| `app/Http/Controllers/OnboardingController.php` | editado | Prop `me` (`id`, `full_name`, `email`, `avatar`, `role` y `teams` de la persona). |
| `resources/js/pages/onboarding/Index.vue` | editado | Fila fija de quien registra arriba de `InvitationList`. |
| `tests/Feature/OnboardingTest.php` | editado | `test_users_step_lists_the_owner_with_their_team`. |

### 4. Verificaciones

- Tests de registro: 12 pasan.
- `types:check`, `vp check`, `pint` y `vite build`: OK.
- No se revisó en el navegador.

### 5. Limitaciones

- El mínimo del paso sigue igual: hay que invitar al menos a una persona además de quien registra.

### 6. Detalle técnico

- `me.teams` se arma con los `$teams` ya cargados (`MEMBER_RELATIONS`), filtrando los que tienen al actor en `users`.
- `me.role` sale de `roles()->value('name')`.

---

## Cambio posterior: etiquetas "Rol:" y "Teams:"

### 0. Prompt

> "debe de aparecer role: y luego teams:"

### 1. Qué se hizo

- En la fila de quien registra y en cada invitación, la línea de abajo ahora dice "Rol: …" y luego "Teams: …", con
  los teams y sus avatares.
- Si no hay teams, no aparece "Teams:".

### 2. Archivos

| Archivo | Estado | Propósito |
|---|---|---|
| `resources/js/pages/onboarding/Index.vue` | editado | Etiquetas en la fila de quien registra. |
| `resources/js/components/invitations/InvitationList.vue` | editado | Etiquetas en cada invitación; también aplica en la pantalla Usuarios. |

### 4. Verificaciones

- `types:check`, `vp check` y `vite build`: OK.
- Cambio solo visual; no se corrieron tests de PHP.
- No se revisó en el navegador.

---

## Cambio posterior: máximo 2 teams visibles (luego 1)

### 0. Prompt

> "maximo 2 teams y unos tres puntos ... si hay mas"

### 1. Qué se hizo

- En la fila de quien registra y en cada invitación se ven como máximo 2 teams.
- Si hay más, aparece "…"; al pasar el puntero muestra los nombres de los demás.

### 2. Archivos

| Archivo | Estado | Propósito |
|---|---|---|
| `resources/js/pages/onboarding/Index.vue` | editado | `slice(0, 2)` y "…" con title. |
| `resources/js/components/invitations/InvitationList.vue` | editado | Lo mismo. |

### 4. Verificaciones

- `types:check`, `vp check` y `vite build`: OK.
- No se revisó en el navegador.

---

## Cambio posterior: solo 1 team visible

### 0. Prompt

> "el team solo 1 y el resto mejor con ... puntos"

### 1. Qué se hizo

- Ahora se ve un solo team. Si hay más, aparece "…" y el title muestra los demás.

### 2. Archivos

| Archivo | Estado | Propósito |
|---|---|---|
| `resources/js/pages/onboarding/Index.vue` | editado | `slice(0, 1)`, `length > 1` y `slice(1)`. |
| `resources/js/components/invitations/InvitationList.vue` | editado | Lo mismo. |

### 4. Verificaciones

- `types:check`, `vp check` y `vite build`: OK.
- No se revisó en el navegador.

---

## Cambio posterior: quien registra puede cambiar sus teams

### 0. Prompt

> "el usuario Yo si se puede modificar los teams que quiere pertenecer"

### 1. Qué se hizo

- En la fila "(Yo)" del paso Usuarios, al lado de "Teams:" hay un lápiz.
- El lápiz abre el selector de teams (con avatares); al cerrarlo se guardan los teams elegidos.
- Puede salir de "Administrativo" o quedar sin teams. Si no tiene ninguno, se ve "Ninguno".
- La fila sigue sin botón de quitar.

### 2. Archivos

| Archivo | Estado | Propósito |
|---|---|---|
| `app/Http/Controllers/OnboardingController.php` | editado | `updateMyTeams()`: valida que los teams sean de su empresa y hace `syncPivot`. |
| `routes/web.php` | editado | `PUT onboarding/my-teams` (`onboarding.my-teams`). |
| `resources/js/pages/onboarding/Index.vue` | editado | Lápiz, `MultiSelect` y `saveMyTeams()` con `router.put`. |
| `tests/Feature/OnboardingTest.php` | editado | Cambia sus teams; un team de otra empresa da error. |

### 4. Verificaciones

- Tests de registro: 13 pasan.
- `types:check`, `vp check`, `pint` y `vite build`: OK.
- No se revisó en el navegador.

### 6. Detalle técnico

- Validación: `teams` es `present|array` y cada `teams.*` pasa por `SameCompany::exists(Team, id_company)`.
- Al abrir, `editMyTeams()` hace clic en el botón del `MultiSelect`, que se encuentra por `data-my-teams`.

---

## Cambio posterior: rol y team en una sola línea

### 0. Prompt

> "role y team deben de ir en la misma linea"

### 1. Qué se hizo

- "Rol: …" y "Teams: …" quedan siempre en la misma línea, sin saltar a la siguiente.
- Si no caben, el nombre del team se recorta con "…".
- "Rol:", "Teams:", los tres puntos de "más teams" y el lápiz no se encogen.
- Aplica en la fila "(Yo)" y en las invitaciones.

### 2. Archivos

| Archivo | Estado | Propósito |
|---|---|---|
| `resources/js/pages/onboarding/Index.vue` | editado | Sin `flex-wrap`; `whitespace-nowrap`, `min-w-0` y `shrink-0`. |
| `resources/js/components/invitations/InvitationList.vue` | editado | Lo mismo. |

### 4. Verificaciones

- `types:check`, `vp check` y `vite build`: OK.
- No se revisó en el navegador.

---

## Cambio posterior: la línea de rol y teams ocupa toda la fila

### 0. Prompt

> "la linea debe de ocupar toda la fila"

### 1. Qué se hizo

- La línea "Rol: … Teams: …" ya no queda encajonada al lado de los botones. Va debajo, en su propio renglón, y usa
  todo el ancho de la fila.
- Arriba quedan el nombre y el correo, con el vencimiento y los botones (o la etiqueta "Tú") a la derecha.
- En la fila "(Yo)", el selector de teams también ocupa todo el ancho.

### 2. Archivos

| Archivo | Estado | Propósito |
|---|---|---|
| `resources/js/components/invitations/InvitationList.vue` | editado | La línea de rol y teams pasa a ser hija directa del `li`, con `basis-full`. |
| `resources/js/pages/onboarding/Index.vue` | editado | Lo mismo en la fila "(Yo)"; el `MultiSelect` va con `basis-full`. |

### 4. Verificaciones

- `types:check`, `vp check` y `vite build`: OK.
- No se revisó en el navegador.

---

## Cambio posterior: editar rol y teams de las invitaciones

### 0. Prompt

> "tambien a los demas usuarios se les puede editar su informacion de role y team"

### 1. Qué se hizo

- Cada invitación pendiente tiene un lápiz junto a "Reenviar". Abre, a lo ancho de la fila, el rol (lista) y los teams
  (selector con avatares), con "Guardar" y "Cancelar".
- Funciona en el paso Usuarios del registro y en la pantalla Usuarios.
- El nombre y el correo no se cambian aquí: para eso se cancela la invitación y se invita de nuevo.
- Solo se pueden elegir roles de compañía y teams de la empresa de la invitación; el servidor lo vuelve a validar.

### 2. Archivos

| Archivo | Estado | Propósito |
|---|---|---|
| `app/Http/Controllers/InvitationController.php` | editado | `update()`: valida rol y teams; guarda `id_role` y hace `syncPivot` de los teams. |
| `routes/web.php` | editado | `invitations.update` (PUT). |
| `app/Http/Resources/InvitationResource.php` | editado | Envía `id_role` e `id_company`. |
| `resources/js/types/models.ts` | editado | `InvitationRow.id_role` e `id_company`. |
| `resources/js/components/invitations/InvitationList.vue` | editado | Lápiz y editor en línea (props opcionales `roleOptions` y `teamOptions`). |
| `resources/js/pages/onboarding/Index.vue` | editado | Pasa las opciones de rol y teams. |
| `resources/js/pages/users/Index.vue` | editado | Pasa las opciones de rol y teams. |
| `tests/Feature/InvitationTest.php` | editado | Cambia rol y teams; rol de plataforma y team ajeno dan error; otra empresa recibe 404. |

### 4. Verificaciones

- `php artisan test` completo: **219 pasan**.
- `types:check`, `vp check`, `pint` y `vite build`: OK.
- No se revisó en el navegador.

### 6. Detalle técnico

- Permiso: `Gate::authorize('update', $invitation)` con `InvitationPolicy::update` (`users.create`, invitación
  pendiente y misma empresa).
- Si el usuario es de otra empresa, `CompanyScope` hace que la invitación no se encuentre (404).
- Las opciones se filtran en el cliente por `company_id` según la empresa de la invitación.
