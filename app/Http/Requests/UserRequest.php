<?php

namespace App\Http\Requests;

use App\Concerns\DocumentValidationRules;
use App\Concerns\PasswordValidationRules;
use App\Http\Requests\Concerns\AuthorizesCreateOrUpdate;
use App\Http\Requests\Concerns\ResolvesCompany;
use App\Models\Role;
use App\Models\Team;
use App\Models\User;
use App\Rules\SameCompany;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Crear y editar usuarios desde la administración.
 * - La contraseña inicial la escribe el admin (reglas de Fortify); al editar es opcional.
 * - Documento (tipo + número) obligatorio y sin repetir. La contraseña inicial SÍ puede
 *   ser el documento: así la persona queda obligada a cambiarla al entrar.
 * - Solo un usuario de plataforma asigna roles que incluyen companies.view-all.
 * - Los teams deben ser de la misma empresa del usuario.
 * - No se puede quitar el rol super-administrador al último usuario que lo tiene.
 */
class UserRequest extends FormRequest
{
    use AuthorizesCreateOrUpdate, DocumentValidationRules, PasswordValidationRules, ResolvesCompany;

    protected function prepareForValidation(): void
    {
        if (config('fortify.lowercase_usernames') && is_string($this->input('email'))) {
            $this->merge(['email' => Str::lower($this->input('email'))]);
        }
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $user = $this->editedUser();

        $password = $this->passwordRules();
        if ($user !== null) {
            $password[0] = 'nullable';
        }

        return [
            'id_company' => $this->companyRules(),
            'full_name' => ['required', 'string', 'max:255'],
            ...$this->documentRules($this->input('document_type'), $user?->id),
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique(User::class)->ignore($user?->id)],
            'password' => $password,
            'roles' => ['array'],
            'roles.*' => [
                'integer', 'distinct',
                // Bloque K: globales + los de la empresa del usuario; una empresa nunca asigna roles de plataforma.
                Rule::in(Role::query()->availableTo($this->companyId())
                    ->unless($this->actor()->isPlatformUser(), fn ($query) => $query->company())
                    ->pluck('id')->all()),
            ],
            'teams' => ['array'],
            'teams.*' => ['integer', 'distinct', SameCompany::exists(Team::class, $this->companyId())],
        ];
    }

    /**
     * Qué hace (simple):
     * - Revisa que no se le quite el rol super-administrador al último usuario que lo tiene
     *   (si no, nadie podría administrar el sistema).
     *
     * Paso a paso:
     * - Solo aplica al editar un usuario que hoy tiene el rol super-administrador.
     * - Si los roles nuevos no lo incluyen y es el único con ese rol, agrega un error.
     *
     * Parámetros:
     * - Ninguno.
     *
     * Retorna:
     * - array: validaciones extra que Laravel corre después de las reglas.
     *
     * Quién llama a este método y para qué:
     * - FormRequest, automáticamente, después de rules().
     *
     * A quién llama este método y para qué:
     * - User::hasRole() y User::role(): saber quién tiene el rol super-administrador.
     *
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $user = $this->editedUser();
                $admin = Role::query()->where('name', Config::string('arena.super_admin_role'))->first();

                if ($user === null || $admin === null || ! $user->hasRole($admin)) {
                    return;
                }

                $keepsAdmin = in_array($admin->id, array_map('intval', (array) $this->input('roles', [])), true);

                if (! $keepsAdmin && User::role($admin)->count() === 1) {
                    $validator->errors()->add('roles', 'No puedes quitar el rol super-administrador al último usuario que lo tiene.');
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'id_company' => 'empresa',
            'full_name' => 'nombre completo',
            ...$this->documentAttributes(),
            'email' => 'correo electrónico',
            'password' => 'contraseña',
            'roles' => 'roles',
            'roles.*' => 'rol',
            'teams' => 'teams',
            'teams.*' => 'team',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['roles.*.in' => 'Solo un super-administrador puede asignar este rol.'];
    }

    protected function currentCompanyId(): ?int
    {
        return $this->editedUser()?->id_company;
    }

    /**
     * Usuario que se está editando (null al crear).
     */
    private function editedUser(): ?User
    {
        $user = $this->route('user');

        return $user instanceof User ? $user : null;
    }

    protected function authorizedModel(): string
    {
        return User::class;
    }
}
