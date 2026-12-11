<?php

namespace App\Console\Commands;

use App\Models\IntentoPagoBepay;
use App\Models\Tenant;
use App\Services\BepayActividadService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Throwable;

class VerificarPagosBepay extends Command
{
    protected $signature = 'pagos:verificar-bepay {--tenant= : Identificador de la iglesia}';

    protected $description = 'Consulta los pagos de Actividades que siguen pendientes en BePay.';

    public function handle(BepayActividadService $bepay): int
    {
        if (tenancy()->initialized) {
            return $this->verificar($bepay);
        }

        $resultado = self::SUCCESS;
        Tenant::query()->when($this->option('tenant'), fn ($tenants, $id) => $tenants->whereKey($id))
            ->lazyById()->each(function (Tenant $tenant) use ($bepay, &$resultado): void {
                try {
                    $resultado = max($resultado, $tenant->run(fn () => $this->verificar($bepay)));
                } catch (Throwable $error) {
                    $resultado = self::FAILURE;
                    Log::warning('No se pudo verificar BePay para la iglesia.', ['tenant' => $tenant->id, 'error' => $error::class]);
                }
            });

        return $resultado;
    }

    private function verificar(BepayActividadService $bepay): int
    {
        if (! Schema::hasTable('intentos_pago_bepay')) {
            return self::SUCCESS;
        }

        $resultado = self::SUCCESS;
        IntentoPagoBepay::query()->with('pago.tipoPago', 'pago.estadoPago')
            ->whereRelation('pago.estadoPago', 'estado_pendiente', true)
            ->lazyById()->each(function (IntentoPagoBepay $intento) use ($bepay, &$resultado): void {
                try {
                    $bepay->sincronizar($intento);
                } catch (Throwable $error) {
                    $resultado = self::FAILURE;
                    Log::warning('No se pudo procesar el intento de BePay.', ['intento' => $intento->id, 'error' => $error::class]);
                }
            });

        return $resultado;
    }
}
