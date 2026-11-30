<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TipoSeccionRv extends Model
{
    use HasFactory;

    protected $table = 'tipos_seccion_rv';

    protected $guarded = [];

    public function seccion(): HasMany
    {
        return $this->hasMany(SeccionRv::class, 'tipo_seccion_id');
    }
}
