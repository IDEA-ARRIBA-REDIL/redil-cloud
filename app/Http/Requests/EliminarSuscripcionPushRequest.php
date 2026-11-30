<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class EliminarSuscripcionPushRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'endpoint' => ['required', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'endpoint.required' => 'El navegador debe enviar un identificador de suscripción.',
            'endpoint.string' => 'El identificador de suscripción debe ser una dirección de texto.',
            'endpoint.max' => 'La dirección de suscripción es demasiado larga.',
        ];
    }
}
