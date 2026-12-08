<?php

namespace App\Http\Requests;

use App\Models\Comment;
use App\Models\Task;
use App\Support\FileRules;
use App\Support\RichText;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Crear y editar comentarios de una tarea.
 * - Las respuestas son de un solo nivel: no se responde a una respuesta.
 * - Solo se puede mencionar a personas que pueden ver la tarea.
 * - El texto llega con formato (HTML del editor); se guarda limpio (cleanComment()).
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
            // La columna es TEXT (64 KB): 20.000 caracteres alcanzan con el HTML del formato.
            'comment' => ['required', 'string', 'max:20000'],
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

                // Formato sin texto (ej. "<p></p>") cuenta como vacío.
                if ($this->filled('comment') && trim(strip_tags((string) $this->cleanComment())) === '') {
                    $validator->errors()->add('comment', 'Escribe un comentario.');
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

    /**
     * Qué hace (simple):
     * - Devuelve el comentario como HTML seguro para guardar. Toca seguridad (evita XSS).
     *
     * Paso a paso:
     * - Pasa el texto por RichText::fromStored(): si llega texto plano lo convierte en
     *   párrafos; si llega HTML lo limpia con la lista blanca. Sin imágenes.
     *
     * Parámetros:
     * - Ninguno (usa el campo "comment").
     *
     * Retorna:
     * - string|null: HTML limpio, o null si queda vacío.
     *
     * Quién llama a este método y para qué:
     * - after() (revisar que no quede vacío) y CommentController::store()/update() (guardar).
     *
     * A quién llama este método y para qué:
     * - RichText::fromStored().
     */
    public function cleanComment(): ?string
    {
        return RichText::fromStored($this->string('comment')->toString());
    }
}
