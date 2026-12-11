<?php

namespace App\Http\Requests;

use App\Services\GestionAbonosActividad;
use Illuminate\Foundation\Http\FormRequest;

class GestionarAbonoActividadRequest extends FormRequest
{
    public function authorize(): bool
    {
        $permiso = match ($this->route()?->getName()) {
            'abonos.gestion.archivar' => GestionAbonosActividad::ARCHIVAR_PAGO,
            'abonos.gestion.cancelarCompra' => GestionAbonosActividad::CANCELAR_COMPRA,
            'abonos.gestion.cancelarInscripcion' => GestionAbonosActividad::CANCELAR_INSCRIPCION,
            'abonos.gestion.trasladar' => GestionAbonosActividad::TRASLADAR,
            default => null,
        };

        return $permiso && GestionAbonosActividad::puede($this->user(), $permiso);
    }

    public function rules(): array
    {
        return [
            'motivo' => ['required', 'string', 'max:500'],
            ...($this->routeIs('abonos.gestion.trasladar') ? [
                'inscrito' => ['required', 'string', 'max:200'],
                'comprador' => ['nullable', 'string', 'max:200'],
            ] : []),
        ];
    }

    public function messages(): array
    {
        return [
            'motivo.required' => 'Escribe el motivo para guardar la operación en el historial.',
            'inscrito.required' => 'Escribe la identificación de la persona que recibirá la inscripción.',
        ];
    }
}
