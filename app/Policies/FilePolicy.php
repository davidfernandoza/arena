<?php

namespace App\Policies;

use App\Models\File;
use App\Models\User;

/**
 * Archivos: permiso de Spatie + ver al menos a uno de sus dueños.
 */
class FilePolicy
{
    public function view(User $user, File $file): bool
    {
        return $user->can('files.view') && $file->isVisibleTo($user);
    }

    public function delete(User $user, File $file): bool
    {
        return $user->can('files.delete') && $file->isVisibleTo($user);
    }
}
