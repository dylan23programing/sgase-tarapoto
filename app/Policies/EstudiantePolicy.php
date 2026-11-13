<?php

namespace App\Policies;

use App\Models\Estudiante;
use App\Models\User;

class EstudiantePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->esSecretarioAcademico();
    }

    public function view(User $user, Estudiante $estudiante): bool
    {
        return $user->esSecretarioAcademico();
    }

    public function create(User $user): bool
    {
        return $user->esSecretarioAcademico();
    }

    public function update(User $user, Estudiante $estudiante): bool
    {
        return $user->esSecretarioAcademico();
    }

    public function delete(User $user, Estudiante $estudiante): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
