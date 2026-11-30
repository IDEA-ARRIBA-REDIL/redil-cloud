<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('envios_notificaciones_cumpleanos', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->date('fecha');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('envios_notificaciones_cumpleanos');
    }
};
