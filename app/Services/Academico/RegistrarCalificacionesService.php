<?php

namespace App\Services\Academico;

use App\Models\CalificacionCriterio;
use App\Models\CriterioEvaluacion;
use App\Models\CursoProgramado;
use App\Models\PadronSeccion;
use App\Models\PeriodoAcademico;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class RegistrarCalificacionesService
{
    /**
     * @param  array<int, array{padron_id: int, criterio_id: int, nivel: string|null}>  $celdas
     */
    public function registrar(CursoProgramado $curso, array $celdas, User $usuario): void
    {
        DB::transaction(function () use ($curso, $celdas, $usuario): void {
            $curso = CursoProgramado::query()->whereKey($curso->getKey())->lockForUpdate()->firstOrFail();

            Gate::forUser($usuario)->authorize('registrarCalificaciones', $curso);

            if ($curso->estaCerrado()) {
                throw ValidationException::withMessages(['curso' => 'El curso está cerrado.']);
            }

            if ($curso->competencias()->doesntExist()) {
                throw ValidationException::withMessages(['configuracion' => 'El curso no tiene configuración de evaluación.']);
            }

            $periodo = PeriodoAcademico::query()->whereKey($curso->seccion->periodo_academico_id)->lockForUpdate()->firstOrFail();
            if (! $periodo->activo) {
                throw ValidationException::withMessages(['periodo' => 'El periodo académico no está activo.']);
            }

            $nivelesValidos = ['PI', 'I', 'P', 'L', 'D', null];

            foreach ($celdas as $celda) {
                $nivel = $celda['nivel'] ?? null;
                if (! in_array($nivel, $nivelesValidos, true)) {
                    throw ValidationException::withMessages(['nivel' => 'Nivel no válido.']);
                }

                $padron = PadronSeccion::query()->whereKey($celda['padron_id'])->lockForUpdate()->firstOrFail();
                if ($padron->seccion_id !== $curso->seccion_id) {
                    throw ValidationException::withMessages(['padron' => 'El estudiante no pertenece a la sección.']);
                }

                $criterio = CriterioEvaluacion::query()->findOrFail($celda['criterio_id']);
                if ($criterio->competencia->curso_programado_id !== $curso->getKey()) {
                    throw ValidationException::withMessages(['criterio' => 'El criterio no pertenece a la configuración del curso.']);
                }

                $registro = CalificacionCriterio::query()->firstOrNew([
                    'padron_seccion_id' => $padron->getKey(),
                    'criterio_evaluacion_id' => $criterio->getKey(),
                ]);

                $registro->nivel = $nivel;
                $registro->ultimo_cambio_por = $usuario->getKey();
                $registro->ultimo_cambio_at = now();
                $registro->save();

                if ($nivel !== null && $padron->fecha_primera_calificacion === null) {
                    $padron->forceFill(['fecha_primera_calificacion' => now()])->save();
                    $curso->forceFill(['primera_calificacion_at' => $curso->primera_calificacion_at ?? now()])->save();
                }
            }
        }, attempts: 3);
    }
}
