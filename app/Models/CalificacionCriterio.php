<?php

namespace App\Models;

use Database\Factories\CalificacionCriterioFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['padron_seccion_id', 'criterio_evaluacion_id', 'nivel', 'ultimo_cambio_por', 'ultimo_cambio_at'])]
class CalificacionCriterio extends Model
{
    /** @use HasFactory<CalificacionCriterioFactory> */
    use HasFactory;

    protected $table = 'calificaciones_criterio';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'ultimo_cambio_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<PadronSeccion, $this>
     */
    public function padron(): BelongsTo
    {
        return $this->belongsTo(PadronSeccion::class, 'padron_seccion_id');
    }

    /**
     * @return BelongsTo<CriterioEvaluacion, $this>
     */
    public function criterio(): BelongsTo
    {
        return $this->belongsTo(CriterioEvaluacion::class, 'criterio_evaluacion_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function ultimoCambiadoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'ultimo_cambio_por');
    }
}
