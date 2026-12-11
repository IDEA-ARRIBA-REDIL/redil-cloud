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
        Schema::table('actividad_categorias', function (Blueprint $table): void {
            $table->boolean('solo_invitaciones_directas')->default(false);
        });

        Schema::table('inscripciones', function (Blueprint $table): void {
            $table->boolean('es_invitacion_directa')->default(false);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('inscripciones', function (Blueprint $table): void {
            $table->dropColumn('es_invitacion_directa');
        });

        Schema::table('actividad_categorias', function (Blueprint $table): void {
            $table->dropColumn('solo_invitaciones_directas');
        });
    }
};
