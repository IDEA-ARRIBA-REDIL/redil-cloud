<?php

namespace App\Traits;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\MorphMany;

trait ConsultaNotificaciones
{
    /**
     * La fecha está en el JSON de la columna de texto data.
     */
    protected function notificacionesVigentes(): MorphMany
    {
        $notificaciones = auth()->user()->notifications();
        $esSqlite = $notificaciones->getRelated()->getConnection()->getDriverName() === 'sqlite';
        $fechaExpira = $esSqlite ? "json_extract(data, '$.expira_en')" : "(data::jsonb)->>'expira_en'";
        $despuesDeAhora = $esSqlite
            ? "julianday({$fechaExpira}) > julianday(?)"
            : "({$fechaExpira})::timestamptz > CAST(? AS timestamptz)";

        return $notificaciones->where(function (Builder $consulta) use ($fechaExpira, $despuesDeAhora): void {
            $consulta->whereRaw("{$fechaExpira} IS NULL")
                ->orWhereRaw($despuesDeAhora, [now()->toISOString()]);
        });
    }
}
