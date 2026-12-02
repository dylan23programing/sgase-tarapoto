<?php

namespace App\Services\Exportaciones;

use App\Models\CursoProgramado;
use App\Models\PadronSeccion;
use App\Models\Seccion;
use InvalidArgumentException;

class ExportacionService
{
    /**
     * @throws InvalidArgumentException
     */
    public function resolverSeccion(int $programaId, int $periodoId, int $ciclo, int $seccionId): Seccion
    {
        $seccion = Seccion::query()
            ->with(['plan.programa', 'periodo', 'padron.estudiante'])
            ->find($seccionId);

        if ($seccion === null) {
            throw new InvalidArgumentException('La sección seleccionada no existe.');
        }

        if ($seccion->periodo_academico_id !== $periodoId) {
            throw new InvalidArgumentException('La sección no pertenece al periodo seleccionado.');
        }

        if ($seccion->ciclo !== $ciclo) {
            throw new InvalidArgumentException('La sección no pertenece al ciclo seleccionado.');
        }

        if ($seccion->plan === null || $seccion->plan->programa_estudio_id !== $programaId) {
            throw new InvalidArgumentException('La sección no pertenece al programa seleccionado.');
        }

        return $seccion;
    }

    /**
     * @throws InvalidArgumentException
     */
    public function resolverEstudiantePeriodo(int $estudianteId, int $periodoId): PadronSeccion
    {
        $padron = PadronSeccion::query()
            ->with(['estudiante', 'seccion.plan.programa', 'seccion.periodo'])
            ->where('estudiante_id', $estudianteId)
            ->where('periodo_academico_id', $periodoId)
            ->first();

        if ($padron === null) {
            throw new InvalidArgumentException('El estudiante no pertenece al padrón del periodo seleccionado.');
        }

        return $padron;
    }

    public function validarCierres(Seccion $seccion): ?string
    {
        $padronIds = $seccion->padron->pluck('id')->all();
        $padronCount = count($padronIds);

        $cursos = CursoProgramado::query()
            ->where('seccion_id', $seccion->getKey())
            ->with(['curso', 'resultados'])
            ->get();

        foreach ($cursos as $curso) {
            if ($curso->fecha_cierre === null) {
                return $curso->curso->nombre.' (sin cerrar)';
            }

            if ($curso->resultados->isEmpty()) {
                return $curso->curso->nombre.' (sin resultados)';
            }

            if ($curso->resultados->count() !== $padronCount) {
                return $curso->curso->nombre.' (resultados incompletos)';
            }

            foreach ($padronIds as $padronId) {
                if (! $curso->resultados->contains('padron_seccion_id', $padronId)) {
                    return $curso->curso->nombre.' (resultados incompletos)';
                }
            }
        }

        if ($cursos->isEmpty()) {
            return 'La sección no tiene cursos.';
        }

        return null;
    }

    /**
     * @return array<int, string|null>
     */
    public function marcasCierre(Seccion $seccion): array
    {
        return CursoProgramado::query()
            ->where('seccion_id', $seccion->getKey())
            ->pluck('fecha_cierre', 'id')
            ->map(fn ($fecha) => $fecha?->toDateTimeString())
            ->all();
    }

