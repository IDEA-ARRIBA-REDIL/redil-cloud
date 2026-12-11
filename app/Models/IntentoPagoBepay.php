<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class IntentoPagoBepay extends Model
{
    protected $table = 'intentos_pago_bepay';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'cuenta_id' => 'integer',
            'importe' => 'decimal:2',
            'cupo_liberado' => 'boolean',
            'ultima_consulta_at' => 'datetime',
            'correo_confirmado_at' => 'datetime',
        ];
    }

    public function pago(): BelongsTo
    {
        return $this->belongsTo(Pago::class);
    }
}
