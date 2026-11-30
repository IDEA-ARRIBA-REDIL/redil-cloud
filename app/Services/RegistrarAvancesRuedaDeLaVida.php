<?php

namespace App\Services;

use App\Models\AvanceHabitoRv;
use App\Models\ConfiguracionRv;
use App\Models\MetaUsuarioRv;
use App\Models\RuedaDeLaVidaUser;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Validation\ValidationException;

class RegistrarAvancesRuedaDeLaVida
{
    public function periodoActual(RuedaDeLaVidaUser $rueda): CarbonInterface
    {
        $periodicidad = max(1, (int) ($rueda->catalogo_evaluado['periodicidad_dias'] ?? ConfiguracionRv::actual()->periodicidad));
        $inicio = Carbon::parse($rueda->fecha)->startOfDay();
        $dias = max(0, (int) $inicio->diffInDays(today()));

        return $inicio->addDays(intdiv($dias, $periodicidad) * $periodicidad);
    }

    /** @param array<int|string, int|string> $puntajes */
    public function registrar(MetaUsuarioRv $meta, array $puntajes): int
    {
        return $meta->getConnection()->transaction(function () use ($meta, $puntajes): int {
            $meta = MetaUsuarioRv::query()->lockForUpdate()->findOrFail($meta->getKey());
            $ids = array_keys($puntajes);
            $habitos = $meta->habitos()->pluck('id');

            if (array_diff($ids, $habitos->all()) !== []) {
                throw ValidationException::withMessages([
                    'puntajes' => 'Todos los hábitos enviados deben pertenecer a la meta seleccionada.',
                ]);
            }

            $periodo = $this->periodoActual($meta->ruedaDeLaVida)->toDateString();
            $registrados = AvanceHabitoRv::query()->whereIn('habito_usuario_rv_id', $ids)
                ->where('periodo_inicio', $periodo)->pluck('habito_usuario_rv_id')->all();
            $pendientes = array_diff_key($puntajes, array_flip($registrados));
            $ahora = now();
            $avances = [];

            foreach ($pendientes as $habitoId => $puntaje) {
                $avances[] = [
                    'habito_usuario_rv_id' => $habitoId,
                    'puntaje' => (int) $puntaje,
                    'periodo_inicio' => $periodo,
                    'created_at' => $ahora,
                    'updated_at' => $ahora,
                ];
            }

            if ($avances !== []) {
                AvanceHabitoRv::query()->insert($avances);
            }

            return count($avances);
        });
    }
}
