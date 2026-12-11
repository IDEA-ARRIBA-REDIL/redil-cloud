<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Pago extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'pagos';

    protected $guarded = [];

    protected $casts = [
        'gateway_response' => 'array', 'valor' => 'decimal:2', 'comision' => 'decimal:2', 'valor_neto' => 'decimal:2',
        'abono_vencido_at' => 'datetime', 'abono_archivado_at' => 'datetime',
    ];

    public function scopeAprobadosParaInscripcion(Builder $query): Builder
    {
        return $query->where('pagos.anulado_pdp', false)
            ->whereHas('estadoPago', fn (Builder $estado): Builder => $estado->where('estado_final_inscripcion', true)
                ->where('estado_anulado_inscripcion', false)->where('estado_pendiente', false));
    }

    public function scopeIntentosDeAbonoVigentes(Builder $query): Builder
    {
        return $query->where('pagos.anulado_pdp', false)->whereNull('pagos.abono_vencido_at')
            ->where(fn (Builder $pago): Builder => $pago->whereNull('pagos.tipo_pago_id')->orWhereRelation('estadoPago', 'estado_pendiente', true));
    }

    public function compra(): BelongsTo
    {
        return $this->belongsTo(Compra::class);
    }

    public function estadoPago(): BelongsTo
    {
        return $this->belongsTo(EstadoPago::class, 'estado_pago_id');
    }

    public function estadoParaInforme(): ?object
    {
        if ($this->abono_vencido_at) {
            return (object) ['nombre' => 'Intento vencido', 'color' => '#495057'];
        }

        return $this->anulado_pdp
            ? (object) ['nombre' => 'Anulado en punto de pago', 'color' => '#dc3545']
            : $this->estadoPago;
    }

    public function tipoPago(): BelongsTo
    {
        return $this->belongsTo(TipoPago::class, 'tipo_pago_id');
    }

    public function moneda(): BelongsTo
    {
        return $this->belongsTo(Moneda::class, 'moneda_id');
    }

    public function historialModificaciones()
    {
        return $this->hasMany(HistorialModificacionPago::class, 'pago_id');
    }

    public function caja(): BelongsTo
    {
        return $this->belongsTo(Caja::class, 'registro_caja_id');
    }

    public function matricula(): HasOne
    {
        return $this->hasOne(Matricula::class, 'pago_id');
    }

    public function actividadCategoria(): BelongsTo
    {
        return $this->belongsTo(ActividadCategoria::class, 'actividad_categoria_id');
    }
}
