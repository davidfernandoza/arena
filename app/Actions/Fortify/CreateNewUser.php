<?php

namespace App\Actions\Fortify;

use App\Concerns\PasswordValidationRules;
use App\Concerns\ProfileValidationRules;
use App\Models\Company;
use App\Models\Role;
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
     * - Registro público: crea la cuenta y una empresa nueva de la que la persona queda
     *   como administradora. La empresa nace con un nombre temporal que se cambia en el
     *   paso 1 del asistente.
     *
     * Paso a paso:
     * - Valida nombre, correo y contraseña.
     * - Crea la empresa con nombre temporal (único) y el asistente en el paso 1.
     * - Crea el usuario en esa empresa (sin verificar: Fortify le manda el correo).
     * - Le asigna el rol de compañía "administrador".
     * - Marca a la persona como dueña de la empresa (solo el dueño ve el asistente).
     *
     * Parámetros:
     * - $input: datos del formulario de registro (full_name, email, password, password_confirmation).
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
     *
     * @param  array<string, string>  $input
     */
    public function create(array $input): User
    {
        Validator::make($input, [
            ...$this->profileRules(),
            'password' => $this->passwordRules(),
        ])->validate();

        return DB::transaction(function () use ($input): User {
            $company = Company::create(['name' => $this->temporaryCompanyName($input['full_name'])]);

            $user = User::create([
                'id_company' => $company->id,
                'full_name' => $input['full_name'],
                'email' => $input['email'],
                'password' => $input['password'],
            ]);

            $user->assignRole(Role::findByName(Config::string('arena.company_admin_role'), 'web'));

            $company->forceFill(['id_owner' => $user->id])->save();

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
