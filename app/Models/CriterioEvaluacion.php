<?php

namespace App\Models;

use Database\Factories\CriterioEvaluacionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['competencia_id', 'posicion'])]
class CriterioEvaluacion extends Model
{
    /** @use HasFactory<CriterioEvaluacionFactory> */
    use HasFactory;

    protected $table = 'criterios_evaluacion';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'posicion' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Competencia, $this>
     */
    public function competencia(): BelongsTo
    {
        return $this->belongsTo(Competencia::class);
    }
}
