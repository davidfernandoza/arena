<?php

namespace App\Http\Controllers;

use App\Enums\AreaType;
use App\Http\Requests\GroupRequest;
use App\Models\Group;
use App\Models\Project;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * Grupos de un proyecto y sus dependencias (rutas /projects/{project}/groups).
 */
class GroupController extends Controller
{
    public function store(GroupRequest $request, Project $project): RedirectResponse
    {
        $group = DB::transaction(function () use ($request): Group {
            $group = Group::create($request->safe()->only(['id_area', 'name', 'description']));
            $group->syncPivot($group->outGroups(), $request->validated('out_groups', []));

            return $group;
        });

        // En Documentos los grupos de un área tipo "document" se llaman subcarpetas.
        return $this->backWithSuccess($group->area?->type === AreaType::Document ? 'Subcarpeta creada.' : 'Grupo creado.');
    }

    public function update(GroupRequest $request, Project $project, Group $group): RedirectResponse
    {
        DB::transaction(function () use ($request, $group): void {
            $group->update($request->safe()->only(['name', 'description']));
            $group->syncPivot($group->outGroups(), $request->validated('out_groups', []));
        });

        return $this->backWithSuccess('Grupo actualizado.');
    }

    public function destroy(Project $project, Group $group): RedirectResponse
    {
        Gate::authorize('delete', [Group::class, $project]);

        $group->delete();

        return $this->backWithSuccess('Grupo eliminado.');
    }
}
