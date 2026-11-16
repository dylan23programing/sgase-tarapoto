<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('competencias', function (Blueprint $table) {
            $table->id();
            $table->foreignId('curso_programado_id')->constrained('cursos_programados')->cascadeOnDelete();
            $table->unsignedTinyInteger('posicion');
            $table->timestamps();

            $table->unique(['curso_programado_id', 'posicion'], 'competencias_curso_posicion_unique');
        });

        DB::statement('ALTER TABLE competencias ADD CONSTRAINT competencias_posicion_check CHECK (posicion BETWEEN 1 AND 3)');
    }

    public function down(): void
    {
        Schema::dropIfExists('competencias');
    }
};
