<?php

namespace Database\Seeders;

use App\Models\Moneda;
use App\Models\TipoPago;
use App\Services\BepayActividadService;
use App\Services\BepayClient;
use Illuminate\Database\Seeder;
use LogicException;

class BepayTipoPagoSeeder extends Seeder
{
    public function run(): void
    {
        if (! tenancy()->initialized) {
            throw new LogicException('Ejecuta este seeder dentro del tenant que habilitará BePay.');
        }

        $cop = Moneda::query()->where('nombre_corto', BepayClient::MONEDA)->firstOrFail();
        $tipo = TipoPago::query()->firstOrCreate(['key_reservada' => BepayActividadService::METODO], [
            'nombre' => 'BePay',
            'enlace' => BepayClient::API,
            'imagen' => '',
            'cuenta_sap' => '',
            'observaciones' => '',
            'activo' => false,
            'unica_moneda_id' => $cop->id,
            'permite_personas_externas' => true,
        ]);

        foreach ([
            ['En verificación BePay', '#f59e0b', 'estado_pendiente'],
            ['Aprobado BePay', '#15803d', 'estado_final_inscripcion'],
            ['Rechazado BePay', '#b91c1c', 'estado_anulado_inscripcion'],
        ] as [$nombre, $color, $bandera]) {
            $tipo->estadosPago()->firstOrCreate([$bandera => true], [
                'nombre' => $nombre,
                'color' => $color,
                'estado_inicial_defecto' => $bandera === 'estado_pendiente',
                'estado_final_inscripcion' => $bandera === 'estado_final_inscripcion',
                'estado_pendiente' => $bandera === 'estado_pendiente',
                'estado_anulado_inscripcion' => $bandera === 'estado_anulado_inscripcion',
                'imprimir_recibo' => $bandera === 'estado_final_inscripcion',
            ]);
        }
    }
}
