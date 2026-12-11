<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class BepayWebhookRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'account_id' => ['required', 'integer', 'min:1'],
            'transaction_ide' => ['required_without:transacton_ide', 'nullable', 'string', 'max:255'],
            'transacton_ide' => ['required_without:transaction_ide', 'nullable', 'string', 'max:255'],
            'transaction_extra2' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'account_id.required' => 'La cuenta de BePay es obligatoria.',
            'transaction_ide.required_without' => 'El IDE de BePay es obligatorio.',
            'transacton_ide.required_without' => 'El IDE de BePay es obligatorio.',
        ];
    }
}
