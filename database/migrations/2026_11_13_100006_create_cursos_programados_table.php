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
        Schema::create('cursos_programados', function (Blueprint $table) {
            $table->id();
            $table->foreignId('seccion_id')->constrained('secciones')->restrictOnDelete();
            $table->foreignId('curso_id')->constrained('cursos')->restrictOnDelete();
            $table->foreignId('plan_curricular_id')->constrained('planes_curriculares')->restrictOnDelete();
            $table->foreignId('docente_id')->nullable()->constrained('docentes')->restrictOnDelete();
            $table->timestamp('fecha_cierre')->nullable();
            $table->timestamps();

            $table->unique(['seccion_id', 'curso_id'], 'cursos_programados_seccion_curso_unique');
            $table->index('curso_id');
            $table->index('docente_id');

            $table->foreign(['seccion_id', 'plan_curricular_id'], 'cursos_programados_seccion_plan_foreign')
                ->references(['id', 'plan_curricular_id'])
                ->on('secciones')
                ->restrictOnDelete();

            $table->foreign(['curso_id', 'plan_curricular_id'], 'cursos_programados_curso_plan_foreign')
                ->references(['id', 'plan_curricular_id'])
                ->on('cursos')
                ->restrictOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('cursos_programados');
    }
};
