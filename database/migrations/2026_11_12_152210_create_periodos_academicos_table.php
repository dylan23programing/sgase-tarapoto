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
        Schema::create('periodos_academicos', function (Blueprint $table) {
            $table->id();
            $table->string('identificador', 7)->unique();
            $table->date('fecha_inicio');
            $table->date('fecha_fin');
            $table->boolean('activo')->default(false);
            $table->timestamps();
        });

        DB::statement("ALTER TABLE periodos_academicos ADD CONSTRAINT periodos_academicos_identificador_check CHECK (identificador ~ '^[0-9]{4}-(I|II)$')");
        DB::statement('ALTER TABLE periodos_academicos ADD CONSTRAINT periodos_academicos_fechas_check CHECK (fecha_fin >= fecha_inicio)');
        DB::statement('CREATE UNIQUE INDEX periodos_academicos_activo_unique ON periodos_academicos (activo) WHERE activo = true');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('periodos_academicos');
    }
};
