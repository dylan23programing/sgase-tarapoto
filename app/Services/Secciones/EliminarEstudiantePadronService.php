<?php

namespace App\Services\Secciones;

use App\Models\PadronSeccion;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class EliminarEstudiantePadronService
{
    /**
     * @throws ValidationException
     */
    public function eliminar(PadronSeccion $padron): void
    {
        DB::transaction(function () use ($padron): void {
            $padron = PadronSeccion::query()
                ->whereKey($padron->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($padron->fecha_primera_calificacion !== null) {
                throw ValidationException::withMessages([
                    'padron' => 'No se puede eliminar del padrón a un estudiante que ya tiene su primera calificación registrada.',
                ]);
            }

            $padron->delete();
        }, attempts: 3);
    }
}
