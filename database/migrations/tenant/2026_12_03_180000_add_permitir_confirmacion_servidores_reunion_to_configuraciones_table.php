<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('configuraciones', function (Blueprint $table) {
            if (! Schema::hasColumn('configuraciones', 'permitir_confirmacion_servidores_reunion')) {
                $table->boolean('permitir_confirmacion_servidores_reunion')->default(false);
            }
        });
    }

    public function down(): void
    {
        Schema::table('configuraciones', function (Blueprint $table) {
            if (Schema::hasColumn('configuraciones', 'permitir_confirmacion_servidores_reunion')) {
                $table->dropColumn('permitir_confirmacion_servidores_reunion');
            }
        });
    }
};
