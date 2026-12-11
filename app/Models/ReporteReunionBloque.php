<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ReporteReunionBloque extends Model
{
    use HasFactory;

    public const TIPO_ANTES = 'antes';

    public const TIPO_DURANTE = 'durante';

    public const TIPO_DESPUES = 'despues';

    public const TIPO_MANUAL = 'manual';

    protected $table = 'reporte_reunion_bloques';

    protected $fillable = [
        'reporte_reunion_id',
        'nombre',
        'orden',
        'plantilla_bloque_origen_id',
        'tipo_horario',
        'minutos_antes',
        'duracion_minutos',
        'hora_inicio',
        'hora_fin',
        'indicaciones',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'orden' => 'integer',
            'plantilla_bloque_origen_id' => 'integer',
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

    public function colorTipoHorario(): string
    {
        return match ($this->tipo_horario) {
            self::TIPO_ANTES => 'info',
            self::TIPO_DESPUES => 'warning',
            self::TIPO_MANUAL => 'secondary',
            default => 'primary',
        };
    }

    public function rangoHorarioFormateado(): ?string
    {
        if (! $this->hora_inicio && ! $this->hora_fin) {
            return null;
        }

        $inicio = $this->hora_inicio ? substr((string) $this->hora_inicio, 0, 5) : '--:--';
        $fin = $this->hora_fin ? substr((string) $this->hora_fin, 0, 5) : '--:--';

        return "{$inicio} - {$fin}";
    }

    public function reporteReunion(): BelongsTo
    {
        return $this->belongsTo(ReporteReunion::class, 'reporte_reunion_id');
    }

    public function oficios(): HasMany
    {
        return $this->hasMany(ReporteReunionOficio::class, 'reporte_reunion_bloque_id')
            ->orderBy('orden')
            ->orderBy('id');
    }
}
