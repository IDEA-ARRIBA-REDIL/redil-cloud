<?php

namespace App\Http\Requests;

use App\Services\FormularioAbonoService;
use Illuminate\Foundation\Http\FormRequest;

class ActualizarFormularioTrasladoAbonoRequest extends FormRequest
{
    public function authorize(): bool
    {
        $inscripcion = $this->route('inscripcion');

        return $this->hasValidSignature() && $inscripcion->compra?->gestion_abonos && $inscripcion->abono_version_traslado > 0
            && (int) $this->query('version') === $inscripcion->abono_version_traslado;
    }

    public function rules(): array
    {
        $inscripcion = $this->route('inscripcion');
        $formulario = app(FormularioAbonoService::class);

        return $formulario->reglas($formulario->elementos($inscripcion->categoriaActividad->actividad), $inscripcion);
    }

    public function attributes(): array
    {
        $formulario = app(FormularioAbonoService::class);

        return $formulario->atributos($formulario->elementos($this->route('inscripcion')->categoriaActividad->actividad));
    }
}
