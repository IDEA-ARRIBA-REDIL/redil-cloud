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
        Schema::create('intentos_pago_bepay', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pago_id')->unique()->constrained('pagos');
            $table->unsignedBigInteger('cuenta_id');
            $table->uuid('referencia')->unique();
            $table->string('ide')->nullable();
            $table->decimal('importe', 15, 2);
            $table->string('estado_externo', 40)->nullable();
            $table->string('revision', 50)->nullable();
            $table->boolean('cupo_liberado')->default(false);
            $table->timestamp('ultima_consulta_at')->nullable();
            $table->timestamp('correo_confirmado_at')->nullable();
            $table->timestamps();

            $table->unique(['cuenta_id', 'ide']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('intentos_pago_bepay');
    }
};
