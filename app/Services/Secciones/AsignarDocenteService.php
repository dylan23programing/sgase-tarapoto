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
            'docente_id' => ['required', 'integer', Rule::exists('docentes', 'id')],
        ], [
            'docente_id.required' => 'El docente es obligatorio.',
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

            $docente = Docente::query()->with('user')->findOrFail($datos['docente_id']);

            if (! $docente->user?->is_active) {
                throw ValidationException::withMessages([
                    'docente_id' => 'El docente seleccionado no tiene una cuenta activa.',
                ]);
            }

            $cursoProgramado->forceFill(['docente_id' => $docente->getKey()])->save();

            return $cursoProgramado;
        }, attempts: 3);
    }
}
