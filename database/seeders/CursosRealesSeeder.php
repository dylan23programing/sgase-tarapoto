<?php

namespace Database\Seeders;

use App\Models\Curso;
use App\Models\PlanCurricular;
use App\Models\ProgramaEstudio;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;
use PhpOffice\PhpSpreadsheet\IOFactory;

class CursosRealesSeeder extends Seeder
{
    public function run(): void
    {
        $path = database_path('data/cursos_reales.xlsx');

        if (! File::exists($path)) {
            $this->command?->warn("No se encontró {$path}");

            return;
        }

        $spreadsheet = IOFactory::load($path);

        foreach ($spreadsheet->getAllSheets() as $sheet) {
            $programaNombre = null;
            $anioPlan = null;

            for ($row = 2; $row <= $sheet->getHighestRow(); $row++) {
                $programaActual = trim((string) $sheet->getCell('A'.$row)->getValue());

                if ($programaActual === '') {
                    continue;
                }

                if ($programaNombre === null) {
                    $programaNombre = $programaActual;

                    if (preg_match('/(\d{4})/', $programaNombre, $coincidencias)) {
                        $anioPlan = $coincidencias[1];
                    }
                }
            }

            if ($programaNombre === null) {
                continue;
            }

            $programa = ProgramaEstudio::query()->firstOrCreate([
                'nombre' => $programaNombre,
            ]);

            $plan = PlanCurricular::query()->firstOrCreate(
                [
                    'programa_estudio_id' => $programa->getKey(),
                    'nombre' => 'Plan Curricular '.($anioPlan ?? ''),
                ],
                ['vigente' => true],
            );

            for ($row = 2; $row <= $sheet->getHighestRow(); $row++) {
                $cursoNombre = trim((string) $sheet->getCell('F'.$row)->getValue());
                $ciclo = (int) $sheet->getCell('C'.$row)->getValue();
                $creditos = (int) $sheet->getCell('H'.$row)->getValue();

                if ($cursoNombre === '' || $ciclo === 0) {
                    continue;
                }

                Curso::query()->firstOrCreate(
                    [
                        'plan_curricular_id' => $plan->getKey(),
                        'nombre' => $cursoNombre,
                    ],
                    [
                        'ciclo' => $ciclo,
                        'creditos' => $creditos > 0 ? $creditos : 0,
                    ],
                );
            }

            $this->command?->info("Registrado: {$programaNombre}");
        }
    }
}
