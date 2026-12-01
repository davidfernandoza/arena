<?php

namespace App\Http\Controllers;

use App\Actions\Forms\SubmitForm;
use App\Enums\AttributeType;
use App\Http\Requests\SubmitFormRequest;
use App\Models\Attribute;
use App\Models\Form;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Página para llenar un formulario por su link (/f/{uuid}). Público: sin login.
 * Cerrado: con login y estando en la lista de permitidos.
 */
class PublicFormController extends Controller
{
    /**
     * Qué hace (simple):
     * - Muestra el formulario para llenarlo, con las opciones de cada campo.
     *
     * Paso a paso:
     * - Busca el formulario por uuid sin filtro de empresa.
     * - Si es cerrado y no hay sesión, manda a iniciar sesión (y vuelve aquí después).
     * - Si la persona no puede llenarlo, 403.
     * - Envía campos (el "nombre de la tarea" se ve como un campo normal) y sus opciones.
     *
     * Parámetros:
     * - $request: para saber quién está logueado.
     * - $uuid: código del link.
     *
     * Retorna:
     * - Response (página public/FormFill) o redirección al login.
     *
     * Quién llama a este método y para qué:
     * - Ruta GET /f/{uuid}.
     *
     * A quién llama este método y para qué:
     * - Form::findForFilling(), Form::canBeFilledBy(), ModelAttribute::optionsFor().
     */
    public function show(Request $request, string $uuid): Response|RedirectResponse
    {
        $form = Form::findForFilling($uuid);
        $user = $request->user();

        if (! $form->canBeFilledBy($user instanceof User ? $user : null)) {
            return $user === null ? redirect()->guest(route('login')) : abort(403);
        }

        $form->load(['fields.options', 'fields.modelAttribute']);

        return Inertia::render('public/FormFill', [
            'form' => [
                'uuid' => $form->uuid,
                'name' => $form->name,
                'description' => $form->description,
                'fields' => $form->fields->map(fn (Attribute $field): array => [
                    'id' => $field->id,
                    'name' => $field->name,
                    'description' => $field->description,
                    'type' => $field->type === AttributeType::TaskName ? AttributeType::Text->value : $field->type->value,
                    'is_required' => $field->is_required,
                    'options' => match ($field->type) {
                        AttributeType::Options => $field->options->map(fn ($option): array => ['value' => $option->id, 'label' => $option->name])->all(),
                        AttributeType::ModelAttribute => $field->modelAttribute?->optionsFor($form->id_company) ?? [],
                        default => [],
                    },
                ])->all(),
            ],
            'sent' => (bool) $request->session()->get('form_sent', false),
        ]);
    }

    public function submit(SubmitFormRequest $request, string $uuid, SubmitForm $submitForm): RedirectResponse
    {
        $user = $request->user();
        $files = [];

        foreach ($request->form()->fields->where('type', AttributeType::Bin) as $field) {
            $files[$field->id] = $request->file("answers.{$field->id}", []);
        }

        $submitForm->handle(
            $request->form(),
            Arr::except((array) $request->validated('answers', []), array_keys($files)),
            $files,
            $user instanceof User ? $user : null,
        );

        return redirect()->route('forms.fill', $uuid)->with('form_sent', true);
    }
}
