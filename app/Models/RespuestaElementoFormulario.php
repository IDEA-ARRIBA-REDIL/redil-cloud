<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RespuestaElementoFormulario extends Model
{
    use HasFactory;

    protected $table = 'respuestas_formulario_elemento_compra';

    protected $guarded = [];

    public const COLUMNAS_POR_TIPO = [
        'corta' => 'respuesta_texto_corto',
        'larga' => 'respuesta_texto_largo',
        'si_no' => 'respuesta_si_no',
        'unica_respuesta' => 'respuesta_unica',
        'multiple_respuesta' => 'respuesta_multiple',
        'fecha' => 'respuesta_fecha',
        'numero' => 'respuesta_numero',
        'moneda' => 'respuesta_moneda',
        'archivo' => 'url_archivo',
        'imagen' => 'url_foto',
    ];

    public function valorParaFormulario(): mixed
    {
        $tipo = $this->elemento?->tipoElemento?->clase;
        $columna = self::COLUMNAS_POR_TIPO[$tipo] ?? null;
        $valor = $columna ? $this->getAttribute($columna) : null;

        if ($tipo === 'multiple_respuesta' && filled($valor)) {
            $valores = json_decode($valor, true);

            return is_array($valores) ? $valores : explode(',', $valor);
        }

        return $valor;
    }

    public function valorParaInforme(): ?string
    {
        $valor = $this->valorParaFormulario();
        if ($valor === null) {
            return null;
        }

        return match ($this->elemento->tipoElemento->clase) {
            'si_no' => (bool) $valor ? 'Sí' : 'No',
            'unica_respuesta' => (string) ($this->elemento->opciones->find($valor)?->valor_texto ?? $valor),
            'multiple_respuesta' => collect($valor)
                ->map(fn ($id): string => (string) ($this->elemento->opciones->find($id)?->valor_texto ?? $id))->join(', '),
            'archivo' => tenant_asset('archivos/actividades/'.$valor),
            'imagen' => tenant_asset('img/actividades/respuesta-formularios/'.$valor),
            default => (string) $valor,
        };
    }

    /**
     * Define la relación: Una respuesta pertenece a un Elemento del formulario.
     * Esto le permite a Laravel encontrar la pregunta asociada a esta respuesta.
     */
    public function elemento(): BelongsTo
    {
        // El segundo parámetro 'elemento_formulario_actividad_id' es la llave foránea en la tabla 'respuestas_formulario_elemento_compra'
        return $this->belongsTo(ElementoFormularioActividad::class, 'elemento_formulario_actividad_id');
    }

    /**
     * Opcional: Relación para encontrar el usuario que dio la respuesta.
     */
    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Opcional: Relación para encontrar la compra asociada.
     */
    public function compra(): BelongsTo
    {
        return $this->belongsTo(Compra::class, 'compra_id');
    }
}
