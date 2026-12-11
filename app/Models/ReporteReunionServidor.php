<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class ReporteReunionServidor extends Model
{
    use HasFactory;

    public const ESTADO_CONFIRMADO = 'confirmado';

    public const ESTADO_PENDIENTE = 'pendiente';

    public const ESTADO_RECHAZADO = 'rechazado';

    protected $table = 'reporte_reunion_servidores';

    protected $fillable = [
        'reporte_reunion_id',
        'reporte_reunion_oficio_id',
        'user_id',
        'estado',
        'motivo_rechazo',
        'asignado_por',
        'notificado_at',
        'respondido_at',
        'token_respuesta',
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
            'notificado_at' => 'datetime',
            'respondido_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $servidor): void {
            if (empty($servidor->token_respuesta)) {
                $servidor->token_respuesta = Str::random(64);
            }
        });
    }

    public function reporteReunion(): BelongsTo
    {
        return $this->belongsTo(ReporteReunion::class, 'reporte_reunion_id');
    }

    public function oficio(): BelongsTo
    {
        return $this->belongsTo(ReporteReunionOficio::class, 'reporte_reunion_oficio_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function asignadoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'asignado_por');
    }

    public function colorEstado(): string
    {
        return match ($this->estado) {
            self::ESTADO_CONFIRMADO => 'success',
            self::ESTADO_RECHAZADO => 'danger',
            default => 'warning',
        };
    }

    public function etiquetaEstado(): string
    {
        return match ($this->estado) {
            self::ESTADO_CONFIRMADO => 'Confirmado',
            self::ESTADO_RECHAZADO => 'Rechazado',
            default => 'Pendiente',
        };
    }

    public function rangoHorarioPropio(): ?string
    {
        if (! $this->hora_inicio && ! $this->hora_fin) {
            return null;
        }

        $inicio = $this->hora_inicio ? substr((string) $this->hora_inicio, 0, 5) : '--:--';
        $fin = $this->hora_fin ? substr((string) $this->hora_fin, 0, 5) : '--:--';

        return "{$inicio} - {$fin}";
    }

    public function rangoHorarioEfectivo(): ?string
    {
        return $this->rangoHorarioPropio()
            ?? $this->oficio?->rangoHorarioFormateado()
            ?? $this->oficio?->bloque?->rangoHorarioFormateado();
    }
}
