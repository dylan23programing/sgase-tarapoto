<?php

namespace App\Models;

use Database\Factories\ResultadoCursoFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['curso_programado_id', 'padron_seccion_id', 'nivel_final', 'nota'])]
class ResultadoCurso extends Model
{
    /** @use HasFactory<ResultadoCursoFactory> */
    use HasFactory;

    protected $table = 'resultados_curso';

    public function cursoProgramado(): BelongsTo
    {
        return $this->belongsTo(CursoProgramado::class);
    }

    public function padron(): BelongsTo
    {
        return $this->belongsTo(PadronSeccion::class, 'padron_seccion_id');
    }
}
