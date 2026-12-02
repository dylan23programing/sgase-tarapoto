<?php

namespace App\Models;

use App\Enums\Ciclo;
use App\Enums\DenominacionSeccion;
use Database\Factories\SeccionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['periodo_academico_id', 'plan_curricular_id', 'ciclo', 'denominacion'])]
class Seccion extends Model
{
    /** @use HasFactory<SeccionFactory> */
    use HasFactory;

    protected $table = 'secciones';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'ciclo' => 'integer',
            'denominacion' => DenominacionSeccion::class,
        ];
    }

    /**
     * @return BelongsTo<PeriodoAcademico, $this>
     */
    public function periodo(): BelongsTo
    {
        return $this->belongsTo(PeriodoAcademico::class, 'periodo_academico_id');
    }

    /**
     * @return BelongsTo<PlanCurricular, $this>
     */
    public function plan(): BelongsTo
    {
        return $this->belongsTo(PlanCurricular::class, 'plan_curricular_id');
    }

    /**
     * @return HasMany<PadronSeccion, $this>
     */
    public function padron(): HasMany
    {
        return $this->hasMany(PadronSeccion::class);
    }

    /**
     * @return HasMany<CursoProgramado, $this>
     */
    public function cursosProgramados(): HasMany
    {
        return $this->hasMany(CursoProgramado::class);
    }

    public function codigo(): string
    {
        return implode(' · ', array_filter([
            $this->periodo?->identificador,
            $this->plan?->programa?->nombre,
            $this->plan?->nombre,
            $this->cicloEnRomano(),
            $this->denominacion?->value,
        ]));
    }

    public function cicloEnRomano(): string
    {
        return Ciclo::from($this->ciclo)->romano();
    }
}
