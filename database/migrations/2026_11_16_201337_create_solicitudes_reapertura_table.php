<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('solicitudes_reapertura', function (Blueprint $table) {
            $table->id();
            $table->foreignId('curso_programado_id')->constrained('cursos_programados')->cascadeOnDelete();
            $table->string('estado', 12)->default('pendiente');
            $table->foreignId('solicitado_por')->constrained('users')->cascadeOnDelete();
            $table->timestamp('solicitado_at');
            $table->foreignId('resuelto_por')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('resuelto_at')->nullable();
            $table->timestamps();

            $table->index(['curso_programado_id', 'estado'], 'solicitudes_reapertura_curso_estado_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('solicitudes_reapertura');
    }
};
