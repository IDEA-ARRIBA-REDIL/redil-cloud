<?php

namespace App\Http\Requests;

use App\Services\FormularioAbonoService;
use Illuminate\Foundation\Http\FormRequest;

class ActualizarFormularioCompraAbonoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return app(FormularioAbonoService::class)->permiteEditarCompra($this->route('compra'), $this->route('actividad'));
    }

    public function rules(): array
    {
        $inscripcion = $this->route('compra')->inscripciones()->oldest('id')->firstOrFail();
        $actividad = $this->route('actividad');
        $formulario = app(FormularioAbonoService::class);

        return [
            'inscripcion_id' => ['required', 'integer', 'min:1'],
            'version' => ['required', 'integer', 'min:0'],
            ...$formulario->reglas($formulario->elementos($actividad), $inscripcion),
            ...$formulario->reglasAdicionales($actividad),
        ];
    }

    public function attributes(): array
    {
        $formulario = app(FormularioAbonoService::class);

        return $formulario->atributos($formulario->elementos($this->route('actividad')));
    }

    protected function getRedirectUrl(): string
    {
        return route('carrito.formulario', ['compra' => $this->route('compra'), 'actividad' => $this->route('actividad')]);
    }
}
