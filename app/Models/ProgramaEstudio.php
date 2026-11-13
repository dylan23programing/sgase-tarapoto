<?php

namespace App\Models;

use Database\Factories\ProgramaEstudioFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['nombre'])]
class ProgramaEstudio extends Model
{
    /** @use HasFactory<ProgramaEstudioFactory> */
    use HasFactory;

    protected $table = 'programas_estudio';

    /**
     * @return HasMany<PlanCurricular, $this>
     */
    public function planes(): HasMany
    {
        return $this->hasMany(PlanCurricular::class, 'programa_estudio_id');
    }
}
