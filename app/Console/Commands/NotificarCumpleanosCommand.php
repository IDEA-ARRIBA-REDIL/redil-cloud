<?php

namespace App\Console\Commands;

use App\Models\Tenant;
use App\Services\NotificarCumpleanos;
use Illuminate\Console\Command;
use Throwable;

class NotificarCumpleanosCommand extends Command
{
    protected $signature = 'notificaciones:cumpleanos
        {--tenant= : Limitar a una iglesia}
        {--programado : Evaluar únicamente los tipos cuya programación cron coincida con el minuto actual}';

    protected $description = 'Genera los avisos de cumpleaños de cada iglesia activa según su programación';

    public function handle(NotificarCumpleanos $avisos): int
    {
        $fecha = now('America/Bogota');
        $respetarProgramacion = (bool) $this->option('programado');
        $tenants = Tenant::query()->where('status', 'active');
        if ($tenant = $this->option('tenant')) {
            $tenants->whereKey($tenant);
        }

        $estado = self::SUCCESS;
        $iglesias = $tenants->get();
        if ($iglesias->isEmpty()) {
            $this->warn('No se encontraron iglesias activas para evaluar avisos de cumpleaños.');

            return self::SUCCESS;
        }

        foreach ($iglesias as $iglesia) {
            try {
                $enviados = $iglesia->run(fn (): int => $avisos->ejecutar($fecha, $respetarProgramacion));
                if (! $respetarProgramacion || $enviados > 0) {
                    $this->info("Avisos de cumpleaños evaluados en {$iglesia->getKey()} (generados: {$enviados}).");
                }
            } catch (Throwable $exception) {
                report($exception);
                $this->error('No se pudieron generar los avisos de cumpleaños de '.$iglesia->getKey().'.');
                $estado = self::FAILURE;
            }
        }

        return $estado;
    }
}
