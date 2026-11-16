<?php

namespace App\Models;

use Database\Factories\CompetenciaFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['curso_programado_id', 'posicion'])]
class Competencia extends Model
{
    /** @use HasFactory<CompetenciaFactory> */
    use HasFactory;

    protected $table = 'competencias';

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
     * @return BelongsTo<CursoProgramado, $this>
     */
    public function cursoProgramado(): BelongsTo
    {
        return $this->belongsTo(CursoProgramado::class);
    }

    /**
     * @return HasMany<CriterioEvaluacion, $this>
     */
    public function criterios(): HasMany
    {
        return $this->hasMany(CriterioEvaluacion::class)->orderBy('posicion');
    }
}
