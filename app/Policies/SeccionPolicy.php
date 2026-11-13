<?php

namespace App\Policies;

use App\Models\Seccion;
use App\Models\User;

class SeccionPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->esSecretarioAcademico();
    }

    public function view(User $user, Seccion $seccion): bool
    {
        return $user->esSecretarioAcademico();
    }

    public function create(User $user): bool
    {
        return $user->esSecretarioAcademico();
    }

    public function update(User $user, Seccion $seccion): bool
    {
        return false;
    }

    public function delete(User $user, Seccion $seccion): bool
    {
        return $user->esSecretarioAcademico();
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }

    public function agregarEstudiante(User $user, Seccion $seccion): bool
    {
        return $user->esSecretarioAcademico();
    }

    public function trasladarEstudiante(User $user, Seccion $seccion): bool
    {
        return $user->esSecretarioAcademico();
    }
}
