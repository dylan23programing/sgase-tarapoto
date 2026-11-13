<?php

namespace App\Services\Secciones;

use App\Enums\DenominacionSeccion;
use App\Models\Curso;
use App\Models\CursoProgramado;
use App\Models\PlanCurricular;
use App\Models\Seccion;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CrearSeccionService
{
    /**
     * @param  array<string, mixed>  $datos
     *
     * @throws ValidationException
     */
    public function crear(array $datos): Seccion
    {
        $datos = Validator::make($datos, [
            'periodo_academico_id' => ['required', 'integer', Rule::exists('periodos_academicos', 'id')],
            'programa_estudio_id' => ['nullable', 'integer', Rule::exists('programas_estudio', 'id')],
            'plan_curricular_id' => ['required', 'integer', Rule::exists('planes_curriculares', 'id')],
            'ciclo' => ['required', 'integer', 'between:1,10'],
            'denominacion' => ['required', Rule::enum(DenominacionSeccion::class)],
        ], [
            'periodo_academico_id.required' => 'El periodo académico es obligatorio.',
            'periodo_academico_id.exists' => 'El periodo académico seleccionado no existe.',
            'plan_curricular_id.required' => 'El plan curricular es obligatorio.',
            'plan_curricular_id.exists' => 'El plan curricular seleccionado no existe.',
            'ciclo.required' => 'El ciclo es obligatorio.',
            'ciclo.between' => 'El ciclo debe estar entre I y X.',
            'denominacion.required' => 'La denominación de la sección es obligatoria.',
        ])->validate();

        try {
            return DB::transaction(function () use ($datos): Seccion {
                $plan = PlanCurricular::query()
                    ->whereKey($datos['plan_curricular_id'])
                    ->lockForUpdate()
                    ->firstOrFail();

                if (isset($datos['programa_estudio_id']) && $plan->programa_estudio_id !== (int) $datos['programa_estudio_id']) {
                    throw ValidationException::withMessages([
                        'plan_curricular_id' => 'El plan curricular no pertenece al programa de estudio seleccionado.',
                    ]);
                }

                $cursos = Curso::query()
                    ->where('plan_curricular_id', $plan->getKey())
                    ->where('ciclo', $datos['ciclo'])
                    ->orderBy('id')
                    ->get();

                if ($cursos->isEmpty()) {
                    throw ValidationException::withMessages([
                        'ciclo' => 'El ciclo seleccionado no tiene cursos registrados en el plan curricular.',
                    ]);
                }

                $existentes = Seccion::query()
                    ->where('periodo_academico_id', $datos['periodo_academico_id'])
                    ->where('plan_curricular_id', $plan->getKey())
                    ->where('ciclo', $datos['ciclo'])
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get();

                $denominaciones = $this->resolverDenominaciones(
                    $existentes->pluck('denominacion')->all(),
                    DenominacionSeccion::from($datos['denominacion']),
                );

                $seccion = Seccion::create([
                    'periodo_academico_id' => $datos['periodo_academico_id'],
                    'plan_curricular_id' => $plan->getKey(),
                    'ciclo' => $datos['ciclo'],
                    'denominacion' => $denominaciones['nueva'],
                ]);

                if ($denominaciones['existente'] !== null) {
                    $existentes->first()->forceFill(['denominacion' => $denominaciones['existente']])->save();
                }

                $ahora = now();

                CursoProgramado::query()->insert(
                    $cursos->map(fn (Curso $curso): array => [
                        'seccion_id' => $seccion->getKey(),
                        'curso_id' => $curso->getKey(),
                        'plan_curricular_id' => $plan->getKey(),
                        'docente_id' => null,
                        'fecha_cierre' => null,
                        'created_at' => $ahora,
                        'updated_at' => $ahora,
                    ])->all(),
                );

                return $seccion;
            }, attempts: 3);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages([
                'denominacion' => 'Ya existe una sección con esos datos para el periodo, plan y ciclo seleccionados.',
            ]);
        }
    }

    /**
     * @param  array<int, DenominacionSeccion>  $existentes
     * @return array{nueva: DenominacionSeccion, existente: ?DenominacionSeccion}
     *
     * @throws ValidationException
     */
    private function resolverDenominaciones(array $existentes, DenominacionSeccion $solicitada): array
    {
        if (count($existentes) === 0) {
            return ['nueva' => DenominacionSeccion::Unica, 'existente' => null];
        }

        if (count($existentes) === 1) {
            $letraNueva = in_array($solicitada, [DenominacionSeccion::A, DenominacionSeccion::B], true)
                ? $solicitada
                : DenominacionSeccion::B;

            return [
                'nueva' => $letraNueva,
                'existente' => $letraNueva === DenominacionSeccion::A
                    ? DenominacionSeccion::B
                    : DenominacionSeccion::A,
            ];
        }

        throw ValidationException::withMessages([
            'ciclo' => 'No se pueden crear más de dos grupos para el mismo periodo, plan y ciclo.',
        ]);
    }
}
