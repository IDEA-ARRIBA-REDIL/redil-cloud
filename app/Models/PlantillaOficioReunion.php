<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlantillaOficioReunion extends Model
{
    use HasFactory;

    protected $table = 'plantilla_oficios_reunion';

    protected $fillable = [
        'plantilla_bloque_reunion_id',
        'nombre',
        'cantidad_sugerida',
        'duracion_minutos',
        'orden',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'cantidad_sugerida' => 'integer',
            'duracion_minutos' => 'integer',
            'orden' => 'integer',
        ];
    }

    public function bloque(): BelongsTo
    {
        return $this->belongsTo(PlantillaBloqueReunion::class, 'plantilla_bloque_reunion_id');
    }
}
