<?php

namespace App\Models;

use Database\Factories\SolicitudReaperturaFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['curso_programado_id', 'estado', 'solicitado_por', 'solicitado_at', 'resuelto_por', 'resuelto_at'])]
class SolicitudReapertura extends Model
{
    /** @use HasFactory<SolicitudReaperturaFactory> */
    use HasFactory;

    protected $table = 'solicitudes_reapertura';

    protected $casts = [
        'solicitado_at' => 'datetime',
        'resuelto_at' => 'datetime',
    ];

    public function cursoProgramado(): BelongsTo
    {
        return $this->belongsTo(CursoProgramado::class);
    }

    public function solicitadoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'solicitado_por');
    }

    public function resueltoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resuelto_por');
    }
}
