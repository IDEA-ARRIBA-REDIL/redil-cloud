<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('compras', function (Blueprint $table): void {
            $table->boolean('gestion_abonos')->default(false);
        });

        Schema::table('inscripciones', function (Blueprint $table): void {
            $table->boolean('abono_cupo_reservado')->nullable();
            $table->unsignedInteger('abono_version_traslado')->default(0);
        });

        Schema::table('pagos', function (Blueprint $table): void {
            $table->unsignedBigInteger('abono_categoria_id')->nullable();
            $table->timestamp('abono_vencido_at')->nullable();
            $table->timestamp('abono_archivado_at')->nullable();
        });

        Schema::create('actividad_abono_movimientos', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('compra_id')->index();
            $table->unsignedBigInteger('inscripcion_id')->nullable();
            $table->unsignedBigInteger('pago_id')->nullable();
            $table->unsignedBigInteger('autor_id');
            $table->string('accion', 35);
            $table->text('motivo');
            $table->json('datos')->nullable();
            $table->timestamp('created_at');
        });

        DB::table('compras')->whereNull('compras.deleted_at')->where('valor', '>', 0)
            ->whereExists(function ($query): void {
                $query->selectRaw('1')->from('inscripciones')
                    ->join('actividad_categorias', 'actividad_categorias.id', '=', 'inscripciones.actividad_categoria_id')
                    ->join('actividades', 'actividades.id', '=', 'actividad_categorias.actividad_id')
                    ->join('tipos_actividad', 'tipos_actividad.id', '=', 'actividades.tipo_actividad_id')
                    ->whereColumn('inscripciones.compra_id', 'compras.id')
                    ->whereRaw('CAST(compras.actividad_id AS TEXT) = CAST(actividades.id AS TEXT)')
                    ->whereNull('inscripciones.deleted_at')
                    ->where('inscripciones.es_invitacion_directa', false)
                    ->where('tipos_actividad.permite_abonos', true)
                    ->where(fn ($tipo) => $tipo->whereNull('tipos_actividad.tipo_escuelas')->orWhere('tipos_actividad.tipo_escuelas', false));
            })->update(['gestion_abonos' => true]);

        $recaudado = DB::table('pagos')->join('estados_pago', 'estados_pago.id', '=', 'pagos.estado_pago_id')
            ->selectRaw('COALESCE(SUM(pagos.valor), 0)')
            ->whereColumn('pagos.compra_id', 'compras.id')->whereColumn('pagos.moneda_id', 'compras.moneda_id')
            ->whereNull('pagos.deleted_at')->where('pagos.anulado_pdp', false)
            ->where('estados_pago.estado_final_inscripcion', true)->where('estados_pago.estado_pendiente', false)
            ->where('estados_pago.estado_anulado_inscripcion', false);
        $compras = DB::table('compras')->where('gestion_abonos', true);
        (clone $compras)->where($recaudado, '<', DB::raw('compras.valor'))->where('estado', '!=', 1)->update(['estado' => 1]);
        (clone $compras)->where($recaudado, '>=', DB::raw('compras.valor'))->where('estado', '!=', 3)->update(['estado' => 3]);

        $inscripciones = DB::table('inscripciones')->whereNull('deleted_at')->where('es_invitacion_directa', false);
        (clone $inscripciones)->whereIn('compra_id', (clone $compras)->where('estado', 1)->select('id'))->where('estado', '!=', 2)->update(['estado' => 2]);
        $inscripciones->whereIn('compra_id', $compras->where('estado', 3)->select('id'))->where('estado', '!=', 3)->update(['estado' => 3]);
    }

    public function down(): void
    {
        Schema::dropIfExists('actividad_abono_movimientos');
        Schema::table('pagos', fn (Blueprint $table) => $table->dropColumn(['abono_categoria_id', 'abono_vencido_at', 'abono_archivado_at']));
        Schema::table('inscripciones', fn (Blueprint $table) => $table->dropColumn(['abono_cupo_reservado', 'abono_version_traslado']));
        Schema::table('compras', fn (Blueprint $table) => $table->dropColumn('gestion_abonos'));
    }
};
