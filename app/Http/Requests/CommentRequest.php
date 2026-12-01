<?php

namespace App\Http\Requests;

use App\Models\Comment;
use App\Models\Task;
use App\Support\FileRules;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Crear y editar comentarios de una tarea.
 * - Las respuestas son de un solo nivel: no se responde a una respuesta.
 * - Solo se puede mencionar a personas que pueden ver la tarea.
 */
class CommentRequest extends FormRequest
{
    public function authorize(): bool
    {
        $comment = $this->comment();

        return $comment !== null
            ? (bool) $this->user()?->can('update', $comment)
            : (bool) $this->user()?->can('create', [Comment::class, $this->task()]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'comment' => ['required', 'string', 'max:10000'],
            'id_comment_response' => $this->comment() !== null
                ? ['prohibited']
                : ['nullable', 'integer', Rule::exists(Comment::class, 'id')->where('id_task', $this->task()->id)->withoutTrashed()],
            'mentions' => ['array'],
            'mentions.*' => ['integer', 'distinct'],
            ...($this->user()?->can('files.create') ? FileRules::many() : ['files' => ['prohibited']]),
        ];
    }

    /**
     * Qué hace (simple):
     * - Revisa dos reglas que dependen de la base de datos: respuestas de un solo nivel y
     *   menciones solo a quien ve la tarea.
     *
     * Paso a paso:
     * - Si responde a un comentario que ya es respuesta → error.
     * - Si alguna mención no está en Task::visibleUsers() → error.
     *
     * Parámetros:
     * - Ninguno.
     *
     * Retorna:
     * - array<callable>: validaciones extra.
     *
     * Quién llama a este método y para qué:
     * - FormRequest, automáticamente.
     *
     * A quién llama este método y para qué:
     * - Comment::query() y Task::visibleUsers().
     *
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($this->filled('id_comment_response')
                    && Comment::query()->whereKey($this->integer('id_comment_response'))->whereNotNull('id_comment_response')->exists()) {
                    $validator->errors()->add('id_comment_response', 'Solo se puede responder a un comentario principal.');
                }

                $mentions = array_map('intval', (array) $this->input('mentions', []));

                if ($mentions !== []) {
                    $allowed = $this->task()->visibleUsers()->whereIn('users.id', $mentions)->count();

                    if ($allowed !== count(array_unique($mentions))) {
                        $validator->errors()->add('mentions', 'Solo puedes mencionar a personas que pueden ver esta tarea.');
                    }
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['comment' => 'comentario', 'id_comment_response' => 'respuesta', 'mentions' => 'menciones', 'files' => 'archivos', 'files.*' => 'archivo'];
    }

    public function task(): Task
    {
        $task = $this->route('task');

        abort_unless($task instanceof Task, 404);

        return $task;
    }

    private function comment(): ?Comment
    {
        $comment = $this->route('comment');

        return $comment instanceof Comment ? $comment : null;
    }
}
