<?php

namespace App\Http\Requests\Concerns;

use App\Models\Company;
use App\Models\User;
use Illuminate\Validation\Rule;

/**
 * Para Form Requests de registros que pertenecen a una empresa (teams, usuarios,
 * proyectos, formularios). Decide a qué empresa va el registro y valida que solo un
 * usuario de plataforma pueda elegir otra empresa.
 */
trait ResolvesCompany
{
    /**
     * Qué hace (simple):
     * - Regla para el campo id_company: solo un usuario de plataforma puede enviarlo.
     *
     * Paso a paso:
     * - Si el usuario es de plataforma: opcional, debe existir y no estar borrada.
     * - Si no: el campo está prohibido (se usa su propia empresa).
     *
     * Parámetros:
     * - Ninguno.
     *
     * Retorna:
     * - array: reglas de validación para id_company.
     *
     * Quién llama a este método y para qué:
     * - rules() de TeamRequest y UserRequest (y siguientes fases).
     *
     * A quién llama este método y para qué:
     * - actor(): usuario que hace la petición.
     * - Rule::exists(): valida la empresa.
     *
     * @return array<int, mixed>
     */
    protected function companyRules(): array
    {
        return $this->actor()->isPlatformUser()
            ? ['sometimes', 'integer', Rule::exists(Company::class, 'id')->withoutTrashed()]
            : ['prohibited'];
    }

    /**
     * Qué hace (simple):
     * - Devuelve la empresa a la que pertenece (o pertenecerá) el registro.
     *
     * Paso a paso:
     * - Si un usuario de plataforma envió id_company, usa ese.
     * - Si se está editando, usa la empresa del registro actual.
     * - Si no, usa la empresa del usuario logueado.
     *
     * Parámetros:
     * - Ninguno (lee el registro actual con currentCompanyId()).
     *
     * Retorna:
     * - int: id de la empresa.
     *
     * Quién llama a este método y para qué:
     * - rules(): validar que los vínculos (miembros, teams) sean de esa empresa.
     * - Controladores: guardar id_company.
     *
     * A quién llama este método y para qué:
     * - currentCompanyId(): empresa del registro que se edita (lo define cada request).
     */
    public function companyId(): int
    {
        if ($this->actor()->isPlatformUser() && $this->filled('id_company')) {
            return $this->integer('id_company');
        }

        return $this->currentCompanyId() ?? $this->actor()->id_company;
    }

    /**
     * Empresa del registro que se está editando, o null si se está creando.
     */
    abstract protected function currentCompanyId(): ?int;

    /**
     * Usuario logueado que hace la petición.
     */
    protected function actor(): User
    {
        $user = $this->user();

        abort_unless($user instanceof User, 401);

        return $user;
    }
}
