<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Datos iniciales (seeders)
    |--------------------------------------------------------------------------
    |
    | Empresa, team y usuario administrador que crea DatabaseSeeder. Las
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
    | permisos especiales, ej: companies.view-all permite ver datos de otras
    | empresas (por defecto los datos están aislados por empresa).
    |
    */

    'permissions' => [
        'modules' => [
            'companies', 'users', 'roles', 'teams', 'projects', 'areas', 'groups',
            'status', 'tasks', 'comments', 'files', 'forms',
        ],
        'actions' => ['view', 'create', 'update', 'delete'],
        'extra_permissions' => ['companies.view-all'],
    ],

    'admin_role' => 'administrador',

];
