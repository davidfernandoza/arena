<?php

namespace App\Actions\Fortify;

use App\Concerns\PasswordValidationRules;
use App\Concerns\ProfileValidationRules;
use App\Models\Company;
use App\Models\Role;
use App\Models\Team;
use App\Models\User;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Laravel\Fortify\Contracts\CreatesNewUsers;

class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules, ProfileValidationRules;

    /**
     * Qué hace (simple):
     * - Registro público: crea la cuenta solo con correo y contraseña, y una empresa nueva
     *   de la que la persona queda como administradora. Nombre, documento y foto se piden
     *   después de verificar el correo (paso "profile" del asistente); la empresa nace
     *   con un nombre temporal que se cambia en el paso "company".
     *
     * Paso a paso:
     * - Valida correo (único) y contraseña (segura y confirmada).
     * - Usa la parte del correo antes de la @ como nombre temporal de la persona.
     * - Crea la empresa con nombre temporal (único) y el asistente en el paso 1.
     * - Crea el usuario en esa empresa (sin verificar: se le envía el código).
     * - Le asigna el rol de compañía "administrador".
     * - Marca a la persona como dueña de la empresa (solo el dueño ve el asistente).
     * - Crea el team por defecto ("Administrativo", config arena.default_team_name) con la
     *   persona como miembro. Ese team no se puede borrar, pero sí renombrar.
     *
     * Parámetros:
     * - $input: datos del formulario de registro (email, password, password_confirmation).
     *
     * Retorna:
     * - User: la cuenta creada (Fortify inicia sesión con ella).
     *
     * Quién llama a este método y para qué:
     * - Fortify (POST /register): registrar una empresa nueva.
     *
     * A quién llama este método y para qué:
     * - temporaryCompanyName(): nombre temporal sin repetir.
     * - Role::findByName(): rol de compañía administrador.
     * - Team::create() y syncPivot(): team por defecto con la persona.
     *
     * @param  array<string, string>  $input
     */
    public function create(array $input): User
    {
        Validator::make($input, [
            'email' => $this->emailRules(),
            'password' => $this->passwordRules(),
        ], [], ['email' => 'correo electrónico', 'password' => 'contraseña'])->validate();

        // Nombre temporal hasta el paso "profile" del asistente.
        $temporaryName = Str::limit(Str::before($input['email'], '@'), 255, '');

        return DB::transaction(function () use ($input, $temporaryName): User {
            $company = Company::create(['name' => $this->temporaryCompanyName($temporaryName)]);

            $user = User::create([
                'id_company' => $company->id,
                'full_name' => $temporaryName,
                'email' => $input['email'],
                'password' => $input['password'],
            ]);

            $user->assignRole(Role::findByName(Config::string('arena.company_admin_role'), 'web'));

            $company->forceFill(['id_owner' => $user->id])->save();

            // Team por defecto ("Administrativo") con quien registra la empresa como miembro.
            // No se puede borrar (TeamPolicy::delete), pero sí renombrar.
            $team = Team::create(['id_company' => $company->id, 'name' => Config::string('arena.default_team_name')]);
            $team->forceFill(['is_default' => true])->save();
            $team->syncPivot($team->users(), [$user->id]);

            return $user;
        });
    }

    /**
     * Qué hace (simple):
     * - Arma el nombre temporal de la empresa ("Empresa de Ana") sin chocar con otro.
     *
     * Paso a paso:
     * - Usa config('arena.temporary_company_name') con el nombre de la persona.
     * - Si ya existe (incluso borrada), le agrega un sufijo aleatorio.
     *
     * Parámetros:
     * - $fullName: nombre de quien se registra.
     *
     * Retorna:
     * - string: nombre libre para la empresa.
     *
     * Quién llama a este método y para qué:
     * - create(): nombre inicial de la empresa.
     *
     * A quién llama este método y para qué:
     * - Company::withTrashed(): revisa nombres usados (la columna es única).
     */
    private function temporaryCompanyName(string $fullName): string
    {
        $base = Str::limit(str_replace(':name', $fullName, Config::string('arena.temporary_company_name')), 240, '');
        $name = $base;

        while (Company::withTrashed()->where('name', $name)->exists()) {
            $name = $base.' '.Str::upper(Str::random(4));
        }

        return $name;
    }
}
