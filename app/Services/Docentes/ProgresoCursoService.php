<?php

namespace App\Services\Docentes;

use App\Models\CalificacionCriterio;
use App\Models\CursoProgramado;
use App\Models\PadronSeccion;
use Illuminate\Support\Collection;

class ProgresoCursoService
{
    /**
     * @return array{padron: Collection, criterios: Collection, completos: int, porcentaje: int, estado: string}
     */
    public function calcular(CursoProgramado $curso): array
    {
        $padron = PadronSeccion::query()->where('seccion_id', $curso->seccion_id)->get();
        $criterios = $curso->competencias->pluck('criterios')->flatten();
        $calificaciones = CalificacionCriterio::query()
            ->whereIn('padron_seccion_id', $padron->pluck('id'))
            ->whereIn('criterio_evaluacion_id', $criterios->pluck('id'))
            ->whereNotNull('nivel')
            ->get()
            ->groupBy('padron_seccion_id');

        $hayCalificaciones = $calificaciones->isNotEmpty();

        $completos = 0;
        foreach ($padron as $estudiante) {
            $niveles = $calificaciones->get($estudiante->getKey(), collect());
            if ($criterios->isNotEmpty() && $niveles->count() >= $criterios->count()) {
                $completos++;
            }
        }

        $porcentaje = $padron->count() > 0 ? (int) round(($completos / $padron->count()) * 100) : 0;

        if ($curso->estaCerrado()) {
            $estado = 'Cerrado';
        } elseif (! $hayCalificaciones) {
            $estado = 'Sin iniciar';
        } elseif ($porcentaje >= 100) {
            $estado = 'Completo';
        } else {
            $estado = 'En progreso';
        }

        return [
            'padron' => $padron,
            'criterios' => $criterios,
            'completos' => $completos,
            'porcentaje' => $porcentaje,
            'estado' => $estado,
        ];
    }
}
