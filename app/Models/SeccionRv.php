<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class SeccionRv extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $table = 'secciones_rv';

    protected $guarded = [];

    public function tipoSeccion(): BelongsTo
    {
        return $this->belongsTo(TipoSeccionRv::class);
    }

    public function campos(): HasMany
    {
        return $this->hasMany(CampoSeccionRv::class, 'seccion_rv_id')->orderBy('orden')->orderBy('id');
    }

    public function maximoCalificacion(): int
    {
        return min(10, max(0, (int) ($this->max ?? 10)));
    }

    public function metas(): HasMany
    {
        return $this->hasMany(Metas::class);
    }
}
