<?php

namespace Database\Seeders;

use App\Models\Curso;
use App\Models\PeriodoAcademico;
use App\Models\PlanCurricular;
use App\Models\ProgramaEstudio;
use Illuminate\Database\Seeder;

class EstructuraAcademicaSeeder extends Seeder
{
    /**
     * Seed the application's academic structure with sample data.
     */
    public function run(): void
    {
        $programa = ProgramaEstudio::query()->firstOrCreate([
            'nombre' => 'Educación Inicial',
        ]);

        $plan = PlanCurricular::query()->firstOrCreate(
            [
                'programa_estudio_id' => $programa->getKey(),
                'nombre' => 'Plan Curricular 2026',
            ],
            ['vigente' => false],
        );

        if (! $programa->planes()->where('vigente', true)->exists()) {
            $plan->update(['vigente' => true]);
        }

        $cursos = [
            ['nombre' => 'Comunicación', 'ciclo' => 1, 'creditos' => 4],
            ['nombre' => 'Matemática', 'ciclo' => 1, 'creditos' => 4],
            ['nombre' => 'Desarrollo Personal', 'ciclo' => 2, 'creditos' => 3],
        ];

        foreach ($cursos as $curso) {
            Curso::query()->firstOrCreate(
                [
                    'plan_curricular_id' => $plan->getKey(),
                    'nombre' => $curso['nombre'],
                ],
                [
                    'ciclo' => $curso['ciclo'],
                    'creditos' => $curso['creditos'],
                ],
            );
        }

        $periodoActual = PeriodoAcademico::query()->firstOrCreate(
            ['identificador' => '2026-I'],
            [
                'fecha_inicio' => '2026-03-01',
                'fecha_fin' => '2026-07-15',
                'activo' => false,
            ],
        );

        if (! PeriodoAcademico::query()->where('activo', true)->exists()) {
            $periodoActual->update(['activo' => true]);
        }

        PeriodoAcademico::query()->firstOrCreate(
            ['identificador' => '2026-II'],
            [
                'fecha_inicio' => '2026-08-01',
                'fecha_fin' => '2026-12-15',
                'activo' => false,
            ],
        );
    }
}
