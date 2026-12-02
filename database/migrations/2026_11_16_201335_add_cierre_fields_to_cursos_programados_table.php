<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cursos_programados', function (Blueprint $table) {
            $table->foreignId('cerrado_por')->nullable()->constrained('users')->nullOnDelete()->after('primera_calificacion_at');
            $table->unsignedTinyInteger('creditos_cierre')->nullable()->after('cerrado_por');
        });
    }

    public function down(): void
    {
        Schema::table('cursos_programados', function (Blueprint $table) {
            $table->dropConstrainedForeignId('cerrado_por');
            $table->dropColumn('creditos_cierre');
        });
    }
};
