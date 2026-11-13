<?php

namespace App\Services\Secciones;

use App\Models\PadronSeccion;
use App\Models\Seccion;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AgregarEstudianteService
{
    /**
     * @param  array<string, mixed>  $datos
     *
     * @throws ValidationException
     */
    public function agregar(array $datos): PadronSeccion
    {
        $datos = Validator::make($datos, [
            'seccion_id' => ['required', 'integer', Rule::exists('secciones', 'id')],
            'estudiante_id' => ['required', 'integer', Rule::exists('estudiantes', 'id')],
        ], [
            'seccion_id.required' => 'La sección es obligatoria.',
            'seccion_id.exists' => 'La sección seleccionada no existe.',
            'estudiante_id.required' => 'El estudiante es obligatorio.',
            'estudiante_id.exists' => 'El estudiante seleccionado no existe.',
        ])->validate();

        try {
            return DB::transaction(function () use ($datos): PadronSeccion {
                $seccion = Seccion::query()
                    ->whereKey($datos['seccion_id'])
                    ->lockForUpdate()
                    ->firstOrFail();

                $yaRegistrado = PadronSeccion::query()
                    ->where('estudiante_id', $datos['estudiante_id'])
                    ->where('periodo_academico_id', $seccion->periodo_academico_id)
                    ->exists();

                if ($yaRegistrado) {
                    throw ValidationException::withMessages([
                        'estudiante_id' => 'El estudiante ya pertenece a una sección de este periodo académico.',
                    ]);
                }

                return PadronSeccion::create([
                    'estudiante_id' => $datos['estudiante_id'],
                    'seccion_id' => $seccion->getKey(),
                    'periodo_academico_id' => $seccion->periodo_academico_id,
                    'fecha_primera_calificacion' => null,
                ]);
            }, attempts: 3);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages([
                'estudiante_id' => 'El estudiante ya pertenece a una sección de este periodo académico.',
            ]);
        }
    }
}
