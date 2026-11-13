<?php

namespace App\Models;

use Database\Factories\PadronSeccionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['estudiante_id', 'seccion_id', 'periodo_academico_id', 'fecha_primera_calificacion'])]
class PadronSeccion extends Model
{
    /** @use HasFactory<PadronSeccionFactory> */
    use HasFactory;

    protected $table = 'padron_seccion';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'fecha_primera_calificacion' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Estudiante, $this>
     */
    public function estudiante(): BelongsTo
    {
        return $this->belongsTo(Estudiante::class);
    }

    /**
     * @return BelongsTo<Seccion, $this>
     */
    public function seccion(): BelongsTo
    {
        return $this->belongsTo(Seccion::class);
    }

    /**
     * @return BelongsTo<PeriodoAcademico, $this>
     */
    public function periodo(): BelongsTo
    {
        return $this->belongsTo(PeriodoAcademico::class, 'periodo_academico_id');
    }
}
