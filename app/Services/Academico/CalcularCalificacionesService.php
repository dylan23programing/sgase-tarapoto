<?php

namespace App\Services\Academico;

use App\Models\CursoProgramado;
use Illuminate\Support\Collection;

class CalcularCalificacionesService
{
    private const VALORES = [
        'PI' => 1,
        'I' => 2,
        'P' => 3,
        'L' => 4,
        'D' => 5,
    ];

    /**
     * @return array{competencias: array<int, array{posicion: int, promedio: ?float, nivel: ?string}>, val: ?float, nivel_final: ?string, nota: ?int, condicion: ?string, completo: bool}
     */
    public function calcular(CursoProgramado $curso, array $nivelesPorCriterio, ?Collection $competencias = null): array
    {
        $competencias = $competencias ?? $curso->competencias()->with('criterios')->get();
        $resultadoCompetencias = [];
        $valoresCompetencias = [];
        $completo = true;

        foreach ($competencias as $competencia) {
            $valores = [];
            foreach ($competencia->criterios as $criterio) {
                $nivel = $nivelesPorCriterio[$criterio->getKey()] ?? null;
                if ($nivel === null || ! isset(self::VALORES[$nivel])) {
                    $completo = false;
                    $valores = [];
                    break 2;
                }
                $valores[] = self::VALORES[$nivel];
            }

            if (! $completo) {
                break;
            }

            $promedio = round(array_sum($valores) / count($valores), 1);
            $nivelCompetencia = $this->nivelDesdeValor($promedio);
            $resultadoCompetencias[] = [
                'posicion' => $competencia->posicion,
                'promedio' => $promedio,
                'nivel' => $nivelCompetencia,
            ];
            $valoresCompetencias[] = self::VALORES[$nivelCompetencia];
        }

        if (! $completo || count($resultadoCompetencias) !== $competencias->count()) {
            return [
                'competencias' => $resultadoCompetencias,
                'val' => null,
                'nivel_final' => null,
                'nota' => null,
                'condicion' => null,
                'completo' => false,
            ];
        }

        $val = round(array_sum($valoresCompetencias) / count($valoresCompetencias), 1);
        $nivelFinal = $this->nivelDesdeValor($val);
        $nota = $this->notaVigesimal($val);

        return [
            'competencias' => $resultadoCompetencias,
            'val' => $val,
            'nivel_final' => $nivelFinal,
            'nota' => $nota,
            'condicion' => $nota >= 11 ? 'Aprobado' : 'Desaprobado',
            'completo' => true,
        ];
    }

    private function nivelDesdeValor(float $valor): string
    {
        if ($valor >= 5.0) {
            return 'D';
        }
        if ($valor >= 4.0) {
            return 'L';
        }
        if ($valor >= 3.0) {
            return 'P';
        }
        if ($valor >= 2.0) {
            return 'I';
        }

        return 'PI';
    }

    private function notaVigesimal(float $val): int
    {
        $decimas = (int) round($val * 10);

        return match (true) {
            $decimas >= 50 => 20,
            $decimas > 45 => 18,
            $decimas > 41 => 16,
            $decimas > 39 => 15,
            $decimas > 35 => 13,
            $decimas > 32 => 12,
            $decimas > 29 => 11,
            $decimas > 25 => 9,
            $decimas > 21 => 7,
            $decimas > 19 => 6,
            $decimas > 15 => 4,
            $decimas > 11 => 2,
            default => 1,
        };
    }
}
