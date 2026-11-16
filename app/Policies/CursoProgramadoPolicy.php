<?php

namespace App\Policies;

use App\Models\CursoProgramado;
use App\Models\User;

class CursoProgramadoPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->esSecretarioAcademico();
    }

    public function view(User $user, CursoProgramado $cursoProgramado): bool
    {
        return $user->esSecretarioAcademico();
    }

    public function asignarDocente(User $user, CursoProgramado $cursoProgramado): bool
    {
        return $user->esSecretarioAcademico();
    }

    public function configurarEvaluacion(User $user, CursoProgramado $cursoProgramado): bool
    {
        if (! $user->esDocente()) {
            return false;
        }

        $docente = $user->docente;

        if ($docente === null) {
            return false;
        }

        return $cursoProgramado->docente_id === $docente->getKey();
    }
}
