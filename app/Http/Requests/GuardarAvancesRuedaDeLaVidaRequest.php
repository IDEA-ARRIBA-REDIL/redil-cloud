<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class GuardarAvancesRuedaDeLaVidaRequest extends FormRequest
{
    public function rules(): array
    {
        if ($this->route('habito') !== null) {
            return ['puntaje' => ['required', 'integer', 'between:0,10']];
        }

        return [
            'puntajes' => ['required', 'array'],
            'puntajes.*' => ['required', 'integer', 'between:0,10'],
        ];
    }

    public function messages(): array
    {
        return [
            'puntaje.between' => 'El puntaje debe estar entre 0 y 10.',
            'puntajes.required' => 'Envía al menos un puntaje para registrar el avance.',
            'puntajes.*.between' => 'Cada puntaje debe estar entre 0 y 10.',
        ];
    }
}
