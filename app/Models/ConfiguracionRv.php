<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ConfiguracionRv extends Model
{
    use HasFactory;

    protected $table = 'configuracion_rv';

    protected $guarded = [];

    protected $attributes = [
        'nombre_general' => 'Rueda de la Vida',
        'label_promedio_general' => 'Promedio',
        'nombre_metas' => 'Metas',
        'nombre_habitos' => 'Hábitos',
        'titulo_vista_final' => 'Creación exitosa',
        'label_btn_vista_final' => 'Salir',
        'url_vista_final' => 'dashboard',
        'mensaje_vista_final' => 'Has finalizado tu Rueda de la Vida.',
        'promedio_general' => 6,
        'max_metas' => 5,
        'max_habitos_por_meta' => 5,
        'periodicidad' => 30,
    ];

    public static function actual(): self
    {
        return self::query()->orderBy('id')->first() ?? new self;
    }
}
