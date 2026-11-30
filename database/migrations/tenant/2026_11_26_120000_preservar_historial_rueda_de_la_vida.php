<?php

use App\Services\CatalogoEvaluacionRuedaDeLaVida;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('campos_seccion_rv', function (Blueprint $table): void {
            $table->softDeletes();
            $table->index(['seccion_rv_id', 'deleted_at', 'orden'], 'rv_campos_area_activa_idx');
        });

        Schema::table('rueda_de_la_vida_user', function (Blueprint $table): void {
            $table->jsonb('catalogo_evaluado')->nullable();
            $table->index(['usuario_id', 'created_at', 'id'], 'rv_historial_usuario_idx');
        });

        Schema::table('campo_rueda_de_la_vida', function (Blueprint $table): void {
            $table->index(['rueda_de_la_vida_id', 'campos_seccion_rv_id'], 'rv_respuestas_evaluacion_idx');
        });

        Schema::table('metas_usuario_rv', function (Blueprint $table): void {
            $table->index('rueda_de_la_vida_id', 'rv_metas_evaluacion_idx');
        });

        Schema::table('habitos_usuario_rv', function (Blueprint $table): void {
            $table->index('meta_usuario_rv_id', 'rv_habitos_meta_idx');
        });

        $catalogo = CatalogoEvaluacionRuedaDeLaVida::conArchivados();

        DB::table('rueda_de_la_vida_user')->select('id')->chunkById(250, function (Collection $ruedas) use ($catalogo): void {
            $ids = $ruedas->pluck('id');
            $respuestas = DB::table('campo_rueda_de_la_vida')->whereIn('rueda_de_la_vida_id', $ids)
                ->select('rueda_de_la_vida_id', 'campos_seccion_rv_id')->orderBy('id')->get()->groupBy('rueda_de_la_vida_id');
            $metas = DB::table('metas_usuario_rv')->whereIn('rueda_de_la_vida_id', $ids)
                ->select('rueda_de_la_vida_id', 'seccion_rv_id')->get()->groupBy('rueda_de_la_vida_id');

            foreach ($ruedas as $rueda) {
                $reconstruido = CatalogoEvaluacionRuedaDeLaVida::reconstruir(
                    $catalogo, $respuestas->get($rueda->id, []), $metas->get($rueda->id, collect())->pluck('seccion_rv_id'),
                );
                DB::table('rueda_de_la_vida_user')->where('id', $rueda->id)
                    ->update(['catalogo_evaluado' => json_encode($reconstruido, JSON_THROW_ON_ERROR)]);
            }
        });
    }

    public function down(): void
    {
        Schema::table('habitos_usuario_rv', fn (Blueprint $table) => $table->dropIndex('rv_habitos_meta_idx'));
        Schema::table('metas_usuario_rv', fn (Blueprint $table) => $table->dropIndex('rv_metas_evaluacion_idx'));
        Schema::table('campo_rueda_de_la_vida', fn (Blueprint $table) => $table->dropIndex('rv_respuestas_evaluacion_idx'));
        Schema::table('rueda_de_la_vida_user', function (Blueprint $table): void {
            $table->dropIndex('rv_historial_usuario_idx');
            $table->dropColumn('catalogo_evaluado');
        });
        Schema::table('campos_seccion_rv', function (Blueprint $table): void {
            $table->dropIndex('rv_campos_area_activa_idx');
            $table->dropSoftDeletes();
        });
    }
};
