<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reporte_reuniones', function (Blueprint $table) {
            if (! Schema::hasColumn('reporte_reuniones', 'estructura_servidores_confirmada')) {
                $table->boolean('estructura_servidores_confirmada')->default(false);
            }
            if (! Schema::hasColumn('reporte_reuniones', 'estructura_confirmada_at')) {
                $table->timestamp('estructura_confirmada_at')->nullable();
            }
        });

        Schema::create('reporte_reunion_bloques', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reporte_reunion_id')
                ->constrained('reporte_reuniones')
                ->cascadeOnDelete();
            $table->string('nombre', 150);
            $table->unsignedInteger('orden')->default(1);
            $table->unsignedBigInteger('plantilla_bloque_origen_id')->nullable();
            $table->timestamps();
        });

        Schema::create('reporte_reunion_oficios', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reporte_reunion_bloque_id')
                ->constrained('reporte_reunion_bloques')
                ->cascadeOnDelete();
            $table->string('nombre', 150);
            $table->unsignedSmallInteger('cantidad_sugerida')->default(1);
            $table->unsignedInteger('orden')->default(1);
            $table->timestamps();
        });

        Schema::create('reporte_reunion_servidores', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reporte_reunion_id')
                ->constrained('reporte_reuniones')
                ->cascadeOnDelete();
            $table->foreignId('reporte_reunion_oficio_id')
                ->constrained('reporte_reunion_oficios')
                ->cascadeOnDelete();
            $table->foreignId('user_id')
                ->constrained('users')
                ->cascadeOnDelete();
            $table->string('estado', 20)->default('pendiente');
            $table->text('motivo_rechazo')->nullable();
            $table->foreignId('asignado_por')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamp('notificado_at')->nullable();
            $table->timestamp('respondido_at')->nullable();
            $table->string('token_respuesta', 64)->unique();
            $table->timestamps();

            $table->unique(['reporte_reunion_oficio_id', 'user_id'], 'rr_servidores_oficio_user_unique');
            $table->index(['user_id', 'estado'], 'rr_servidores_user_estado_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reporte_reunion_servidores');
        Schema::dropIfExists('reporte_reunion_oficios');
        Schema::dropIfExists('reporte_reunion_bloques');

        Schema::table('reporte_reuniones', function (Blueprint $table) {
            $columnas = [];
            if (Schema::hasColumn('reporte_reuniones', 'estructura_servidores_confirmada')) {
                $columnas[] = 'estructura_servidores_confirmada';
            }
            if (Schema::hasColumn('reporte_reuniones', 'estructura_confirmada_at')) {
                $columnas[] = 'estructura_confirmada_at';
            }
            if (! empty($columnas)) {
                $table->dropColumn($columnas);
            }
        });
    }
};
