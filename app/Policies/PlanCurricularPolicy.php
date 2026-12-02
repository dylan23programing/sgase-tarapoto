<?php

namespace App\Policies;

use App\Models\PlanCurricular;
use App\Models\User;

class PlanCurricularPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->esSecretarioAcademico();
    }

    public function view(User $user, PlanCurricular $planCurricular): bool
    {
        return $user->esSecretarioAcademico();
    }

    public function create(User $user): bool
    {
        return $user->esSecretarioAcademico();
    }

    public function update(User $user, PlanCurricular $planCurricular): bool
    {
        return $user->esSecretarioAcademico();
    }

    public function delete(User $user, PlanCurricular $planCurricular): bool
    {
        return $user->esSecretarioAcademico()
            && ! $planCurricular->cursos()->exists()
            && ! $planCurricular->secciones()->exists();
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }

    public function restore(User $user, PlanCurricular $planCurricular): bool
    {
        return false;
    }

    public function forceDelete(User $user, PlanCurricular $planCurricular): bool
    {
        return false;
    }

    public function marcarVigente(User $user, PlanCurricular $planCurricular): bool
    {
        return $user->esSecretarioAcademico();
    }
}
