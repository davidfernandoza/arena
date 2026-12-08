<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Datos iniciales (seeders)
    |--------------------------------------------------------------------------
    |
    | Empresa, team y usuario super-administrador que crea DatabaseSeeder. Los datos
    | van fijos aquí (decisión del proyecto). La contraseña inicial es el número de
    | documento: por eso al entrar la primera vez el sistema obliga a cambiarla
    | (users.must_change_password). El seeder nunca vuelve a poner esta contraseña
    | si el usuario ya existe.
    |
    */

    'seed' => [
        'company' => 'Panthera',
        'team' => 'Desarrollo',
        'admin' => [
            'full_name' => 'David Torres',
            'email' => 'david.torres@pantherahub.com',
            'document_type' => 'cc',
            'document_number' => '1093225188',
            'password' => '1093225188',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Roles y permisos (Spatie)
    |--------------------------------------------------------------------------
    |
    | Cada módulo genera los permisos "<modulo>.<accion>". extra_permissions son
    | permisos especiales:
    | - companies.view-all: ver y administrar otras empresas y los roles (los
    |   roles son globales). Sin él, todo queda aislado por empresa.
    | - projects.view-all / tasks.view-all: ver todos los proyectos/tareas de su
    |   propia empresa aunque no esté en el team ni vinculado.
    |
    */

    'permissions' => [
        'modules' => [
            'companies', 'users', 'roles', 'teams', 'projects', 'areas', 'groups',
            'status', 'tasks', 'comments', 'files', 'forms',
        ],
        'actions' => ['view', 'create', 'update', 'delete'],
        'extra_permissions' => ['companies.view-all', 'projects.view-all', 'tasks.view-all', 'activity.view', 'documents.view-all'],
    ],

    /*
    | super_admin_role: puede hacer todo en el sistema (todas las empresas).
    | company_admin_role: administra solo su empresa (todos los permisos menos
    | companies.view-all). Se crea una vez; después sus permisos se editan desde
    | la pantalla Roles. Ninguno de los dos se puede borrar ni renombrar.
    */

    'super_admin_role' => env('ARENA_SUPER_ADMIN_ROLE', 'super-administrador'),

    'company_admin_role' => env('ARENA_COMPANY_ADMIN_ROLE', 'administrador'),

    /*
    | Otros roles de compañía que crea el seeder (plantillas que el administrador de
    | una empresa puede asignar). Se crean una sola vez con estos permisos; después se
    | editan desde la pantalla Roles (solo plataforma) y el seeder no pisa esos cambios.
    | Tampoco se pueden borrar ni renombrar (son roles del sistema).
    | Nunca incluir companies.view-all: es exclusivo de roles de plataforma.
    */

    'company_role_templates' => [
        'product manager' => [
            'teams.view', 'users.view',
            'projects.view', 'projects.create', 'projects.update', 'projects.delete', 'projects.view-all',
            'status.view', 'status.create', 'status.update', 'status.delete',
            'areas.view', 'areas.create', 'areas.update', 'areas.delete',
            'groups.view', 'groups.create', 'groups.update', 'groups.delete',
            'tasks.view', 'tasks.create', 'tasks.update', 'tasks.delete', 'tasks.view-all',
            'comments.view', 'comments.create', 'comments.update', 'comments.delete',
            'files.view', 'files.create', 'files.update', 'files.delete',
            'forms.view', 'forms.create', 'forms.update', 'forms.delete',
            'activity.view',
        ],
        // Persona que trabaja en los proyectos de sus teams: ve el proyecto y su tablero,
        // crea y mueve tareas, comenta y sube archivos. No borra tareas, no administra el
        // proyecto (estados, áreas, grupos), no ve proyectos de otros teams (sin view-all) ni
        // la pantalla Actividad (sin activity.view).
        'usuario' => [
            'projects.view',
            'status.view', 'areas.view', 'groups.view',
            'tasks.view', 'tasks.create', 'tasks.update',
            'comments.view', 'comments.create', 'comments.update',
            'files.view', 'files.create',
            'forms.view',
        ],
        'cliente' => [
            'projects.view', 'tasks.view',
            'comments.view', 'comments.create',
            'files.view', 'files.create',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Listados
    |--------------------------------------------------------------------------
    */

    'per_page' => (int) env('ARENA_PER_PAGE', 15),

    // Cuántos proyectos "más trabajados" (actividad más reciente en sus tareas) muestra el
    // submenú "Proyectos" del menú lateral; el resto, en "Ver todos".
    'nav_projects_limit' => (int) env('ARENA_NAV_PROJECTS_LIMIT', 5),

    /*
    |--------------------------------------------------------------------------
    | Proyectos: valores que se crean junto con cada proyecto nuevo
    |--------------------------------------------------------------------------
    |
    | default_statuses: estados iniciales (en este orden). is_closed = la tarea
    | cuenta como cerrada. default_backlog: área general y su primer grupo.
    |
    */

    'default_statuses' => [
        ['name' => 'Por hacer', 'color' => '#94a3b8', 'is_closed' => false],
        ['name' => 'En progreso', 'color' => '#3b82f6', 'is_closed' => false],
        ['name' => 'Cerrado', 'color' => '#22c55e', 'is_closed' => true],
    ],

    'default_backlog' => [
        'area' => 'Backlog',
        'group' => 'Todas las tareas',
    ],

    'sprint_days_max' => 365,

    // Nombre de cada sprint; :number se cambia por el consecutivo (Sprint 1, Sprint 2...).
    'sprint_name' => env('ARENA_SPRINT_NAME', 'Sprint :number'),

    /*
    | Máximo de tareas que se muestran a la vez en la lista/tablero de un proyecto.
    | Si hay más, la pantalla avisa y pide filtrar.
    */

    'tasks_view_limit' => (int) env('ARENA_TASKS_VIEW_LIMIT', 500),
    // Niveles de subtareas debajo de la tarea principal (subtarea, sub-subtarea, ...).
    'max_subtask_depth' => (int) env('ARENA_MAX_SUBTASK_DEPTH', 3),

    /*
    |--------------------------------------------------------------------------
    | Columnas de la lista de tareas (bloque 0.3)
    |--------------------------------------------------------------------------
    |
    | Orden por defecto. Cada persona puede quitar, poner y reordenar columnas; se
    | guarda en users.preferences["tasks.columns"]. "name" (título) siempre se muestra.
    | La descripción nunca va en la lista.
    |
    */

    // "responsible" = columna "Personas": responsable primero y después los vinculados (solo avatares).
    'task_columns' => [
        'name', 'status', 'priority', 'responsible', 'start_date', 'end_date', 'sprint',
        'hours', 'teams', 'dependencies', 'creator',
    ],

    /*
    |--------------------------------------------------------------------------
    | Archivos
    |--------------------------------------------------------------------------
    |
    | disk: disco PRIVADO de config/filesystems.php ("local" = storage/app/private;
    | en producción puede ser "s3"). Nunca hay URL pública: se descargan por la app.
    | extensions: lo que se puede subir (se valida extensión y tipo real del archivo).
    | SVG y HTML no se permiten porque pueden ejecutar código en el navegador.
    | inline: tipos que se muestran en el navegador; el resto se descarga.
    |
    */

    'files' => [
        'disk' => env('ARENA_FILES_DISK', 'local'),
        'directory' => env('ARENA_FILES_DIRECTORY', 'arena'),
        'max_kb' => (int) env('ARENA_FILES_MAX_KB', 20480),
        'max_per_upload' => (int) env('ARENA_FILES_MAX_PER_UPLOAD', 10),
        'extensions' => [
            'pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'odt', 'ods', 'txt', 'csv',
            'png', 'jpg', 'jpeg', 'gif', 'webp', 'zip', 'md', 'json',
        ],
        'inline' => ['png', 'jpg', 'jpeg', 'gif', 'webp', 'pdf'],
        // Visores en línea (bloque W): tope para leer un archivo en el navegador (texto,
        // Markdown, Word, Excel). Más grande = solo descargar.
        'preview_max_kb' => (int) env('ARENA_FILES_PREVIEW_MAX_KB', 5120),
        // Excel: máximo de filas por hoja que se muestran en el visor.
        'preview_max_rows' => (int) env('ARENA_FILES_PREVIEW_MAX_ROWS', 500),
    ],

    /*
    |--------------------------------------------------------------------------
    | Imágenes de perfil (avatar del usuario y logo de la empresa)
    |--------------------------------------------------------------------------
    |
    | El navegador recorta la imagen en un cuadrado de "size" px antes de subirla.
    | El servidor igual valida tipo real, extensión, tamaño y medidas máximas.
    | Se guardan en el mismo disco privado de "files" y se sirven por la app.
    |
    */

    'images' => [
        'size' => 512,
        'max_kb' => (int) env('ARENA_IMAGES_MAX_KB', 2048),
        'max_dimension' => 2048,
        'extensions' => ['png', 'jpg', 'jpeg', 'webp'],
    ],

    /*
    |--------------------------------------------------------------------------
    | Formularios
    |--------------------------------------------------------------------------
    |
    | form_model_attributes: lista blanca de columnas que un campo "lista de
    | registros" puede mostrar (model = alias del morph map). El seeder valida que
    | la columna exista. Nunca agregar columnas sensibles (password, tokens...).
    | public_throttle: envíos por minuto por IP en formularios públicos.
    |
    */

    'form_model_attributes' => [
        ['model' => 'user', 'attribute' => 'full_name', 'description' => 'Personas de la empresa'],
        ['model' => 'team', 'attribute' => 'name', 'description' => 'Teams de la empresa'],
        ['model' => 'project', 'attribute' => 'name', 'description' => 'Proyectos de la empresa'],
    ],

    'forms_public_throttle' => (int) env('ARENA_FORMS_PUBLIC_THROTTLE', 10),

    /*
    | Inicio (dashboard): días que cuentan como "por vencer" y máximo de tareas listadas.
    */

    /*
    | Errores: máximo de reportes por minuto de una misma excepción (logs/Sentry).
    */

    /*
    | Auditoría (Fase 10): campos que NUNCA se guardan en el historial.
    | Sin limpieza automática: regla del sistema de no borrar datos.
    */

    'activity' => [
        'hidden' => ['password', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes', 'uuid', 'token_hash', 'preferences'],
        // Cuántos registros se muestran en la pestaña Actividad de una tarea.
        'task_limit' => (int) env('ARENA_ACTIVITY_TASK_LIMIT', 50),
    ],

    'errors' => [
        'report_per_minute' => (int) env('ARENA_ERRORS_REPORT_PER_MINUTE', 10),
    ],

    'dashboard' => [
        'due_soon_days' => (int) env('ARENA_DASHBOARD_DUE_SOON_DAYS', 1),
        'tasks_limit' => (int) env('ARENA_DASHBOARD_TASKS_LIMIT', 20),
    ],

    /*
    |--------------------------------------------------------------------------
    | Registro, asistente de empresa e invitaciones
    |--------------------------------------------------------------------------
    |
    | onboarding_steps: pasos del asistente en orden (el pago con Efipay, cuando
    | llegue, será un paso más en esta lista). "profile" y "company" no se pueden
    | saltar. El registro solo pide correo y contraseña: nombre, documento y foto se
    | piden en "profile" (después de verificar el correo). temporary_company_name:
    | nombre con el que nace la empresa al registrarse (:name = parte del correo antes
    | de la @); el paso "company" lo cambia. invitations.expire_days: días que dura un enlace de invitación.
    | invitations.throttle: intentos por minuto por IP al abrir/aceptar invitaciones.
    |
    */

    'onboarding_steps' => ['profile', 'company', 'teams', 'users', 'projects'],

    'temporary_company_name' => 'Empresa de :name',

    // Team que se crea al registrar la empresa (con quien la registra). No se puede borrar.
    'default_team_name' => 'Administrativo',

    /*
    | Códigos de un solo uso que llegan por correo (verificar correo y restablecer
    | contraseña; App\Actions\Auth\OneTimeCode): largo, minutos que duran y cuántos
    | intentos fallidos se permiten antes de pedir uno nuevo.
    */

    'one_time_codes' => [
        'length' => 6,
        'expire_minutes' => (int) env('ARENA_EMAIL_CODE_EXPIRE_MINUTES', 15),
        'max_attempts' => 5,
    ],

    /*
    | Correos: colores de la identidad visual en hex (los clientes de correo no
    | entienden oklch). brand = índigo-500, accent = ámbar-700, brand_soft = índigo-50.
    */

    'mail' => [
        'brand_color' => '#2258e5',
        'brand_dark' => '#000431',
        'brand_soft' => '#ebf6ff',
        'accent_color' => '#c75800',
    ],

    'invitations' => [
        // Código que llega en el correo (letras y números, sin enlaces con token).
        'code_length' => 8,
        'expire_days' => (int) env('ARENA_INVITATIONS_EXPIRE_DAYS', 7),
        'throttle' => (int) env('ARENA_INVITATIONS_THROTTLE', 10),
    ],

    /*
    |--------------------------------------------------------------------------
    | Notificaciones (bloque A)
    |--------------------------------------------------------------------------
    |
    | default_rules: a quién se avisa por cada evento si el proyecto nunca guardó
    | sus propias reglas (valores de App\Enums\NotificationRecipient).
    | default_channels: cómo recibe cada persona cada evento si no lo cambió en
    | Configuración → Notificaciones (app = campanita, mail = correo).
    | due_soon_days: días antes de la fecha de entrega para el aviso "entrega próxima".
    | recent: cuántos avisos muestra la campanita.
    |
    */

    'notifications' => [
        'default_rules' => [
            'task_created' => ['responsible'],
            'task_assigned' => ['responsible'],
            'status_changed' => ['responsible', 'creator', 'watchers'],
            'task_closed' => ['responsible', 'creator', 'watchers'],
            'comment_created' => ['responsible', 'creator', 'watchers'],
            'mentioned' => ['mentioned'],
            'file_attached' => ['responsible', 'watchers'],
            'due_soon' => ['responsible'],
            'overdue' => ['responsible', 'creator'],
            'form_task_created' => ['project_teams'],
            'sprint_closed' => ['project_teams'],
            'sprint_started' => ['project_teams'],
        ],
        'default_channels' => [
            'task_created' => ['app' => true, 'mail' => false],
            'task_assigned' => ['app' => true, 'mail' => true],
            'status_changed' => ['app' => true, 'mail' => false],
            'task_closed' => ['app' => true, 'mail' => false],
            'comment_created' => ['app' => true, 'mail' => false],
            'mentioned' => ['app' => true, 'mail' => true],
            'file_attached' => ['app' => true, 'mail' => false],
            'due_soon' => ['app' => true, 'mail' => true],
            'overdue' => ['app' => true, 'mail' => true],
            'form_task_created' => ['app' => true, 'mail' => false],
            'sprint_closed' => ['app' => true, 'mail' => false],
            'sprint_started' => ['app' => true, 'mail' => false],
            'added_to_team' => ['app' => true, 'mail' => true],
        ],
        'due_soon_days' => (int) env('ARENA_NOTIFICATIONS_DUE_SOON_DAYS', 1),
        'recent' => 10,
    ],

];
