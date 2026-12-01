<?php

namespace App\Http\Requests\Concerns;

use App\Models\Project;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Autoriza (antes de validar) crear/editar algo que vive dentro de un proyecto
 * (estado, área, grupo) con su Policy: Gate::allows('create', [Status::class, $project]).
 */
trait AuthorizesProjectChild
{
    public function authorize(): bool
    {
        $project = $this->project();
        $record = $this->route(Str::camel(class_basename($this->authorizedModel())));

        return (bool) $this->user()?->can($record instanceof Model ? 'update' : 'create', [$this->authorizedModel(), $project]);
    }

    /**
     * Proyecto de la ruta /projects/{project}/...
     */
    public function project(): Project
    {
        $project = $this->route('project');

        abort_unless($project instanceof Project, 404);

        return $project;
    }

    /**
     * @return class-string<Model>
     */
    abstract protected function authorizedModel(): string;
}
