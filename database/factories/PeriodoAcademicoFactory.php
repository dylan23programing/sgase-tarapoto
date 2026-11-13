<?php

namespace Database\Factories;

use App\Models\PeriodoAcademico;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PeriodoAcademico>
 */
class PeriodoAcademicoFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $fechaInicio = fake()->dateTimeBetween('-2 years', '+1 year');

        return [
            'identificador' => fake()->unique()->numerify('####-I'),
            'fecha_inicio' => $fechaInicio,
            'fecha_fin' => (clone $fechaInicio)->modify('+5 months'),
            'activo' => false,
        ];
    }

    public function activo(): static
    {
        return $this->state(fn (array $attributes): array => [
            'activo' => true,
        ]);
    }

    public function segundoSemestre(): static
    {
        return $this->state(fn (array $attributes): array => [
            'identificador' => fake()->unique()->numerify('####-II'),
        ]);
    }
}
