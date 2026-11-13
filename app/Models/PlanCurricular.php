<?php

namespace App\Models;

use Database\Factories\PlanCurricularFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['programa_estudio_id', 'nombre', 'vigente'])]
class PlanCurricular extends Model
{
    /** @use HasFactory<PlanCurricularFactory> */
    use HasFactory;

    protected $table = 'planes_curriculares';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'vigente' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<ProgramaEstudio, $this>
     */
    public function programa(): BelongsTo
    {
        return $this->belongsTo(ProgramaEstudio::class, 'programa_estudio_id');
    }

    /**
     * @return HasMany<Curso, $this>
     */
    public function cursos(): HasMany
    {
        return $this->hasMany(Curso::class, 'plan_curricular_id');
    }

    /**
     * @return HasMany<Seccion, $this>
     */
    public function secciones(): HasMany
    {
        return $this->hasMany(Seccion::class, 'plan_curricular_id');
    }
}
