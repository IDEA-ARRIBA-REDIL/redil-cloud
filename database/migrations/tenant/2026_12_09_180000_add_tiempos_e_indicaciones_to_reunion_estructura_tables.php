<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('plantilla_bloques_reunion', function (Blueprint $table) {
            if (! Schema::hasColumn('plantilla_bloques_reunion', 'tipo_horario')) {
                $table->string('tipo_horario', 20)->default('durante');
            }
            if (! Schema::hasColumn('plantilla_bloques_reunion', 'minutos_antes')) {
                $table->unsignedSmallInteger('minutos_antes')->nullable();
            }
            if (! Schema::hasColumn('plantilla_bloques_reunion', 'duracion_minutos')) {
                $table->unsignedSmallInteger('duracion_minutos')->nullable();
            }
            if (! Schema::hasColumn('plantilla_bloques_reunion', 'indicaciones')) {
                $table->text('indicaciones')->nullable();
            }
        });

        Schema::table('plantilla_oficios_reunion', function (Blueprint $table) {
            if (! Schema::hasColumn('plantilla_oficios_reunion', 'duracion_minutos')) {
                $table->unsignedSmallInteger('duracion_minutos')->nullable();
            }
        });

        Schema::table('reporte_reunion_bloques', function (Blueprint $table) {
            if (! Schema::hasColumn('reporte_reunion_bloques', 'tipo_horario')) {
                $table->string('tipo_horario', 20)->default('durante');
            }
            if (! Schema::hasColumn('reporte_reunion_bloques', 'minutos_antes')) {
                $table->unsignedSmallInteger('minutos_antes')->nullable();
            }
            if (! Schema::hasColumn('reporte_reunion_bloques', 'duracion_minutos')) {
                $table->unsignedSmallInteger('duracion_minutos')->nullable();
            }
            if (! Schema::hasColumn('reporte_reunion_bloques', 'hora_inicio')) {
                $table->time('hora_inicio')->nullable();
            }
            if (! Schema::hasColumn('reporte_reunion_bloques', 'hora_fin')) {
                $table->time('hora_fin')->nullable();
            }
            if (! Schema::hasColumn('reporte_reunion_bloques', 'indicaciones')) {
                $table->text('indicaciones')->nullable();
            }
        });

        Schema::table('reporte_reunion_oficios', function (Blueprint $table) {
            if (! Schema::hasColumn('reporte_reunion_oficios', 'duracion_minutos')) {
                $table->unsignedSmallInteger('duracion_minutos')->nullable();
            }
            if (! Schema::hasColumn('reporte_reunion_oficios', 'hora_inicio')) {
                $table->time('hora_inicio')->nullable();
            }
            if (! Schema::hasColumn('reporte_reunion_oficios', 'hora_fin')) {
                $table->time('hora_fin')->nullable();
            }
        });

        Schema::table('reporte_reunion_servidores', function (Blueprint $table) {
            if (! Schema::hasColumn('reporte_reunion_servidores', 'hora_inicio')) {
                $table->time('hora_inicio')->nullable();
            }
            if (! Schema::hasColumn('reporte_reunion_servidores', 'hora_fin')) {
                $table->time('hora_fin')->nullable();
            }
            if (! Schema::hasColumn('reporte_reunion_servidores', 'indicaciones')) {
                $table->text('indicaciones')->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('reporte_reunion_servidores', function (Blueprint $table) {
            $table->dropColumn(['hora_inicio', 'hora_fin', 'indicaciones']);
        });

        Schema::table('reporte_reunion_oficios', function (Blueprint $table) {
            $table->dropColumn(['duracion_minutos', 'hora_inicio', 'hora_fin']);
        });

        Schema::table('reporte_reunion_bloques', function (Blueprint $table) {
            $table->dropColumn(['tipo_horario', 'minutos_antes', 'duracion_minutos', 'hora_inicio', 'hora_fin', 'indicaciones']);
        });

        Schema::table('plantilla_oficios_reunion', function (Blueprint $table) {
            $table->dropColumn(['duracion_minutos']);
        });

        Schema::table('plantilla_bloques_reunion', function (Blueprint $table) {
            $table->dropColumn(['tipo_horario', 'minutos_antes', 'duracion_minutos', 'indicaciones']);
        });
    }
};
