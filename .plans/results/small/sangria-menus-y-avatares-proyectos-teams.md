# Sangría real en menús, jerarquía en Documentos y avatar de proyectos y teams

## 0. Prompt inicial

> "pero no se ve la identacion por ejemplo en el menu pricipal el titulo de plataforma esta corrido a la derecha y los
> botones del menu estan a la izquierda, hay que arreglar eso, dentro del menu de documentos donde dice todos los
> documentos que dice de la empresa y proyectos estan al mismo nivel, hay que arreglar eso, quiero tambien que cada
> proyecto tenga un avatar o foto de perfil de proyecto igual los equipos"

Cambio pequeño, sin plan previo. Corrige `menus-alineados.md`: allí se interpretó al revés (se movió el título en vez
de indentar los botones).

## 1. Qué se pidió, qué se hizo y por qué

1. **Menú lateral:** "Plataforma" vuelve a la izquierda y los botones quedan indentados debajo de él. El submenú de
   proyectos va un nivel más adentro. Con el menú colapsado (solo íconos), no hay sangría.
2. **Documentos:**
   - "Todos los documentos" es la raíz.
   - "De la empresa" y "Proyectos" están indentados debajo, con una línea guía.
   - Las áreas y los proyectos están indentados debajo de su sección.
   - Las carpetas van un nivel más adentro.
3. **Avatar de proyectos y teams:** cada proyecto y cada team puede tener una imagen opcional, recortada en cuadrado,
   igual que el logo de la empresa. Sin imagen se muestra un ícono por defecto: carpeta para proyectos y personas para teams.
   - Dónde se elige: al crear un proyecto, al editarlo (Configuración del proyecto) y al crear o editar un team.
     El campo de imagen va arriba del nombre.
   - Dónde se ve: listado de proyectos, encabezado de la configuración del proyecto, listado de teams y submenú
     "Proyectos" del menú lateral.
4. **Regla en `AGENTS.md`:** se reescribió la sección de menús ("jerarquía con sangría: título a la izquierda, hijos indentados").

## 2. Archivos

| Archivo | Estado | Propósito |
|---|---|---|
| `resources/js/components/NavMain.vue` | editado | Título sin sangría; `SidebarMenu pl-3` (0 colapsado); miniaturas en el submenú. |
| `resources/js/pages/documents/Company.vue` | editado | Contenedor `ml-3 border-l pl-2` bajo "Todos los documentos"; `ml-3` en áreas y proyectos. |
| `AGENTS.md` | editado | Regla de jerarquía con sangría. |
| `database/migrations/2026_12_06_200000_add_avatar_to_projects_and_teams_tables.php` | creado | `projects.id_avatar_file` y `teams.id_avatar_file` (FK a files, nullOnDelete). |
| `app/Models/Concerns/HasAvatar.php` | creado | `avatarUrl()` → ruta `{tabla}.avatar` con `?v=` del archivo. |
| `app/Models/Project.php`, `Team.php` | editado | Usan `HasAvatar`. |
| `app/Http/Controllers/ProfileImageController.php` | editado | `projectAvatar()` y `teamAvatar()` (solo su empresa o plataforma). |
| `routes/web.php` | editado | `projects.avatar` y `teams.avatar`. |
| `app/Http/Requests/ProjectRequest.php`, `TeamRequest.php` | editado | `FileRules::image('avatar')`. |
| `app/Http/Controllers/ProjectController.php`, `TeamController.php` | editado | `ReplaceImage` al crear y editar (con `remove_avatar`). |
| `app/Http/Resources/ProjectResource.php`, `TeamResource.php` | editado | `avatar`. |
| `app/Http/Middleware/HandleInertiaRequests.php` | editado | `navProjects[].avatar`. |
| `resources/js/components/common/EntityAvatar.vue` | creado | Miniatura cuadrada: imagen o ícono por defecto (prop `size`). |
| `resources/js/components/common/ImageCropField.vue` | editado | Prop `icon` para el ícono por defecto. |
| `resources/js/pages/projects/Index.vue`, `projects/Show.vue`, `teams/Index.vue` | editado | Campo de imagen y avatar en listas y encabezado. |
| `resources/js/types/*.ts`, `composables/useMainNavigation.ts` | editado | `avatar` en `ProjectRow`, `TeamRow`, `NavSubItem` y `navProjects`. |
| `tests/Feature/ProfileImageTest.php`, `DashboardTest.php` | editado | Avatares (guardar, quitar, ver solo en la empresa); submenú con `avatar`. |

