<?php

namespace App\Models;

use Database\Factories\ProgramaEstudioFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

#[Fillable(['nombre'])]
class ProgramaEstudio extends Model
{
    /** @use HasFactory<ProgramaEstudioFactory> */
    use HasFactory;

    protected $table = 'programas_estudio';

    protected static function booted(): void
    {
        static::saving(function (self $programa): void {
            if (is_string($programa->nombre)) {
                $programa->nombre = Str::squish($programa->nombre);
            }
        });
    }

    /**
     * @return HasMany<PlanCurricular, $this>
     */
    public function planes(): HasMany
    {
        return $this->hasMany(PlanCurricular::class, 'programa_estudio_id');
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeConPlanes(Builder $query): Builder
    {
        return $query->has('planes');
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeSinPlanes(Builder $query): Builder
    {
        return $query->doesntHave('planes');
    }
}