    public function datosActa(Seccion $seccion): array
    {
        $cursos = CursoProgramado::query()
            ->where('seccion_id', $seccion->getKey())
            ->with(['curso', 'resultados'])
            ->get()
            ->sortBy(fn (CursoProgramado $c) => $c->curso?->id ?? $c->getKey())
            ->values();

        $padron = $seccion->padron
            ->load('estudiante')
            ->sortBy(fn (PadronSeccion $p) => [
                $p->estudiante?->apellido_paterno ?? '',
                $p->estudiante?->apellido_materno ?? '',
                $p->estudiante?->nombres ?? '',
            ])
            ->values();

        $cursosData = $cursos->map(fn (CursoProgramado $c) => [
            'id' => $c->getKey(),
            'nombre' => $c->curso?->nombre ?? '',
            'creditos' => $c->creditos_cierre ?? $c->curso?->creditos ?? 0,
        ])->all();

        $estudiantes = [];
        $numero = 1;
        foreach ($padron as $p) {
            $cursosEstudiante = [];
            $puntajeSemestral = 0;
            $creditosSemestre = 0;
            $creditosAprobados = 0;

            foreach ($cursos as $curso) {
                $resultado = $curso->resultados->firstWhere('padron_seccion_id', $p->getKey());
                $creditos = $curso->creditos_cierre ?? $curso->curso?->creditos ?? 0;
                $nota = $resultado?->nota ?? 0;
                $nivel = $resultado?->nivel_final ?? '';
                $puntaje = $nota * $creditos;

                $puntajeSemestral += $puntaje;
                $creditosSemestre += $creditos;
                if ($nota >= 11) {
                    $creditosAprobados += $creditos;
                }

                $cursosEstudiante[] = [
                    'nivel' => $nivel,
                    'nota' => $nota,
                    'puntaje' => $puntaje,
                    'creditos' => $creditos,
                    'aprobado' => $nota >= 11,
                ];
            }

            $promedio = $creditosSemestre > 0
                ? round($puntajeSemestral / $creditosSemestre, 3)
                : 0.0;

            $porcentaje = $creditosSemestre > 0
                ? ($creditosAprobados / $creditosSemestre) * 100
                : 0.0;

            if ($porcentaje >= 100) {
                $condicion = 'Promovido';
            } elseif ($porcentaje > 75) {
                $condicion = 'Recuperación';
            } else {
                $condicion = 'Repitencia';
            }

            $estudiantes[] = [
                'numero' => $numero++,
                'dni' => $p->estudiante?->dni ?? '',
                'nombre' => $p->estudiante?->nombreCompleto() ?? '',
                'cursos' => $cursosEstudiante,
                'puntaje_semestral' => $puntajeSemestral,
                'creditos_semestre' => $creditosSemestre,
                'promedio' => $promedio,
                'condicion' => $condicion,
                'creditos_aprobados' => $creditosAprobados,
                'porcentaje' => $porcentaje,
            ];
        }

        return [
            'programa' => $seccion->plan?->programa?->nombre ?? '',
            'plan' => $seccion->plan?->nombre ?? '',
            'periodo' => $seccion->periodo?->identificador ?? '',
            'ciclo' => $seccion->cicloEnRomano(),
            'seccion' => $seccion->denominacion->value,
            'numero_estudiantes' => $padron->count(),
            'cursos' => $cursosData,
            'estudiantes' => $estudiantes,
        ];
    }

    public function datosBoleta(PadronSeccion $padron): array
    {
        $seccion = $padron->seccion;
        $datosActa = $this->datosActa($seccion);

        $estudianteData = null;
        foreach ($datosActa['estudiantes'] as $est) {
            if ($est['dni'] === $padron->estudiante?->dni) {
                $estudianteData = $est;
                break;
            }
        }

        if ($estudianteData === null) {
            // fallback: first matching by name
            foreach ($datosActa['estudiantes'] as $est) {
                if ($est['nombre'] === $padron->estudiante?->nombreCompleto()) {
                    $estudianteData = $est;
                    break;
                }
            }
        }

        return [
            'programa' => $datosActa['programa'],
            'periodo' => $datosActa['periodo'],
            'ciclo' => $datosActa['ciclo'],
            'seccion' => $datosActa['seccion'],
            'estudiante' => $padron->estudiante?->nombreCompleto() ?? '',
            'dni' => $padron->estudiante?->dni ?? '',
            'cursos' => $datosActa['cursos'],
            'resultados' => $estudianteData['cursos'] ?? [],
            'puntaje_semestral' => $estudianteData['puntaje_semestral'] ?? 0,
            'creditos_semestre' => $estudianteData['creditos_semestre'] ?? 0,
            'promedio' => $estudianteData['promedio'] ?? 0.0,
            'condicion' => $estudianteData['condicion'] ?? '',
        ];
    }
}
