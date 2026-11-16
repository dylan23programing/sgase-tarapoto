<?php

namespace Database\Factories;

use App\Models\Competencia;
use App\Models\CriterioEvaluacion;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CriterioEvaluacion>
 */
class CriterioEvaluacionFactory extends Factory
{
    protected $model = CriterioEvaluacion::class;

    public function definition(): array
    {
        return [
            'competencia_id' => Competencia::factory(),
            'posicion' => 1,
        ];
    }
}
