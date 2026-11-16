<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('criterios_evaluacion', function (Blueprint $table) {
            $table->id();
            $table->foreignId('competencia_id')->constrained('competencias')->cascadeOnDelete();
            $table->unsignedTinyInteger('posicion');
            $table->timestamps();

            $table->unique(['competencia_id', 'posicion'], 'criterios_competencia_posicion_unique');
        });

        DB::statement('ALTER TABLE criterios_evaluacion ADD CONSTRAINT criterios_posicion_check CHECK (posicion BETWEEN 1 AND 3)');
    }

    public function down(): void
    {
        Schema::dropIfExists('criterios_evaluacion');
    }
};
