<?php

namespace App\Policies;

use App\Models\HabitoUsuarioRv;
use App\Models\MetaUsuarioRv;
use App\Models\RuedaDeLaVidaUser;
use App\Models\User;
use App\Services\PermisosCuentaInicial;

class RuedaDeLaVidaPolicy
{
    public const PERMISO_USAR = 'rueda_de_la_vida.item_rueda_de_la_vida';

    public const PERMISO_ADMINISTRAR = 'rueda_de_la_vida.gestionar';

    public function usar(User $usuario): bool
    {
        return PermisosCuentaInicial::tiene($usuario, self::PERMISO_USAR);
    }

    public function administrar(User $usuario): bool
    {
        return PermisosCuentaInicial::tiene($usuario, self::PERMISO_ADMINISTRAR);
    }

    public function accederARegistroPropio(User $usuario, RuedaDeLaVidaUser|MetaUsuarioRv|HabitoUsuarioRv $registro): bool
    {
        $rueda = match (true) {
            $registro instanceof RuedaDeLaVidaUser => $registro,
            $registro instanceof MetaUsuarioRv => $registro->ruedaDeLaVida,
            $registro instanceof HabitoUsuarioRv => $registro->meta?->ruedaDeLaVida,
        };

        return $rueda !== null && (int) $rueda->usuario_id === (int) $usuario->getKey();
    }
}
