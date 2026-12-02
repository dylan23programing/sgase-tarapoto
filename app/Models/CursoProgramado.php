<?php

namespace App\Models;

use Database\Factories\CursoProgramadoFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['seccion_id', 'curso_id', 'plan_curricular_id', 'docente_id', 'fecha_cierre', 'primera_calificacion_at', 'cerrado_por', 'creditos_cierre'])]
class CursoProgramado extends Model
{
    /** @use HasFactory<CursoProgramadoFactory> */
    use HasFactory;

    protected $table = 'cursos_programados';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'fecha_cierre' => 'datetime',
            'primera_calificacion_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function cerradoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cerrado_por');
    }

    /**
     * @return HasMany<ResultadoCurso, $this>
     */
    public function resultados(): HasMany
    {
        return $this->hasMany(ResultadoCurso::class);
    }

    /**
     * @return HasMany<SolicitudReapertura, $this>
     */
    public function solicitudesReapertura(): HasMany
    {
        return $this->hasMany(SolicitudReapertura::class);
    }

    /**
     * @return BelongsTo<Seccion, $this>
     */
    public function seccion(): BelongsTo
    {
        return $this->belongsTo(Seccion::class);
    }

    /**
     * @return BelongsTo<Curso, $this>
     */
    public function curso(): BelongsTo
    {
        return $this->belongsTo(Curso::class);
    }

    /**
     * @return BelongsTo<PlanCurricular, $this>
     */
    public function plan(): BelongsTo
    {
        return $this->belongsTo(PlanCurricular::class, 'plan_curricular_id');
    }

    /**
     * @return BelongsTo<Docente, $this>
     */
    public function docente(): BelongsTo
    {
        return $this->belongsTo(Docente::class);
    }

    /**
     * @return HasMany<Competencia, $this>
     */
    public function competencias(): HasMany
    {
        return $this->hasMany(Competencia::class, 'curso_programado_id')->orderBy('posicion');
    }

    public function estaCerrado(): bool
    {
        return $this->fecha_cierre !== null;
    }

    public function tienePrimeraCalificacion(): bool
    {
        return $this->primera_calificacion_at !== null;
    }

    public function tieneCalificacionesVigentes(): bool
    {
        $criterioIds = $this->competencias()
            ->with('criterios')
            ->get()
            ->pluck('criterios.*.id')
            ->flatten()
            ->all();

        if ($criterioIds === []) {
            return false;
        }

        return CalificacionCriterio::query()
            ->whereIn('criterio_evaluacion_id', $criterioIds)
            ->whereNotNull('nivel')
            ->exists();
    }

    public function estaDisponibleParaConfiguracion(): bool
    {
        return $this->primera_calificacion_at === null;
    }
}
