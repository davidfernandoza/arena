<?php

namespace App\Actions\Forms;

use App\Actions\Files\StoreFiles;
use App\Actions\Tasks\CreateTask;
use App\Enums\AttributeType;
use App\Enums\NotificationEvent;
use App\Enums\TaskPriority;
use App\Models\Form;
use App\Models\Response;
use App\Models\Status;
use App\Models\Task;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

class SubmitForm
{
    public function __construct(
        private CreateTask $createTask,
        private StoreFiles $storeFiles,
    ) {}

    /**
     * Qué hace (simple):
     * - Convierte un formulario enviado en una tarea con sus respuestas.
     *
     * Paso a paso:
     * - Abre una transacción y bloquea el formulario para sumar su consecutivo sin choques.
     * - Arma el nombre: "<base>:<respuesta del campo nombre-de-tarea><n°>" (sin ese campo:
     *   "<base>:<n°>").
     * - Crea la tarea con CreateTask en el grupo y estado del formulario, resueltos aquí sin
     *   filtros de empresa (sirve para invitados o usuarios de otra empresa).
     * - Creador: solo si quien llena es de la misma empresa (si no, el vínculo le daría
     *   acceso a la tarea).
     * - Guarda una respuesta por campo; los archivos se adjuntan a su respuesta.
     *
     * Parámetros:
     * - $form: formulario (ya autorizado para quien llena).
     * - $answers: respuestas validadas por id de campo (sin archivos).
     * - $uploads: archivos por id de campo (campos tipo archivo).
     * - $user: quien llena, o null si es invitado.
     *
     * Retorna:
     * - Task: la tarea creada.
     *
     * Quién llama a este método y para qué:
     * - PublicFormController::submit().
     *
     * A quién llama este método y para qué:
     * - CreateTask::handle(), Response::create(), StoreFiles::handle().
     *
     * @param  array<int|string, mixed>  $answers
     * @param  array<int|string, array<int, UploadedFile>>  $uploads
     */
    public function handle(Form $form, array $answers, array $uploads, ?User $user): Task
    {
        return DB::transaction(function () use ($form, $answers, $uploads, $user): Task {
            $form = Form::withoutGlobalScopes()->with(['fields.options', 'fields.modelAttribute'])->lockForUpdate()->findOrFail($form->id);
            $form->increment('task_counter');

            $creator = $user !== null && $user->id_company === $form->id_company ? $user : null;

            $task = $this->createTask->handle(
                $form->project(),
                Status::query()->findOrFail($form->id_status),
                ['name' => $this->taskName($form, $answers), 'priority' => TaskPriority::Normal->value],
                ['groups' => [$form->id_group]],
                $creator,
                NotificationEvent::FormTaskCreated,
            );

            foreach ($form->fields as $field) {
                $value = $answers[$field->id] ?? null;
                $files = $uploads[$field->id] ?? [];

                if (($value === null || $value === '') && $files === []) {
                    continue;
                }

                $response = Response::create([
                    'id_task' => $task->id,
                    'id_attribute' => $field->id,
                    'id_user' => $user?->id,
                    'id_option' => $field->type === AttributeType::Options ? (int) $value : null,
                    'response' => in_array($field->type, [AttributeType::Options, AttributeType::Bin], true) ? null : (string) $value,
                ]);

                if ($files !== []) {
                    $this->storeFiles->handle($response, $files);
                }
            }

            return $task;
        });
    }

    /**
     * Nombre de la tarea: "<base>:<respuesta task_name><consecutivo>" (decisión P10).
     *
     * @param  array<int|string, mixed>  $answers
     */
    private function taskName(Form $form, array $answers): string
    {
        $field = $form->fields->first(fn ($field): bool => $field->type === AttributeType::TaskName);
        $part = $field !== null ? trim((string) ($answers[$field->id] ?? '')) : '';

        return "{$form->task_name_base}:{$part}{$form->task_counter}";
    }
}
