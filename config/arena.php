<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Datos iniciales (seeders)
    |--------------------------------------------------------------------------
    |
    | Empresa, team y usuario super-administrador que crea DatabaseSeeder. Las
    | credenciales vienen del .env para no guardarlas en el repositorio.
    |
    */

    'seed' => [
        'company' => env('SEED_COMPANY_NAME', 'Panthera'),
        'team' => env('SEED_TEAM_NAME', 'Desarrollo'),
        'admin' => [
            'full_name' => env('SEED_ADMIN_NAME', 'David Torres'),
            'email' => env('SEED_ADMIN_EMAIL'),
            'password' => env('SEED_ADMIN_PASSWORD'),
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
        'extra_permissions' => ['companies.view-all', 'projects.view-all', 'tasks.view-all', 'activity.view'],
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
    |--------------------------------------------------------------------------
    | Listados
    |--------------------------------------------------------------------------
    */

    'per_page' => (int) env('ARENA_PER_PAGE', 15),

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
            'png', 'jpg', 'jpeg', 'gif', 'webp', 'zip',
        ],
        'inline' => ['png', 'jpg', 'jpeg', 'gif', 'webp', 'pdf'],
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
        'hidden' => ['password', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes', 'uuid'],
        // Cuántos registros se muestran en la pestaña Actividad de una tarea.
        'task_limit' => (int) env('ARENA_ACTIVITY_TASK_LIMIT', 50),
    ],

    'errors' => [
        'report_per_minute' => (int) env('ARENA_ERRORS_REPORT_PER_MINUTE', 10),
    ],

    'dashboard' => [
        'due_soon_days' => (int) env('ARENA_DASHBOARD_DUE_SOON_DAYS', 7),
        'tasks_limit' => (int) env('ARENA_DASHBOARD_TASKS_LIMIT', 20),
    ],

];
