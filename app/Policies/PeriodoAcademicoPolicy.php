<?php

namespace App\Policies;

use App\Models\PeriodoAcademico;
use App\Models\User;

class PeriodoAcademicoPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->esSecretarioAcademico();
    }

    public function view(User $user, PeriodoAcademico $periodoAcademico): bool
    {
        return $user->esSecretarioAcademico();
    }

    public function create(User $user): bool
    {
        return $user->esSecretarioAcademico();
    }

    public function update(User $user, PeriodoAcademico $periodoAcademico): bool
    {
        return $user->esSecretarioAcademico();
    }

    public function delete(User $user, PeriodoAcademico $periodoAcademico): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }

    public function restore(User $user, PeriodoAcademico $periodoAcademico): bool
    {
        return false;
    }

    public function forceDelete(User $user, PeriodoAcademico $periodoAcademico): bool
    {
        return false;
    }

    public function activar(User $user, PeriodoAcademico $periodoAcademico): bool
    {
        return $user->esSecretarioAcademico();
    }
}
