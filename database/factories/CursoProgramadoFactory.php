<?php

namespace Database\Factories;

use App\Models\Curso;
use App\Models\CursoProgramado;
use App\Models\Docente;
use App\Models\Seccion;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CursoProgramado>
 */
class CursoProgramadoFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'seccion_id' => Seccion::factory(),
            'plan_curricular_id' => fn (array $attributes): int => Seccion::findOrFail($attributes['seccion_id'])->plan_curricular_id,
            'curso_id' => fn (array $attributes): int => Curso::factory()
                ->create(['plan_curricular_id' => $attributes['plan_curricular_id']])
                ->getKey(),
            'docente_id' => Docente::factory(),
            'fecha_cierre' => null,
        ];
    }

    public function sinDocente(): static
    {
        return $this->state(fn (array $attributes): array => [
            'docente_id' => null,
        ]);
    }

    public function cerrado(): static
    {
        return $this->state(fn (array $attributes): array => [
            'fecha_cierre' => now(),
        ]);
    }
}
