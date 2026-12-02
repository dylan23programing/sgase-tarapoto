<?php

namespace App\Policies;

use App\Models\PadronSeccion;
use App\Models\User;

class PadronSeccionPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->esSecretarioAcademico();
    }

    public function view(User $user, PadronSeccion $padronSeccion): bool
    {
        return $user->esSecretarioAcademico();
    }

    public function create(User $user): bool
    {
        return $user->esSecretarioAcademico();
    }

    public function delete(User $user, PadronSeccion $padronSeccion): bool
    {
        return $user->esSecretarioAcademico();
    }
}
