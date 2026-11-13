<?php

namespace App\Policies;

use App\Models\Docente;
use App\Models\User;

class DocentePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->esSecretarioAcademico();
    }

    public function view(User $user, Docente $docente): bool
    {
        return $user->esSecretarioAcademico();
    }

    public function create(User $user): bool
    {
        return $user->esSecretarioAcademico();
    }

    public function update(User $user, Docente $docente): bool
    {
        return $user->esSecretarioAcademico();
    }

    public function delete(User $user, Docente $docente): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
