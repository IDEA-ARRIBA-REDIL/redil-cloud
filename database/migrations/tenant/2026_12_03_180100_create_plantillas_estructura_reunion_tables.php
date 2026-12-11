<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('plantillas_estructura_reunion', function (Blueprint $table) {
            $table->id();
            $table->string('nombre', 150);
            $table->text('descripcion')->nullable();
            $table->boolean('activa')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('plantilla_bloques_reunion', function (Blueprint $table) {
            $table->id();
            $table->foreignId('plantilla_estructura_reunion_id')
                ->constrained('plantillas_estructura_reunion')
                ->cascadeOnDelete();
            $table->string('nombre', 150);
            $table->unsignedInteger('orden')->default(1);
            $table->timestamps();
        });

        Schema::create('plantilla_oficios_reunion', function (Blueprint $table) {
            $table->id();
            $table->foreignId('plantilla_bloque_reunion_id')
                ->constrained('plantilla_bloques_reunion')
                ->cascadeOnDelete();
            $table->string('nombre', 150);
            $table->unsignedSmallInteger('cantidad_sugerida')->default(1);
            $table->unsignedInteger('orden')->default(1);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('plantilla_oficios_reunion');
        Schema::dropIfExists('plantilla_bloques_reunion');
        Schema::dropIfExists('plantillas_estructura_reunion');
    }
};
