<?php

namespace App\Services;

use App\Models\RuedaDeLaVidaUser;
use App\Models\SeccionRv;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

class RegistrarEvaluacionRuedaDeLaVida
{
    /** @param Collection<int, SeccionRv> $areas */
    public function registrar(User $usuario, Collection $areas, array $datos, array $catalogo): RuedaDeLaVidaUser
    {
        return RuedaDeLaVidaUser::resolveConnection()->transaction(function () use ($usuario, $areas, $datos, $catalogo): RuedaDeLaVidaUser {
            $respuestas = [];
            $promedios = [];

            foreach ($areas as $area) {
                $valores = [];
                foreach ($area->campos as $campo) {
                    $sufijo = '-'.$campo->id.'-seccion-'.$area->id;
                    $puntaje = (int) $datos['campo'.$sufijo];
                    $valores[] = $puntaje;
                    $respuestas[$campo->id] = [
                        'valor' => $puntaje,
                        'nombre_campo_abierto' => $datos['campo-abierto'.$sufijo] ?? null,
                    ];
                }

                if ($valores !== []) {
                    $promedios[] = array_sum($valores) / count($valores);
                }
            }

            $rueda = $usuario->ruedasDeLaVida()->create([
                'fecha' => today()->toDateString(),
                'promedio_general' => round(array_sum($promedios) / count($promedios), 1),
                'catalogo_evaluado' => $catalogo,
            ]);
            $rueda->campos()->attach($respuestas);

            foreach ($datos['metas'] ?? [] as $datosMeta) {
                $meta = $rueda->metasUsuario()->create([
                    'nombre' => $datosMeta['nombre'],
                    'seccion_rv_id' => $datosMeta['seccion_rv_id'],
                ]);

                foreach ($datosMeta['habitos'] ?? [] as $habito) {
                    if (filled($habito)) {
                        $meta->habitos()->create(['nombre' => $habito]);
                    }
                }
            }

            return $rueda;
        });
    }
}
