<?php

namespace App\Services\Academico;

use App\Models\CalificacionCriterio;
use App\Models\Competencia;
use App\Models\CriterioEvaluacion;
use App\Models\CursoProgramado;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class ConfigurarEvaluacionService
{
    /**
     * @param  array<string, mixed>  $datos
     *
     * @throws ValidationException
     */
    public function configurar(CursoProgramado $curso, array $datos, User $usuario): CursoProgramado
    {
        return $this->ejecutar($curso, $datos, $usuario);
    }

    /**
     * @param  array<string, mixed>  $datos
     *
     * @throws ValidationException
     */
    private function ejecutar(CursoProgramado $curso, array $datos, User $usuario): CursoProgramado
    {
        $normalizados = $this->normalizar($datos);

        return DB::transaction(function () use ($curso, $normalizados, $usuario): CursoProgramado {
            $curso = CursoProgramado::query()
                ->whereKey($curso->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            Gate::forUser($usuario)->authorize('configurarEvaluacion', $curso);

            if ($curso->tieneCalificacionesVigentes()) {
                throw ValidationException::withMessages([
                    'configuracion' => 'La configuración ya no puede modificarse porque existe una calificación registrada.',
                ]);
            }

            $cantidadCompetencias = $normalizados['competencias'];
            $cantidadesCriterios = $normalizados['criterios'];

            $competenciasExistentes = $curso->competencias()->get()->keyBy('posicion');

            foreach (range(1, $cantidadCompetencias) as $posicionCompetencia) {
                $cantidadCriterios = $cantidadesCriterios[$posicionCompetencia - 1];

                $competencia = $competenciasExistentes->get($posicionCompetencia);

                if ($competencia === null) {
                    $competencia = Competencia::query()->create([
                        'curso_programado_id' => $curso->getKey(),
                        'posicion' => $posicionCompetencia,
                    ]);
                    $competenciasExistentes->put($posicionCompetencia, $competencia);
                }

                $criteriosExistentes = $competencia->criterios()->get()->keyBy('posicion');

                foreach (range(1, $cantidadCriterios) as $posicionCriterio) {
                    if (! $criteriosExistentes->has($posicionCriterio)) {
                        CriterioEvaluacion::query()->create([
                            'competencia_id' => $competencia->getKey(),
                            'posicion' => $posicionCriterio,
                        ]);
                    }
                }

                $criteriosARetirar = $competencia->criterios()
                    ->where('posicion', '>', $cantidadCriterios)
                    ->pluck('id');

                if ($criteriosARetirar->isNotEmpty()
                    && CalificacionCriterio::query()->whereIn('criterio_evaluacion_id', $criteriosARetirar)->whereNotNull('nivel')->exists()) {
                    throw ValidationException::withMessages([
                        'configuracion' => 'No se puede retirar un criterio con calificaciones registradas.',
                    ]);
                }

                if ($criteriosARetirar->isNotEmpty()) {
                    CalificacionCriterio::query()->whereIn('criterio_evaluacion_id', $criteriosARetirar)->whereNull('nivel')->delete();
                }

                $competencia->criterios()
                    ->where('posicion', '>', $cantidadCriterios)
                    ->delete();
            }

            $competenciasARetirar = $curso->competencias()
                ->where('posicion', '>', $cantidadCompetencias)
                ->with('criterios')
                ->get();

            $criteriosDeCompetenciasRetiradas = $competenciasARetirar->pluck('criterios.*.id')->flatten();

            if ($criteriosDeCompetenciasRetiradas->isNotEmpty()
                && CalificacionCriterio::query()->whereIn('criterio_evaluacion_id', $criteriosDeCompetenciasRetiradas)->whereNotNull('nivel')->exists()) {
                throw ValidationException::withMessages([
                    'configuracion' => 'No se puede retirar una competencia con calificaciones registradas.',
                ]);
            }

            if ($criteriosDeCompetenciasRetiradas->isNotEmpty()) {
                CalificacionCriterio::query()->whereIn('criterio_evaluacion_id', $criteriosDeCompetenciasRetiradas)->whereNull('nivel')->delete();
            }

            $curso->competencias()
                ->where('posicion', '>', $cantidadCompetencias)
                ->delete();

            return $curso->fresh(['competencias.criterios']);
        }, attempts: 3);
    }

    /**
     * @param  array<string, mixed>  $datos
     * @return array{competencias: int, criterios: array<int, int>}
     *
     * @throws ValidationException
     */
    private function normalizar(array $datos): array
    {
        $competencias = $datos['competencias'] ?? null;
        $criterios = $datos['criterios'] ?? null;

        $validator = Validator::make([
            'competencias' => $competencias,
            'criterios' => $criterios,
        ], [
            'competencias' => ['required', 'integer', 'between:1,3'],
            'criterios' => ['required', 'array', 'size:'.$competencias],
            'criterios.*' => ['required', 'integer', 'between:1,3'],
        ], [
            'competencias.required' => 'La cantidad de competencias es obligatoria.',
            'competencias.between' => 'Debe configurar entre 1 y 3 competencias.',
            'criterios.required' => 'La cantidad de criterios es obligatoria.',
            'criterios.size' => 'Debe indicar una cantidad de criterios por cada competencia configurada.',
            'criterios.*.between' => 'Cada competencia debe tener entre 1 y 3 criterios.',
        ]);

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        $validados = $validator->validated();

        return [
            'competencias' => (int) $validados['competencias'],
            'criterios' => array_values(array_map('intval', $validados['criterios'])),
        ];
    }
}
