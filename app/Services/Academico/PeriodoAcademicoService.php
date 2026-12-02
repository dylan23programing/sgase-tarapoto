<?php

namespace App\Services\Academico;

use App\Models\PeriodoAcademico;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PeriodoAcademicoService
{
    /** Clave de bloqueo advisory para serializar activaciones de periodo. */
    private const CLAVE_BLOQUEO = 2026003;

    public function activar(PeriodoAcademico $periodo): void
    {
        try {
            DB::transaction(function () use ($periodo): void {
                DB::select('SELECT pg_advisory_xact_lock(CAST(? AS bigint))', [self::CLAVE_BLOQUEO]);

                $periodo = PeriodoAcademico::query()
                    ->whereKey($periodo->getKey())
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($periodo->activo) {
                    return;
                }

                PeriodoAcademico::query()
                    ->where('activo', true)
                    ->update(['activo' => false]);

                $periodo->forceFill(['activo' => true])->save();
            });
        } catch (UniqueConstraintViolationException $exception) {
            throw ValidationException::withMessages([
                'activo' => 'El periodo activo cambió mientras se procesaba la solicitud. Actualice el listado e intente nuevamente.',
            ]);
        }
    }
}
