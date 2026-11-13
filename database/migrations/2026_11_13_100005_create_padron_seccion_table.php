<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('padron_seccion', function (Blueprint $table) {
            $table->id();
            $table->foreignId('estudiante_id')->constrained('estudiantes')->restrictOnDelete();
            $table->foreignId('seccion_id')->constrained('secciones')->restrictOnDelete();
            $table->foreignId('periodo_academico_id')->constrained('periodos_academicos')->restrictOnDelete();
            $table->timestamp('fecha_primera_calificacion')->nullable();
            $table->timestamps();

            $table->unique(['estudiante_id', 'periodo_academico_id'], 'padron_estudiante_periodo_unique');
            $table->unique(['seccion_id', 'estudiante_id'], 'padron_seccion_estudiante_unique');

            $table->foreign(['seccion_id', 'periodo_academico_id'], 'padron_seccion_periodo_foreign')
                ->references(['id', 'periodo_academico_id'])
                ->on('secciones')
                ->restrictOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('padron_seccion');
    }
};
