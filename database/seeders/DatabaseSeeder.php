<?php

namespace Database\Seeders;

use App\Models\Company;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Qué hace (simple):
     * - Crea los datos iniciales: permisos, empresa Panthera, team Desarrollo y el
     *   usuario super-administrador con todos los permisos. Toca credenciales (contraseña).
     *
     * Paso a paso:
     * - Corre RolesAndPermissionsSeeder y ModelAttributesSeeder.
     * - Crea (o reutiliza) la empresa y su team.
     * - Busca el super-administrador por correo; si no existe lo crea con la contraseña
     *   inicial (igual al documento). Si ya existe NO le cambia la contraseña.
     * - Actualiza empresa, nombre y documento; deja el correo verificado.
     * - Calcula must_change_password a mano: WithoutModelEvents apaga el evento
     *   "saving" del modelo User que normalmente lo calcula.
     * - Mete al usuario en el team y le asigna el rol super-administrador.
     *
     * Parámetros:
     * - Ninguno (lee config('arena.seed')).
     *
     * Retorna:
     * - void: guarda los registros en la base de datos.
     *
     * Quién llama a este método y para qué:
     * - php artisan db:seed / migrate --seed: deja el sistema listo para entrar.
     *
     * A quién llama este método y para qué:
     * - RolesAndPermissionsSeeder::run(): crea permisos y roles.
     * - Company::firstOrCreate() / User::firstOrNew(): crea sin duplicar.
     * - Hash::check(): saber si la contraseña sigue siendo el documento.
     * - User::teams()->syncWithoutDetaching(): lo agrega al team sin quitar otros.
     * - User::syncRoles(): le asigna el rol super-administrador.
     */
    public function run(): void
    {
        $this->call([RolesAndPermissionsSeeder::class, ModelAttributesSeeder::class]);

        $seed = config('arena.seed');

        $company = Company::firstOrCreate(['name' => $seed['company']]);

        // La empresa del seeder no pasa por el asistente de registro.
        if ($company->onboarded_at === null) {
            $company->forceFill(['onboarded_at' => now()])->save();
        }

        $team = $company->teams()->firstOrCreate(['name' => $seed['team']]);

        $admin = User::withTrashed()->firstOrNew(['email' => $seed['admin']['email']]);

        if (! $admin->exists) {
            $admin->password = $seed['admin']['password'];
        }

        $admin->fill([
            'id_company' => $company->id,
            'full_name' => $seed['admin']['full_name'],
            'document_type' => $seed['admin']['document_type'],
            'document_number' => $seed['admin']['document_number'],
        ]);
        $admin->email_verified_at ??= now();
        $admin->deleted_at = null;
        $admin->must_change_password = Hash::check($admin->document_number, $admin->password);
        $admin->save();

        $admin->teams()->syncWithoutDetaching([$team->id]);
        $admin->syncRoles([config('arena.super_admin_role')]);
    }
}
