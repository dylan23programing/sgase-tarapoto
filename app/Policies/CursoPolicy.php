<?php

namespace App\Policies;

use App\Models\Curso;
use App\Models\User;

class CursoPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->esSecretarioAcademico();
    }

    public function view(User $user, Curso $curso): bool
    {
        return $user->esSecretarioAcademico();
    }

    public function create(User $user): bool
    {
        return $user->esSecretarioAcademico();
    }

    public function update(User $user, Curso $curso): bool
    {
        return $user->esSecretarioAcademico();
    }

    public function delete(User $user, Curso $curso): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }

    public function restore(User $user, Curso $curso): bool
    {
        return false;
    }

    public function forceDelete(User $user, Curso $curso): bool
    {
        return false;
    }
}
