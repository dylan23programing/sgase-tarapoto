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

    public function verCalificaciones(User $user, CursoProgramado $cursoProgramado): bool
    {
        return $this->configurarEvaluacion($user, $cursoProgramado);
    }

    public function registrarCalificaciones(User $user, CursoProgramado $cursoProgramado): bool
    {
        if (! $this->configurarEvaluacion($user, $cursoProgramado)) {
            return false;
        }

        return ! $cursoProgramado->estaCerrado();
    }

    public function cerrarCurso(User $user, CursoProgramado $cursoProgramado): bool
    {
        return $user->esSecretarioAcademico();
    }

    public function solicitarReapertura(User $user, CursoProgramado $cursoProgramado): bool
    {
        return $user->esSecretarioAcademico();
    }

    public function aprobarReapertura(User $user, CursoProgramado $cursoProgramado): bool
    {
        return $user->esAdministrador();
    }

    public function verResultados(User $user, CursoProgramado $cursoProgramado): bool
    {
        return $user->esSecretarioAcademico() || $user->esAdministrador();
    }
}