## 3. Comportamiento relevante

- Las imágenes se guardan en el disco privado y se sirven por la app, igual que la foto de perfil y el logo.
  Otra empresa recibe 404.
- "Quitar" la imagen manda `remove_avatar=1`. Si se guarda sin tocar la imagen, se conserva la que había.

## 4. Pruebas y verificaciones

- `php artisan migrate` aplicado en la BD local.
- `php artisan test` en ProfileImage, ProjectManagement, TeamManagement, Dashboard y Onboarding: **40 pasan**
  (tras ajustar el test del submenú).
- `npm run types:check`: OK. `vp check` en los archivos de frontend tocados: OK. `pint`: OK.
- No se revisó en el navegador.

## 5. Pendientes, limitaciones y riesgos

- Otras pantallas que muestran proyectos o teams como texto (tableros, selects, badges) siguen sin miniatura.
  Se pueden agregar con `EntityAvatar` si se quiere.
- La imagen del proyecto la puede pedir cualquiera de la empresa que tenga la URL, aunque no vea el proyecto
  (misma regla que la foto de perfil de los usuarios). No expone el contenido del proyecto.

## 6. Detalle técnico (para agentes)

- `HasAvatar::avatarUrl()` arma `route($this->getTable().'.avatar', [Str::singular($table) => id, 'v' => fileId])`.
- `EntityAvatar` usa la prop `size` en vez de `class` para el tamaño: con un `size-8` fijo en el componente, la clase del
  padre no siempre ganaría (Vue no hace tailwind-merge).
- En `projects/Show.vue` el `Heading` usa `class="mb-0!"`: `Heading` trae `mb-8` fijo.

## Cambio posterior: miniatura junto a todos los nombres + submenú a tareas

- **Prompts:**
  - "donde estan los nombres de los proyectos y los de los teams se debe de ver al lado de este la imagen del avatar"
  - "en el submenu de proyectos debe de llevar siempre a tareas"
- **Qué se hizo:**
  - Nuevo componente `resources/js/components/common/EntityName.vue` (miniatura + nombre, `kind` = project | team).
    Se usa en todos los lugares donde se muestra el nombre de un proyecto o team:
    - Inicio: proyecto de cada tarea y de cada sprint.
    - Tareas: nombre del proyecto en la barra lateral y columna "Teams" de la lista.
    - Proyectos: columna "Teams" del listado, etiquetas de teams en la configuración, líderes por team (`TeamLeaders`).
    - Usuarios: columna "Teams".
    - Invitaciones pendientes: sus teams.
    - Documentos: proyectos del árbol.
    - Asistente: listas de teams y de proyectos.
  - `MultiSelect` tiene la prop nueva `avatar-kind`. Todos los selectores de teams (usuarios, invitar, proyecto
    crear/editar, asistente, Documentos, crear/editar tarea) muestran la miniatura en las opciones, en las etiquetas
    elegidas y en el resumen.
  - Backend: `HasAvatar::toAvatarRef()` (`id`, `name`, `avatar`). Se usa en `BuildDashboard`, `UserResource`,
    `InvitationResource` (los teams ahora son objetos, ya no textos), `ProjectResource->teams`, `CompanyDocumentController`
    y `OnboardingController`. `SelectOptions::teams()` agrega `avatar`. Las consultas cargan `id_avatar_file`.
  - Tipo nuevo `AvatarRef` en `resources/js/types/models.ts`.
  - El submenú "Proyectos" del menú lateral ahora lleva a las **tareas** de cada proyecto (`TaskController.index`),
    no a su configuración.
- **Pruebas:** `php artisan test` en Dashboard, UserManagement, Invitation, Onboarding, ProjectManagement,
  TeamManagement, CompanyDocument, ProfileImage y TaskManagement: **72 pasan, 487 aserciones**.
  `types:check` OK. `vp check` en 56 archivos OK.
- **No incluido (con motivo):**
  - Los `<select>` nativos (copiar configuración de proyecto, filtro de proyecto en Notificaciones, grupo en Formularios)
    no pueden mostrar imágenes dentro de sus opciones.
  - Los títulos de pestaña (`<Head>`) y los breadcrumbs son solo texto.
  - Notificaciones y Actividad guardan el nombre como texto (foto del momento) y no tienen el avatar del proyecto o team.
