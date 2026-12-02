<?php

namespace Database\Factories;

use App\Models\CalificacionCriterio;
use App\Models\CriterioEvaluacion;
use App\Models\PadronSeccion;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CalificacionCriterio>
 */
class CalificacionCriterioFactory extends Factory
{
    protected $model = CalificacionCriterio::class;

    public function definition(): array
    {
        return [
            'padron_seccion_id' => PadronSeccion::factory(),
            'criterio_evaluacion_id' => CriterioEvaluacion::factory(),
            'nivel' => 'D',
            'ultimo_cambio_por' => User::factory(),
            'ultimo_cambio_at' => now(),
        ];
    }
}
