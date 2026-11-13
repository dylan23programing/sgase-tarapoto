<?php

namespace App\Services\Secciones;

use App\Models\Seccion;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class EliminarSeccionService
{
    /**
     * @throws ValidationException
     */
    public function eliminar(Seccion $seccion): void
    {
        DB::transaction(function () use ($seccion): void {
            $seccion = Seccion::query()
                ->whereKey($seccion->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($seccion->padron()->exists()) {
                throw ValidationException::withMessages([
                    'seccion' => 'No se puede eliminar una sección que tiene estudiantes en el padrón.',
                ]);
            }

            $seccion->cursosProgramados()->delete();
            $seccion->delete();
        }, attempts: 3);
    }
}
