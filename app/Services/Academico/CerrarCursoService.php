<?php

namespace App\Services\Academico;

use App\Models\CalificacionCriterio;
use App\Models\CursoProgramado;
use App\Models\PadronSeccion;
use App\Models\ResultadoCurso;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class CerrarCursoService
{
    public function cerrar(CursoProgramado $curso, User $usuario): CursoProgramado
    {
        return DB::transaction(function () use ($curso, $usuario): CursoProgramado {
            $curso = CursoProgramado::query()->whereKey($curso->getKey())->lockForUpdate()->firstOrFail();

            Gate::forUser($usuario)->authorize('cerrarCurso', $curso);

            if ($curso->competencias()->doesntExist()) {
                throw ValidationException::withMessages(['configuracion' => 'El curso no tiene configuración de evaluación.']);
            }

            $padron = PadronSeccion::query()->where('seccion_id', $curso->seccion_id)->get();

            $criterios = $curso->competencias()->with('criterios')->get()->pluck('criterios')->flatten();
            $calificaciones = CalificacionCriterio::query()
                ->whereIn('padron_seccion_id', $padron->pluck('id'))
                ->whereIn('criterio_evaluacion_id', $criterios->pluck('id'))
                ->get()
                ->keyBy(fn ($c) => $c->padron_seccion_id.'-'.$c->criterio_evaluacion_id);

            foreach ($padron as $estudiante) {
                foreach ($criterios as $criterio) {
                    $registro = $calificaciones->get($estudiante->getKey().'-'.$criterio->getKey());
                    if ($registro === null || $registro->nivel === null) {
                        throw ValidationException::withMessages([
                            'pendiente' => 'Falta calificar a '.$estudiante->estudiante?->nombreCompleto().' en el criterio '.$criterio->posicion.' de la competencia '.$criterio->competencia->posicion.'.',
                        ]);
                    }
                }
            }

            ResultadoCurso::query()->where('curso_programado_id', $curso->getKey())->delete();

            $calculador = app(CalcularCalificacionesService::class);

            foreach ($padron as $estudiante) {
                $niveles = [];
                foreach ($criterios as $criterio) {
                    $registro = $calificaciones->get($estudiante->getKey().'-'.$criterio->getKey());
                    $niveles[$criterio->getKey()] = $registro->nivel;
                }
                $resultado = $calculador->calcular($curso, $niveles);
                ResultadoCurso::query()->create([
                    'curso_programado_id' => $curso->getKey(),
                    'padron_seccion_id' => $estudiante->getKey(),
                    'nivel_final' => $resultado['nivel_final'],
                    'nota' => $resultado['nota'],
                ]);
            }

            $curso->forceFill([
                'fecha_cierre' => now(),
                'cerrado_por' => $usuario->getKey(),
                'creditos_cierre' => $curso->curso->creditos,
            ])->save();

            return $curso->fresh();
        }, attempts: 3);
    }
}
