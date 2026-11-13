<?php

namespace App\Services\Secciones;

use App\Models\PadronSeccion;
use App\Models\Seccion;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TrasladarEstudianteService
{
    /**
     * @throws ValidationException
     */
    public function trasladar(PadronSeccion $padron, Seccion $destino): PadronSeccion
    {
        return DB::transaction(function () use ($padron, $destino): PadronSeccion {
            $padron = PadronSeccion::query()
                ->whereKey($padron->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $destino = Seccion::query()
                ->whereKey($destino->getKey())
                ->firstOrFail();

            if ($padron->seccion_id === $destino->getKey()) {
                throw ValidationException::withMessages([
                    'seccion_destino_id' => 'El estudiante ya pertenece a la sección de destino.',
                ]);
            }

            if ($padron->periodo_academico_id !== $destino->periodo_academico_id) {
                throw ValidationException::withMessages([
                    'seccion_destino_id' => 'La sección de destino debe pertenecer al mismo periodo académico.',
                ]);
            }

            if ($padron->fecha_primera_calificacion !== null) {
                throw ValidationException::withMessages([
                    'seccion_destino_id' => 'No se puede trasladar a un estudiante que ya tiene su primera calificación registrada.',
                ]);
            }

            $padron->forceFill(['seccion_id' => $destino->getKey()])->save();

            return $padron;
        }, attempts: 3);
    }
}
