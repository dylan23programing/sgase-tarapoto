<?php

namespace App\Policies;

use App\Models\ProgramaEstudio;
use App\Models\User;

class ProgramaEstudioPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->esSecretarioAcademico();
    }

    public function view(User $user, ProgramaEstudio $programaEstudio): bool
    {
        return $user->esSecretarioAcademico();
    }

    public function create(User $user): bool
    {
        return $user->esSecretarioAcademico();
    }

    public function update(User $user, ProgramaEstudio $programaEstudio): bool
    {
        return $user->esSecretarioAcademico();
    }

    public function delete(User $user, ProgramaEstudio $programaEstudio): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }

    public function restore(User $user, ProgramaEstudio $programaEstudio): bool
    {
        return false;
    }

    public function forceDelete(User $user, ProgramaEstudio $programaEstudio): bool
    {
        return false;
    }
}
