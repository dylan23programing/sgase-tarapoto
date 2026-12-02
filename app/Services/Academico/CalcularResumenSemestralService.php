<?php

namespace App\Services\Academico;

use App\Models\CursoProgramado;
use App\Models\PadronSeccion;
use App\Models\Seccion;

class CalcularResumenSemestralService
{
    /**
     * @return array{pendiente: bool, estudiantes: array<int, array<string, mixed>>}
     */
    public function calcular(Seccion $seccion): array
    {
        $cursos = CursoProgramado::query()
            ->where('seccion_id', $seccion->getKey())
            ->with(['resultados', 'curso'])
            ->get();

        foreach ($cursos as $curso) {
            if ($curso->fecha_cierre === null) {
                return ['pendiente' => true, 'estudiantes' => []];
            }
            if ($curso->resultados->isEmpty()) {
                return ['pendiente' => true, 'estudiantes' => []];
            }
        }

        $padron = PadronSeccion::query()
            ->where('seccion_id', $seccion->getKey())
            ->with('estudiante')
            ->get()
            ->sortBy(fn ($p) => $p->estudiante?->nombreCompleto() ?? '')
            ->values();

        $estudiantes = [];

        foreach ($padron as $p) {
            $puntajeSemestral = 0;
            $creditosSemestre = 0;
            $creditosAprobados = 0;
            $cursosDetalle = [];

            foreach ($cursos as $curso) {
                $resultado = $curso->resultados->firstWhere('padron_seccion_id', $p->getKey());
                if ($resultado === null) {
                    return ['pendiente' => true, 'estudiantes' => []];
                }
                $creditos = $curso->creditos_cierre ?? $curso->curso->creditos;
                $puntaje = $resultado->nota * $creditos;
                $puntajeSemestral += $puntaje;
                $creditosSemestre += $creditos;
                if ($resultado->nota >= 11) {
                    $creditosAprobados += $creditos;
                }
                $cursosDetalle[] = [
                    'curso' => $curso->curso->nombre,
                    'nivel_final' => $resultado->nivel_final,
                    'nota' => $resultado->nota,
                    'puntaje' => $puntaje,
                    'creditos' => $creditos,
                ];
            }

            $promedio = $creditosSemestre > 0 ? round($puntajeSemestral / $creditosSemestre, 3) : 0.0;
            $porcentaje = $creditosSemestre > 0 ? ($creditosAprobados / $creditosSemestre) * 100 : 0.0;

            if ($porcentaje >= 100) {
                $condicion = 'Promovido';
            } elseif ($porcentaje > 75) {
                $condicion = 'Recuperación';
            } else {
                $condicion = 'Repitencia';
            }

            $estudiantes[] = [
                'padron_id' => $p->getKey(),
                'estudiante' => $p->estudiante?->nombreCompleto(),
                'cursos' => $cursosDetalle,
                'puntaje_semestral' => $puntajeSemestral,
                'creditos_semestre' => $creditosSemestre,
                'promedio' => $promedio,
                'porcentaje_aprobados' => $porcentaje,
                'condicion' => $condicion,
            ];
        }

        return ['pendiente' => false, 'estudiantes' => $estudiantes];
    }
}
