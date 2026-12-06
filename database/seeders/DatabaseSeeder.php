<?php

namespace Database\Seeders;

use App\Models\Company;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use RuntimeException;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Qué hace (simple):
     * - Crea los datos iniciales: permisos, empresa Panthera, team Desarrollo y el
     *   usuario super-administrador con todos los permisos. Toca credenciales (contraseña).
     *
     * Paso a paso:
     * - Corre RolesAndPermissionsSeeder para tener permisos y roles.
     * - Valida que SEED_ADMIN_EMAIL y SEED_ADMIN_PASSWORD existan en el .env.
     * - Crea (o reutiliza) la empresa y su team.
     * - Crea (o actualiza) el usuario super-administrador con email verificado.
     * - Mete al usuario en el team y le asigna el rol super-administrador.
     *
     * Parámetros:
     * - Ninguno (lee config('arena.seed'), que viene del .env).
     *
     * Retorna:
     * - void: guarda los registros en la base de datos.
     *
     * Quién llama a este método y para qué:
     * - php artisan db:seed / migrate --seed: deja el sistema listo para entrar.
     *
     * A quién llama este método y para qué:
     * - RolesAndPermissionsSeeder::run(): crea permisos y rol.
     * - Company::firstOrCreate() / User::updateOrCreate(): crea sin duplicar.
     * - User::teams()->syncWithoutDetaching(): lo agrega al team sin quitar otros.
     * - User::syncRoles(): le asigna el rol super-administrador.
     */
    public function run(): void
    {
        $this->call([RolesAndPermissionsSeeder::class, ModelAttributesSeeder::class]);

        $seed = config('arena.seed');

        if (blank($seed['admin']['email']) || blank($seed['admin']['password'])) {
            throw new RuntimeException('Define SEED_ADMIN_EMAIL y SEED_ADMIN_PASSWORD en el .env antes de correr los seeders.');
        }

        $company = Company::firstOrCreate(['name' => $seed['company']]);

        // La empresa del seeder no pasa por el asistente de registro.
        if ($company->onboarded_at === null) {
            $company->forceFill(['onboarded_at' => now()])->save();
        }

        $team = $company->teams()->firstOrCreate(['name' => $seed['team']]);

        $admin = User::updateOrCreate(
            ['email' => $seed['admin']['email']],
            [
                'id_company' => $company->id,
                'full_name' => $seed['admin']['full_name'],
                'password' => $seed['admin']['password'],
                'email_verified_at' => now(),
            ],
        );

        $admin->teams()->syncWithoutDetaching([$team->id]);
        $admin->syncRoles([config('arena.super_admin_role')]);
    }
}
