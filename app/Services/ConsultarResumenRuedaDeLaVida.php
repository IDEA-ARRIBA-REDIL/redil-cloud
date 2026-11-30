<?php

namespace App\Services;

use App\Models\RuedaDeLaVidaUser;

class ConsultarResumenRuedaDeLaVida
{
    public function consultar(RuedaDeLaVidaUser $rueda): array
    {
        $respuestas = $rueda->respuestas()->orderBy('id')->get()->keyBy('campos_seccion_rv_id');
        $metas = $rueda->metasUsuario()->with('habitos')->orderBy('id')->get();
        $catalogo = $rueda->catalogo_evaluado ?? CatalogoEvaluacionRuedaDeLaVida::reconstruir(
            CatalogoEvaluacionRuedaDeLaVida::conArchivados(), $respuestas, $metas->pluck('seccion_rv_id'),
        );

        $areas = [];
        $nombresAreas = [];
        foreach ($catalogo['areas'] as $area) {
            $nombresAreas[$area['id']] = $area['nombre'];
            $preguntas = [];
            foreach ($area['preguntas'] as $indice => $pregunta) {
                $respuesta = $respuestas->get($pregunta['id']);
                if ($respuesta === null) {
                    continue;
                }

                $personalizada = filled($respuesta->nombre_campo_abierto);
                $pregunta['nombre'] = $personalizada
                    ? $respuesta->nombre_campo_abierto
                    : ($pregunta['nombre'] ?: 'Hábito #'.($indice + 1));
                $pregunta['abierto'] = $pregunta['abierto'] || $personalizada;
                $pregunta['valor'] = (float) $respuesta->valor;
                $preguntas[] = $pregunta;
            }

            if ($preguntas !== []) {
                $area['preguntas'] = $preguntas;
                $area['promedio'] = array_sum(array_column($preguntas, 'valor')) / count($preguntas);
                $areas[] = $area;
            }
        }

        return [
            'catalogo' => $catalogo,
            'areas' => $areas,
            'nombresAreas' => $nombresAreas,
            'metasUsuario' => $metas,
        ];
    }
}
