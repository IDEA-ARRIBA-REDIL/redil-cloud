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
        Schema::table('secciones_tiempo_con_dios', function (Blueprint $table) {
            $table->boolean('activo')->default(true)->after('icono');
        });

        Schema::table('campos_tiempo_con_dios', function (Blueprint $table) {
            $table->boolean('activo')->default(true)->after('orden');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('secciones_tiempo_con_dios', function (Blueprint $table) {
            $table->dropColumn('activo');
        });

        Schema::table('campos_tiempo_con_dios', function (Blueprint $table) {
            $table->dropColumn('activo');
        });
    }
};
