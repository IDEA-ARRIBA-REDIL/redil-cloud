<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class PlantillaEstructuraReunion extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $table = 'plantillas_estructura_reunion';

    protected $fillable = [
        'nombre',
        'descripcion',
        'activa',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'activa' => 'boolean',
        ];
    }

    public function bloques(): HasMany
    {
        return $this->hasMany(PlantillaBloqueReunion::class, 'plantilla_estructura_reunion_id')
            ->orderBy('orden')
            ->orderBy('id');
    }
}
