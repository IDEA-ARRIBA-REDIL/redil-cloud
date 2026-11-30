<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('personalizaciones_menu', function (Blueprint $table): void {
            $table->id();
            $table->string('clave', 150)->unique();
            $table->string('nombre', 120)->nullable();
            $table->string('icono', 80)->nullable();
            $table->unsignedInteger('orden')->nullable();
            $table->boolean('activo')->nullable();
            $table->timestamps();
        });

        Schema::create('enlaces_menu', function (Blueprint $table): void {
            $table->id();
            $table->string('nombre', 120);
            $table->string('icono', 80);
            $table->string('url', 2048);
            $table->unsignedInteger('orden');
            $table->boolean('activo')->default(true);
            $table->enum('visibilidad', ['todos', 'roles']);
            $table->timestamps();
        });

        Schema::create('enlace_menu_rol', function (Blueprint $table): void {
            $table->foreignId('enlace_menu_id')->constrained('enlaces_menu')->cascadeOnDelete();
            $table->foreignId('rol_id')->constrained('roles')->cascadeOnDelete();
            $table->primary(['enlace_menu_id', 'rol_id']);
            $table->index('rol_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('enlace_menu_rol');
        Schema::dropIfExists('enlaces_menu');
        Schema::dropIfExists('personalizaciones_menu');
    }
};
