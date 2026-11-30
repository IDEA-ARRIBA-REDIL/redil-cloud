<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SeccionTiempoConDios extends Model
{
    use HasFactory;

    protected $table = 'secciones_tiempo_con_dios';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'activo' => 'boolean',
            'orden' => 'integer',
        ];
    }

    public function scopeActivas(Builder $query): Builder
    {
        return $query->where('activo', true);
    }

    public function campos(): HasMany
    {
        return $this->hasMany(CampoTiempoConDios::class, 'seccion_tiempo_con_dios_id');
    }

    public function camposActivos(): HasMany
    {
        return $this->hasMany(CampoTiempoConDios::class, 'seccion_tiempo_con_dios_id')
            ->where('activo', true)
            ->orderBy('orden', 'asc');
    }
}
