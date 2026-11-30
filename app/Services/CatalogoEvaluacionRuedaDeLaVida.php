<?php

namespace App\Services;

use App\Models\ConfiguracionRv;
use App\Models\SeccionRv;

class CatalogoEvaluacionRuedaDeLaVida
{
    /** @param iterable<SeccionRv> $areas */
    public static function capturar(iterable $areas, ConfiguracionRv $configuracion): array
    {
        $catalogo = [
            'origen' => 'original',
            'nombre' => $configuracion->nombre_general,
            'etiqueta_promedio' => $configuracion->label_promedio_general,
            'etiqueta_habitos' => $configuracion->nombre_habitos,
            'promedio_minimo' => (float) ($configuracion->promedio_general ?? 6),
            'max_metas' => (int) $configuracion->max_metas,
            'max_habitos_por_meta' => (int) $configuracion->max_habitos_por_meta,
            'periodicidad_dias' => max(1, (int) $configuracion->periodicidad),
            'areas' => [],
        ];

        foreach ($areas as $area) {
            $catalogo['areas'][] = [
                'id' => (int) $area->id,
                'nombre' => $area->nombre_seccion,
                'subtitulo' => $area->subtitulo_seccion,
                'icono' => $area->icono,
                'color' => $area->color,
                'maximo' => $area->maximoCalificacion(),
                'promedio_minimo' => (float) ($area->promedio_minimo ?? $catalogo['promedio_minimo']),
                'preguntas' => $area->campos->map(fn ($campo): array => [
                    'id' => (int) $campo->id,
                    'nombre' => $campo->nombre,
                    'abierto' => (bool) $campo->abierto,
                    'color' => $campo->color,
                ])->all(),
            ];
        }

        return $catalogo;
    }

    public static function conArchivados(): array
    {
        $areas = SeccionRv::withTrashed()->with([
            'campos' => fn ($consulta) => $consulta->withTrashed(),
        ])->orderBy('orden')->orderBy('id')->get();

        return self::capturar($areas, ConfiguracionRv::actual());
    }

    public static function reconstruir(array $catalogo, iterable $respuestas, iterable $idsAreasDeMetas): array
    {
        $camposPendientes = [];
        foreach ($respuestas as $respuesta) {
            $camposPendientes[$respuesta->campos_seccion_rv_id] = true;
        }
        $areasDeMetas = collect($idsAreasDeMetas)->flip();
        $areas = [];

        foreach ($catalogo['areas'] as $area) {
            $preguntas = [];
            foreach ($area['preguntas'] as $pregunta) {
                if (isset($camposPendientes[$pregunta['id']])) {
                    $preguntas[] = $pregunta;
                    unset($camposPendientes[$pregunta['id']]);
                }
            }
            if ($preguntas !== [] || $areasDeMetas->has($area['id'])) {
                $area['preguntas'] = $preguntas;
                $areas[] = $area;
            }
        }

        if ($camposPendientes !== []) {
            $areas[] = [
                'id' => 0,
                'nombre' => 'Preguntas sin área recuperable',
                'icono' => null,
                'color' => null,
                'maximo' => 10,
                'promedio_minimo' => $catalogo['promedio_minimo'],
                'preguntas' => array_map(fn (int $id): array => [
                    'id' => $id,
                    'nombre' => 'Pregunta histórica #'.$id,
                    'abierto' => false,
                    'color' => null,
                ], array_keys($camposPendientes)),
            ];
        }

        $catalogo['areas'] = $areas;
        $catalogo['origen'] = 'reconstruido';

        return $catalogo;
    }

    public static function firma(array $catalogo): string
    {
        return hash('sha256', json_encode($catalogo, JSON_THROW_ON_ERROR));
    }
}
