<?php

namespace App\Console\Commands;

use App\Models\Tenant;
use App\Services\NotificarCumpleanos;
use Illuminate\Console\Command;
use Throwable;

class NotificarCumpleanosCommand extends Command
{
    protected $signature = 'notificaciones:cumpleanos {--tenant= : Limitar a una iglesia}';

    protected $description = 'Genera los avisos diarios de cumpleaños de cada iglesia activa';

    public function handle(NotificarCumpleanos $avisos): int
    {
        $fecha = now('America/Bogota');
        $tenants = Tenant::query()->where('status', 'active');
        if ($tenant = $this->option('tenant')) {
            $tenants->whereKey($tenant);
        }

        $estado = self::SUCCESS;
        foreach ($tenants->get() as $iglesia) {
            try {
                $iglesia->run(fn () => $avisos->ejecutar($fecha));
            } catch (Throwable $exception) {
                report($exception);
                $this->error('No se pudieron generar los avisos de cumpleaños de '.$iglesia->getKey().'.');
                $estado = self::FAILURE;
            }
        }

        return $estado;
    }
}
