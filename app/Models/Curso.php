<?php

namespace App\Models;

use App\Enums\Ciclo;
use Database\Factories\CursoFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['plan_curricular_id', 'nombre', 'ciclo', 'creditos'])]
class Curso extends Model
{
    /** @use HasFactory<CursoFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'ciclo' => 'integer',
            'creditos' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<PlanCurricular, $this>
     */
    public function plan(): BelongsTo
    {
        return $this->belongsTo(PlanCurricular::class, 'plan_curricular_id');
    }

    /**
     * @return HasMany<CursoProgramado, $this>
     */
    public function cursosProgramados(): HasMany
    {
        return $this->hasMany(CursoProgramado::class);
    }

    public function cicloEnRomano(): string
    {
        return Ciclo::from($this->ciclo)->romano();
    }
}
