<?php

namespace Database\Seeders;

use App\Models\TipoNotificacion;
use Illuminate\Database\Seeder;

class AgregarNotificacionesCumpleanosSeeder extends Seeder
{
    public function run(): void
    {
        $textos = [
            TipoNotificacion::CUMPLEANOS_PERSONAL => ['¡Feliz cumpleaños!', 'Felicitación a la persona en la bandeja y por push.'],
            TipoNotificacion::CUMPLEANOS_MINISTERIAL => ['Cumpleaños en tu escala ministerial', 'Aviso en la bandeja de todos sus líderes.'],
        ];

        foreach (TipoNotificacion::ALCANCES_CUMPLEANOS as $slug => $alcance) {
            [$titulo, $descripcion] = $textos[$slug];
            TipoNotificacion::firstOrCreate(['slug' => $slug], [
                'modulo' => 'Cumpleaños',
                'titulo' => $titulo,
                'descripcion' => $descripcion,
                'alcance' => [$alcance],
                'activo' => true,
            ]);
        }
    }
}
