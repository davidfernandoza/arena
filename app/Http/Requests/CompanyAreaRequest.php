<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\ResolvesCompany;
use App\Models\Area;
use App\Models\Team;
use App\Models\User;
use App\Rules\SameCompany;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Crear y editar un área de documentos de la EMPRESA (bloque W): nombre, descripción,
 * "Visible para toda la empresa" y los teams/personas con acceso (de la misma empresa).
 */
class CompanyAreaRequest extends FormRequest
{
    use ResolvesCompany;

    /**
     * Qué hace (simple):
     * - Deja crear/editar áreas de la empresa solo a quien administra sus documentos.
     *
     * Paso a paso:
     * - Exige documents.view-all y areas.create (crear) o areas.update (editar).
     * - Al editar: el área debe ser de empresa y de una empresa a la que pueda entrar;
     *   si no, 404 (no se revela que existe).
     *
     * Parámetros:
     * - Ninguno.
     *
     * Retorna:
     * - bool.
     *
     * Quién llama a este método y para qué:
     * - Laravel, antes de validar.
     *
     * A quién llama este método y para qué:
     * - area(), User::can(), User::canAccessCompany().
     */
    public function authorize(): bool
    {
        $user = $this->actor();
        $area = $this->area();

        if ($area !== null) {
            abort_unless($area->isCompanyArea() && $user->canAccessCompany((int) $area->id_company), 404);
        }

        return $user->can('documents.view-all') && $user->can($area === null ? 'areas.create' : 'areas.update');
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'id_company' => $this->companyRules(),
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'is_company_wide' => ['boolean'],
            'teams' => ['array'],
            'teams.*' => ['integer', 'distinct', SameCompany::exists(Team::class, $this->companyId())],
            'users' => ['array'],
            'users.*' => ['integer', 'distinct', SameCompany::exists(User::class, $this->companyId())],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'id_company' => 'empresa', 'name' => 'nombre', 'description' => 'descripción',
            'is_company_wide' => 'visible para toda la empresa', 'teams.*' => 'team', 'users.*' => 'persona',
        ];
    }

    /**
     * Área de la ruta (al editar) o null (al crear).
     */
    public function area(): ?Area
    {
        $area = $this->route('area');

        return $area instanceof Area ? $area : null;
    }

    protected function currentCompanyId(): ?int
    {
        return $this->area()?->id_company;
    }
}
