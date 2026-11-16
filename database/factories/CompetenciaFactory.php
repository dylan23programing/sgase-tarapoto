<?php

namespace Database\Factories;

use App\Models\Competencia;
use App\Models\CursoProgramado;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Competencia>
 */
class CompetenciaFactory extends Factory
{
    protected $model = Competencia::class;

    public function definition(): array
    {
        return [
            'curso_programado_id' => CursoProgramado::factory(),
            'posicion' => 1,
        ];
    }
}
