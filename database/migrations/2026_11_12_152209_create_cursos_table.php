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
        Schema::create('cursos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('plan_curricular_id')->constrained('planes_curriculares')->restrictOnDelete();
            $table->string('nombre', 150);
            $table->unsignedTinyInteger('ciclo');
            $table->unsignedSmallInteger('creditos');
            $table->timestamps();
        });

        DB::statement('CREATE UNIQUE INDEX cursos_plan_nombre_unique ON cursos (plan_curricular_id, lower(nombre))');
        DB::statement('ALTER TABLE cursos ADD CONSTRAINT cursos_ciclo_check CHECK (ciclo BETWEEN 1 AND 10)');
        DB::statement('ALTER TABLE cursos ADD CONSTRAINT cursos_creditos_check CHECK (creditos BETWEEN 1 AND 30)');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('cursos');
    }
};
