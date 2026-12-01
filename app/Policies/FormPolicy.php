<?php

namespace App\Policies;

use App\Models\Form;
use App\Models\User;

/**
 * Constructor de formularios: permiso de Spatie + misma empresa (o plataforma).
 * Llenar un formulario no pasa por aquí (lo decide Form::canBeFilledBy()).
 */
class FormPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('forms.view');
    }

    public function view(User $user, Form $form): bool
    {
        return $user->can('forms.view') && $user->canAccessCompany($form->id_company);
    }

    public function create(User $user): bool
    {
        return $user->can('forms.create');
    }

    public function update(User $user, Form $form): bool
    {
        return $user->can('forms.update') && $user->canAccessCompany($form->id_company);
    }

    public function delete(User $user, Form $form): bool
    {
        return $user->can('forms.delete') && $user->canAccessCompany($form->id_company);
    }
}
