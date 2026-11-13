<?php

namespace Database\Factories;

use App\Enums\DenominacionSeccion;
use App\Models\PeriodoAcademico;
use App\Models\PlanCurricular;
use App\Models\Seccion;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Seccion>
 */
class SeccionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'periodo_academico_id' => PeriodoAcademico::factory(),
            'plan_curricular_id' => PlanCurricular::factory(),
            'ciclo' => fake()->numberBetween(1, 10),
            'denominacion' => DenominacionSeccion::Unica,
        ];
    }

    public function denominacion(DenominacionSeccion $denominacion): static
    {
        return $this->state(fn (array $attributes): array => [
            'denominacion' => $denominacion,
        ]);
    }
}
