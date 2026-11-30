<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PersonalizacionMenu extends Model
{
    /** @use HasFactory<\Database\Factories\PersonalizacionMenuFactory> */
    use HasFactory;

    protected $table = 'personalizaciones_menu';

    protected $fillable = ['clave', 'nombre', 'icono', 'orden', 'activo'];

    protected function casts(): array
    {
        return ['orden' => 'integer', 'activo' => 'boolean'];
    }
}
