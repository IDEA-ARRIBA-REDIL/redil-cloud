<?php

namespace Database\Seeders;

use App\Services\GestionAbonosActividad;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;

class PermisosGestionAbonosSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            GestionAbonosActividad::ARCHIVAR_PAGO => 'Archivar intentos de abono fallidos',
            GestionAbonosActividad::CANCELAR_COMPRA => 'Cancelar compras de actividades con abonos',
            GestionAbonosActividad::CANCELAR_INSCRIPCION => 'Cancelar inscripciones de actividades con abonos',
            GestionAbonosActividad::TRASLADAR => 'Trasladar inscripciones y compras de actividades con abonos',
        ] as $nombre => $titulo) {
            Permission::firstOrCreate(['name' => $nombre, 'guard_name' => 'web'], ['titulo' => $titulo, 'descripcion' => $titulo.'.']);
        }
    }
}
