<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('resultados_curso', function (Blueprint $table) {
            $table->id();
            $table->foreignId('curso_programado_id')->constrained('cursos_programados')->cascadeOnDelete();
            $table->foreignId('padron_seccion_id')->constrained('padron_seccion')->cascadeOnDelete();
            $table->string('nivel_final', 2);
            $table->unsignedTinyInteger('nota');
            $table->timestamps();

            $table->unique(['curso_programado_id', 'padron_seccion_id'], 'resultados_curso_curso_padron_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('resultados_curso');
    }
};
