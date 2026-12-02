<?php

namespace App\Services\Secciones;

use App\Models\CursoProgramado;
use App\Models\Docente;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AsignarDocenteService
{
    /**
     * @param  array<string, mixed>  $datos
     *
     * @throws ValidationException
     */
    public function asignar(CursoProgramado $cursoProgramado, array $datos): CursoProgramado
    {
        $datos = Validator::make($datos, [
            'docente_id' => ['nullable', 'integer', Rule::exists('docentes', 'id')],
        ], [
            'docente_id.exists' => 'El docente seleccionado no existe.',
        ])->validate();

        return DB::transaction(function () use ($cursoProgramado, $datos): CursoProgramado {
            $cursoProgramado = CursoProgramado::query()
                ->whereKey($cursoProgramado->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($cursoProgramado->estaCerrado()) {
                throw ValidationException::withMessages([
                    'docente_id' => 'No se puede reasignar un curso que ya está cerrado.',
                ]);
            }

            $docenteId = $datos['docente_id'] ?? null;

            if ($docenteId !== null) {
                $docente = Docente::query()->with('user')->findOrFail($docenteId);

                if (! $docente->user?->is_active) {
                    throw ValidationException::withMessages([
                        'docente_id' => 'El docente seleccionado no tiene una cuenta activa.',
                    ]);
                }

                $cursoProgramado->forceFill(['docente_id' => $docente->getKey()])->save();
            } else {
                if ($cursoProgramado->primera_calificacion_at !== null) {
                    throw ValidationException::withMessages([
                        'docente_id' => 'No se puede quitar el docente de un curso que ya tiene calificaciones registradas.',
                    ]);
                }

                $cursoProgramado->forceFill(['docente_id' => null])->save();
            }

            return $cursoProgramado;
        }, attempts: 3);
    }
}
