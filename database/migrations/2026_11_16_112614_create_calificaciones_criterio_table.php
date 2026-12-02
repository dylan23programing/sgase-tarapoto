<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('calificaciones_criterio', function (Blueprint $table) {
            $table->id();
            $table->foreignId('padron_seccion_id')->constrained('padron_seccion')->cascadeOnDelete();
            $table->foreignId('criterio_evaluacion_id')->constrained('criterios_evaluacion')->restrictOnDelete();
            $table->string('nivel', 2)->nullable();
            $table->foreignId('ultimo_cambio_por')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('ultimo_cambio_at')->nullable();
            $table->timestamps();

            $table->unique(['padron_seccion_id', 'criterio_evaluacion_id'], 'calificaciones_padron_criterio_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('calificaciones_criterio');
    }
};
