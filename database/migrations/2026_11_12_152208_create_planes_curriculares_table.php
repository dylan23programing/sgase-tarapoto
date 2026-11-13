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
        Schema::create('planes_curriculares', function (Blueprint $table) {
            $table->id();
            $table->foreignId('programa_estudio_id')->constrained('programas_estudio')->restrictOnDelete();
            $table->string('nombre', 150);
            $table->boolean('vigente')->default(false);
            $table->timestamps();
        });

        DB::statement('CREATE UNIQUE INDEX planes_curriculares_programa_nombre_unique ON planes_curriculares (programa_estudio_id, lower(nombre))');
        DB::statement('CREATE UNIQUE INDEX planes_curriculares_programa_vigente_unique ON planes_curriculares (programa_estudio_id) WHERE vigente = true');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('planes_curriculares');
    }
};
