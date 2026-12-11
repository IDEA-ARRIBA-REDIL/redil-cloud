<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RecuperarCompraAbonosRequest extends FormRequest
{
    protected $errorBag = 'consultaCompraAbonos';

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'compra_id' => ['required', 'integer', 'min:1'],
            'email' => ['required', 'email', 'max:100'],
            'desde_carrito' => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'compra_id.required' => 'Escribe el número de compra.',
            'compra_id.integer' => 'Escribe el número de compra con dígitos.',
            'compra_id.min' => 'Escribe un número de compra mayor que cero.',
            'email.required' => 'Escribe el correo registrado en la compra.',
            'email.email' => 'Escribe un correo electrónico válido.',
            'email.max' => 'El correo debe tener como máximo 100 caracteres.',
        ];
    }
}
