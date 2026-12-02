<?php

namespace App\Services\Academico;

use App\Models\CursoProgramado;
use App\Models\SolicitudReapertura;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class ReaperturaCursoService
{
    public function solicitar(CursoProgramado $curso, User $usuario): SolicitudReapertura
    {
        return DB::transaction(function () use ($curso, $usuario): SolicitudReapertura {
            $curso = CursoProgramado::query()->whereKey($curso->getKey())->lockForUpdate()->firstOrFail();

            Gate::forUser($usuario)->authorize('solicitarReapertura', $curso);

            if (! $curso->estaCerrado()) {
                throw ValidationException::withMessages(['curso' => 'El curso no está cerrado.']);
            }

            $existente = SolicitudReapertura::query()
                ->where('curso_programado_id', $curso->getKey())
                ->where('estado', 'pendiente')
                ->first();

            if ($existente !== null) {
                return $existente;
            }

            return SolicitudReapertura::query()->create([
                'curso_programado_id' => $curso->getKey(),
                'estado' => 'pendiente',
                'solicitado_por' => $usuario->getKey(),
                'solicitado_at' => now(),
            ]);
        }, attempts: 3);
    }

    public function aprobar(SolicitudReapertura $solicitud, User $usuario): void
    {
        DB::transaction(function () use ($solicitud, $usuario): void {
            $solicitud = SolicitudReapertura::query()->whereKey($solicitud->getKey())->lockForUpdate()->firstOrFail();
            $curso = CursoProgramado::query()->whereKey($solicitud->curso_programado_id)->lockForUpdate()->firstOrFail();

            Gate::forUser($usuario)->authorize('aprobarReapertura', $curso);

            if ($solicitud->estado !== 'pendiente') {
                throw ValidationException::withMessages(['solicitud' => 'La solicitud ya fue resuelta.']);
            }

            if (! $curso->estaCerrado()) {
                throw ValidationException::withMessages(['curso' => 'El curso no está cerrado.']);
            }

            if (! $curso->seccion->periodo->activo) {
                throw ValidationException::withMessages(['periodo' => 'El periodo académico no está activo.']);
            }

            $curso->forceFill([
                'fecha_cierre' => null,
                'cerrado_por' => null,
                'creditos_cierre' => null,
            ])->save();

            $solicitud->forceFill([
                'estado' => 'aprobada',
                'resuelto_por' => $usuario->getKey(),
                'resuelto_at' => now(),
            ])->save();
        }, attempts: 3);
    }

    public function rechazar(SolicitudReapertura $solicitud, User $usuario): void
    {
        DB::transaction(function () use ($solicitud, $usuario): void {
            $solicitud = SolicitudReapertura::query()->whereKey($solicitud->getKey())->lockForUpdate()->firstOrFail();
            $curso = CursoProgramado::query()->whereKey($solicitud->curso_programado_id)->lockForUpdate()->firstOrFail();

            Gate::forUser($usuario)->authorize('aprobarReapertura', $curso);

            if ($solicitud->estado !== 'pendiente') {
                throw ValidationException::withMessages(['solicitud' => 'La solicitud ya fue resuelta.']);
            }

            $solicitud->forceFill([
                'estado' => 'rechazada',
                'resuelto_por' => $usuario->getKey(),
                'resuelto_at' => now(),
            ])->save();
        }, attempts: 3);
    }
}
