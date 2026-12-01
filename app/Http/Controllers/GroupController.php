<?php

namespace App\Http\Controllers;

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
        DB::transaction(function () use ($request): void {
            $group = Group::create($request->safe()->only(['id_area', 'name', 'description']));
            $group->syncPivot($group->outGroups(), $request->validated('out_groups', []));
        });

        return $this->backWithSuccess('Grupo creado.');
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
