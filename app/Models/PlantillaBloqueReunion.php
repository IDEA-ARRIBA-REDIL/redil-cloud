<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PlantillaBloqueReunion extends Model
{
    use HasFactory;

    public const TIPO_ANTES = 'antes';

    public const TIPO_DURANTE = 'durante';

    public const TIPO_DESPUES = 'despues';

    public const TIPO_MANUAL = 'manual';

    protected $table = 'plantilla_bloques_reunion';

    protected $fillable = [
        'plantilla_estructura_reunion_id',
        'nombre',
        'orden',
        'tipo_horario',
        'minutos_antes',
        'duracion_minutos',
        'indicaciones',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'orden' => 'integer',
            'minutos_antes' => 'integer',
            'duracion_minutos' => 'integer',
        ];
    }

    public function etiquetaTipoHorario(): string
    {
        return match ($this->tipo_horario) {
            self::TIPO_ANTES => 'Antes',
            self::TIPO_DESPUES => 'Después',
            self::TIPO_MANUAL => 'Paralelo / Manual',
            default => 'Durante',
        };
    }

    public function plantilla(): BelongsTo
    {
        return $this->belongsTo(PlantillaEstructuraReunion::class, 'plantilla_estructura_reunion_id');
    }

    public function oficios(): HasMany
    {
        return $this->hasMany(PlantillaOficioReunion::class, 'plantilla_bloque_reunion_id')
            ->orderBy('orden')
            ->orderBy('id');
    }
}
