<?php

namespace App\Http\Controllers;

use App\Actions\Forms\DuplicateForm;
use App\Enums\AttributeType;
use App\Enums\FormType;
use App\Http\Requests\FormSettingsRequest;
use App\Http\Resources\FormResource;
use App\Models\Form;
use App\Models\ModelAttribute;
use App\Models\User;
use App\Support\SelectOptions;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Constructor de formularios: listado, configuración (destino, tipo, permitidos) y
 * página del constructor con sus campos.
 */
class FormController extends Controller
{
    public function index(Request $request, #[CurrentUser] User $actor): Response
    {
        Gate::authorize('viewAny', Form::class);

        $forms = Form::query()
            ->with('company:id,name')
            ->search($request->string('search')->toString(), ['name'])
            ->latest('id')
            ->paginate(Config::integer('arena.per_page'))
            ->withQueryString();

        return Inertia::render('forms/Index', [
            'forms' => FormResource::collection($forms),
            ...$this->settingsOptions($actor),
        ]);
    }

    public function store(FormSettingsRequest $request): RedirectResponse
    {
        $form = DB::transaction(function () use ($request): Form {
            $form = Form::create($request->attributesForForm());
            $form->syncPivot($form->users(), $this->allowedUsers($request));

            return $form;
        });

        return $this->redirectWithSuccess(route('forms.show', $form), 'Formulario creado. Ahora agrega sus campos.');
    }

    /**
     * Qué hace (simple):
     * - Muestra el constructor: configuración del formulario, sus campos y el link para
     *   compartir.
     *
     * Paso a paso:
     * - Revisa FormPolicy::view.
     * - Carga campos con opciones y usuarios permitidos.
     * - Envía opciones para editar configuración y para crear campos.
     * - Envía "preview": los campos tal como los ve quien llena (vista previa, bloque G).
     *
     * Parámetros:
     * - $form: formulario de la ruta.
     * - $actor: usuario logueado.
     *
     * Retorna:
     * - Response: página forms/Show.
     *
     * Quién llama a este método y para qué:
     * - Ruta GET /forms/{form}.
     *
     * A quién llama este método y para qué:
     * - settingsOptions(), AttributeType::options(), ModelAttribute, Form::fillFields().
     */
    public function show(Form $form, #[CurrentUser] User $actor): Response
    {
        Gate::authorize('view', $form);

        $form->load(['fields.options', 'users:id']);

        return Inertia::render('forms/Show', [
            'form' => new FormResource($form),
            'preview' => fn () => $form->fillFields(),
            ...$this->settingsOptions($actor),
            'fieldTypes' => fn () => array_values(array_filter(
                AttributeType::options(),
                fn (array $option): bool => $form->type === FormType::Closed || $option['value'] !== AttributeType::ModelAttribute->value,
            )),
            'modelAttributes' => fn () => ModelAttribute::query()->orderBy('id')->get()
                ->map(fn (ModelAttribute $item): array => ['value' => $item->id, 'label' => (string) $item->description])->all(),
        ]);
    }

    public function update(FormSettingsRequest $request, Form $form): RedirectResponse
    {
        DB::transaction(function () use ($request, $form): void {
            $form->update($request->attributesForForm());
            $form->syncPivot($form->users(), $this->allowedUsers($request));
        });

        return $this->backWithSuccess('Formulario actualizado.');
    }

    /**
     * Qué hace (simple):
     * - Crea una copia del formulario y abre su constructor (bloque G).
     *
     * Paso a paso:
     * - Revisa que pueda ver el original (FormPolicy::view) y crear (FormPolicy::create).
     * - Copia con DuplicateForm y redirige a la copia.
     *
     * Parámetros:
     * - $form: formulario original.
     * - $duplicateForm: acción que hace la copia.
     *
     * Retorna:
     * - RedirectResponse: al constructor de la copia, con mensaje.
     *
     * Quién llama a este método y para qué:
     * - Ruta POST /forms/{form}/duplicate (botón "Duplicar").
     *
     * A quién llama este método y para qué:
     * - DuplicateForm::handle().
     */
    public function duplicate(Form $form, DuplicateForm $duplicateForm): RedirectResponse
    {
        Gate::authorize('view', $form);
        Gate::authorize('create', Form::class);

        $copy = $duplicateForm->handle($form);

        return $this->redirectWithSuccess(route('forms.show', $copy), 'Formulario duplicado. Esta es la copia; tiene su propio link.');
    }

    /**
     * Qué hace (simple):
     * - Abre o cierra la recepción de respuestas sin borrar el formulario (bloque G).
     *   Cerrado, el link muestra un aviso y no deja enviar.
     *
     * Paso a paso:
     * - Revisa FormPolicy::update.
     * - Guarda is_accepting_responses según "accepting" (true/false).
     *
     * Parámetros:
     * - $request: "accepting".
     * - $form: formulario de la ruta.
     *
     * Retorna:
     * - RedirectResponse: vuelve atrás con mensaje.
     *
     * Quién llama a este método y para qué:
     * - Ruta PATCH /forms/{form}/responses (botón "Cerrar/Abrir recepción").
     *
     * A quién llama este método y para qué:
     * - Form::update() (queda en la actividad por RecordsActivity).
     */
    public function toggleResponses(Request $request, Form $form): RedirectResponse
    {
        Gate::authorize('update', $form);

        $accepting = $request->boolean('accepting');
        $form->update(['is_accepting_responses' => $accepting]);

        return $this->backWithSuccess($accepting ? 'El formulario vuelve a recibir respuestas.' : 'El formulario ya no recibe respuestas.');
    }

    public function destroy(Form $form): RedirectResponse
    {
        Gate::authorize('delete', $form);

        $form->delete();

        return $this->redirectWithSuccess(route('forms.index'), 'Formulario eliminado.');
    }

    /**
     * Opciones del formulario de configuración (empresas, grupos, estados, usuarios, tipos).
     *
     * @return array<string, mixed>
     */
    private function settingsOptions(User $actor): array
    {
        return [
            'companyOptions' => fn () => SelectOptions::companies($actor),
            'groupOptions' => fn () => SelectOptions::groups(),
            'statusOptions' => fn () => SelectOptions::statuses(),
            'userOptions' => fn () => SelectOptions::users($actor),
            'formTypes' => fn () => FormType::options(),
        ];
    }

    /**
     * Usuarios permitidos: solo cuentan si el formulario es cerrado.
     *
     * @return array<int, int>
     */
    private function allowedUsers(FormSettingsRequest $request): array
    {
        return $request->input('type') === FormType::Closed->value
            ? array_map('intval', $request->validated('users', []))
            : [];
    }
}
