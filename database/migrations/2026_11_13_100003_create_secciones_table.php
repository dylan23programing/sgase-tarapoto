<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('secciones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('periodo_academico_id')->constrained('periodos_academicos')->restrictOnDelete();
            $table->foreignId('plan_curricular_id')->constrained('planes_curriculares')->restrictOnDelete();
            $table->unsignedSmallInteger('ciclo');
            $table->string('denominacion', 10);
            $table->timestamps();

            $table->unique(
                ['periodo_academico_id', 'plan_curricular_id', 'ciclo', 'denominacion'],
                'secciones_grupo_unique',
            );
            $table->unique(['id', 'periodo_academico_id'], 'secciones_id_periodo_unique');
            $table->unique(['id', 'plan_curricular_id'], 'secciones_id_plan_unique');
        });

        DB::statement('ALTER TABLE secciones ADD CONSTRAINT secciones_ciclo_check CHECK (ciclo BETWEEN 1 AND 10)');
        DB::statement("ALTER TABLE secciones ADD CONSTRAINT secciones_denominacion_check CHECK (denominacion IN ('Única', 'A', 'B'))");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('secciones');
    }
};
