<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ReporteReunionOficio extends Model
{
    use HasFactory;

    protected $table = 'reporte_reunion_oficios';

    protected $fillable = [
        'reporte_reunion_bloque_id',
        'nombre',
        'cantidad_sugerida',
        'duracion_minutos',
        'hora_inicio',
        'hora_fin',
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

    public function rangoHorarioFormateado(): ?string
    {
        if (! $this->hora_inicio && ! $this->hora_fin) {
            return null;
        }

        $inicio = $this->hora_inicio ? substr((string) $this->hora_inicio, 0, 5) : '--:--';
        $fin = $this->hora_fin ? substr((string) $this->hora_fin, 0, 5) : '--:--';

        return "{$inicio} - {$fin}";
    }

    public function bloque(): BelongsTo
    {
        return $this->belongsTo(ReporteReunionBloque::class, 'reporte_reunion_bloque_id');
    }

    public function servidores(): HasMany
    {
        return $this->hasMany(ReporteReunionServidor::class, 'reporte_reunion_oficio_id')
            ->orderBy('id');
    }
}
