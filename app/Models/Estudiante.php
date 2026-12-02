<?php

namespace App\Models;

use Database\Factories\EstudianteFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['dni', 'apellido_paterno', 'apellido_materno', 'nombres'])]
class Estudiante extends Model
{
    /** @use HasFactory<EstudianteFactory> */
    use HasFactory;

    protected $table = 'estudiantes';

    /**
     * @return HasMany<PadronSeccion, $this>
     */
    public function padrones(): HasMany
    {
        return $this->hasMany(PadronSeccion::class);
    }

    public function nombreCompleto(): string
    {
        return trim(($this->apellido_paterno ?? '').' '.($this->apellido_materno ?? '').', '.($this->nombres ?? ''));
    }
}
