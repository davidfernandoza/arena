<?php

namespace App\Http\Controllers;

use App\Http\Requests\FormFieldRequest;
use App\Models\Attribute;
use App\Models\Form;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * Campos de un formulario (rutas /forms/{form}/fields).
 */
class FormFieldController extends Controller
{
    public function store(FormFieldRequest $request, Form $form): RedirectResponse
    {
        DB::transaction(function () use ($request, $form): void {
            $field = $form->fields()->create($request->safe()->except('options'));
            $this->syncOptions($field, $request);
        });

        return $this->backWithSuccess('Campo agregado.');
    }

    public function update(FormFieldRequest $request, Form $form, Attribute $field): RedirectResponse
    {
        DB::transaction(function () use ($request, $field): void {
            $field->update([...$request->safe()->except('options'), 'id_model_attribute' => $request->validated('id_model_attribute')]);
            $this->syncOptions($field, $request);
        });

        return $this->backWithSuccess('Campo actualizado.');
    }

    public function destroy(Form $form, Attribute $field): RedirectResponse
    {
        Gate::authorize('update', $form);

        $field->delete();

        return $this->backWithSuccess('Campo eliminado.');
    }

    /**
     * Qué hace (simple):
     * - Deja las opciones del campo igual a las enviadas: edita las que existen, crea las
     *   nuevas y borra (soft delete) las que se quitaron. Si el campo ya no es de
     *   opciones, borra todas.
     *
     * Paso a paso:
     * - Toma las opciones enviadas (id opcional + nombre).
     * - Soft delete de las que no vienen.
     * - Actualiza las que traen id del mismo campo; crea las demás.
     *
     * Parámetros:
     * - $field: campo guardado.
     * - $request: opciones validadas.
     *
     * Retorna:
     * - void.
     *
     * Quién llama a este método y para qué:
     * - store() y update().
     *
     * A quién llama este método y para qué:
     * - Attribute::options().
     */
    private function syncOptions(Attribute $field, FormFieldRequest $request): void
    {
        /** @var array<int, array{id?: int|null, name: string}> $options */
        $options = $request->validated('options', []);
        $keep = array_values(array_filter(array_map(fn (array $option): int => (int) ($option['id'] ?? 0), $options)));

        $field->options()->whereNotIn('id', $keep)->delete();

        foreach ($options as $option) {
            $existing = isset($option['id']) ? $field->options()->find($option['id']) : null;

            $existing !== null
                ? $existing->update(['name' => $option['name']])
                : $field->options()->create(['name' => $option['name']]);
        }
    }
}
