<?php

namespace App\Http\Requests;

use App\Rules\EndpointSuscripcionPush;
use Illuminate\Foundation\Http\FormRequest;

class GuardarSuscripcionPushRequest extends FormRequest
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
     * @return array<string, array<int, string|EndpointSuscripcionPush>>
     */
    public function rules(): array
    {
        return [
            'endpoint' => ['bail', 'required', 'string', 'max:500', new EndpointSuscripcionPush],
            'keys.p256dh' => ['required', 'string', 'regex:/\A[A-Za-z0-9_-]{87}=?\z/'],
            'keys.auth' => ['required', 'string', 'regex:/\A[A-Za-z0-9_-]{22}={0,2}\z/'],
            'content_encoding' => ['sometimes', 'required', 'string', 'in:aes128gcm,aesgcm'],
        ];
    }

    public function messages(): array
    {
        return [
            'endpoint.required' => 'El navegador debe enviar un identificador de suscripción.',
            'endpoint.string' => 'El identificador de suscripción debe ser una dirección de texto.',
            'endpoint.max' => 'La dirección de suscripción es demasiado larga.',
            'keys.p256dh' => 'La clave pública de la suscripción no es válida.',
            'keys.auth' => 'La clave de autenticación de la suscripción no es válida.',
            'content_encoding' => 'El formato de cifrado de la suscripción no está admitido.',
        ];
    }
}
