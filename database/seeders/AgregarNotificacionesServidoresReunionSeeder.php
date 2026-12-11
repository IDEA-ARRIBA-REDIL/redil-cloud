<?php

namespace Database\Seeders;

use App\Models\TipoNotificacion;
use Illuminate\Database\Seeder;

class AgregarNotificacionesServidoresReunionSeeder extends Seeder
{
    public function run(): void
    {
        TipoNotificacion::firstOrCreate(
            ['slug' => TipoNotificacion::SERVICIO_REUNION_ASIGNADO],
            [
                'modulo' => 'Reuniones',
                'titulo' => 'Nuevo servicio asignado',
                'descripcion' => 'Notifica al servidor en la campana y por push cuando se le asigna un servicio o se notifican nuevos cambios en una reunión.',
                'alcance' => [TipoNotificacion::ALCANCE_INDIVIDUAL],
                'activo' => true,
            ]
        );
    }
}
