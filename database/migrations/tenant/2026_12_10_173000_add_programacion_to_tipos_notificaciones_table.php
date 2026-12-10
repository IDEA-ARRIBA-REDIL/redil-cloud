<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tipos_notificaciones', function (Blueprint $table): void {
            $table->string('programacion_tipo', 30)->nullable()->after('activo');
            $table->string('programacion_hora', 5)->nullable()->after('programacion_tipo');
            $table->unsignedSmallInteger('programacion_intervalo')->nullable()->after('programacion_hora');
        });
    }

    public function down(): void
    {
        Schema::table('tipos_notificaciones', function (Blueprint $table): void {
            $table->dropColumn([
                'programacion_tipo',
                'programacion_hora',
                'programacion_intervalo',
            ]);
        });
    }
};
