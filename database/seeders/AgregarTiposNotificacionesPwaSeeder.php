<?php

namespace Database\Seeders;

use App\Models\TipoNotificacion;
use Illuminate\Database\Seeder;

class AgregarTiposNotificacionesPwaSeeder extends Seeder
{
    public function run(): void
    {
        $notificaciones = [
            'grupo_creado' => [
                'modulo' => 'Grupos',
                'titulo' => 'Nuevo grupo registrado',
                'descripcion' => 'Notifica cuando se crea un nuevo grupo en el sistema.',
                'alcance' => [TipoNotificacion::ALCANCE_ESCALA_MINISTERIAL],
            ],
            'grupo_reporte_finalizado' => [
                'modulo' => 'Grupos',
                'titulo' => 'Reporte de grupo finalizado',
                'descripcion' => 'Avisa a los líderes directos cuando se finaliza un reporte de grupo.',
                'alcance' => [TipoNotificacion::ALCANCE_MINISTERIO_DIRECTO],
            ],
        ];

        if (! TipoNotificacion::where('slug', TipoNotificacion::CREAR_PERSONA_LEGADO)->exists()) {
            $notificaciones[TipoNotificacion::CREAR_PERSONA] = [
                'modulo' => 'Asistentes',
                'titulo' => 'Nueva Persona Registrada',
                'descripcion' => 'Notifica cuando un líder registra a una nueva persona en su red o sistema.',
                'alcance' => [TipoNotificacion::ALCANCE_ESCALA_MINISTERIAL],
            ];
        }

        foreach ($notificaciones as $slug => $notificacion) {
            TipoNotificacion::firstOrCreate(['slug' => $slug], $notificacion + ['activo' => true]);
        }
    }
}
