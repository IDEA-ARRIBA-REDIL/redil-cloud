<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class CampoTiempoConDios extends Model
{
    use HasFactory;

    protected $table = 'campos_tiempo_con_dios';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'requerido' => 'boolean',
            'activo' => 'boolean',
            'orden' => 'integer',
        ];
    }

    public function scopeActivos(Builder $query): Builder
    {
        return $query->where('activo', true);
    }

    public function seccion(): BelongsTo
    {
        return $this->belongsTo(SeccionTiempoConDios::class, 'seccion_tiempo_con_dios_id');
    }

    public function tipo(): BelongsTo
    {
        return $this->belongsTo(TipoCampoTiempoConDios::class, 'tipo_campo_tiempo_con_dios_id');
    }

    public function tiempoConDios(): BelongsToMany
    {
        return $this->belongsToMany(TiempoConDios::class, 'campo_tiempo_con_dios', 'campo_tiempo_con_dios_id', 'tiempo_con_dios_id')
            ->withPivot('valor')
            ->withTimestamps();
    }

    public function getImagenUrlAttribute(): ?string
    {
        if ($this->url_imagen && $this->url_imagen !== '') {
            return tenant_asset('img/tiempo-con-dios/'.$this->url_imagen);
        }

        return null;
    }
}
