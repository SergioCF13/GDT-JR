<?php

namespace App\Http\Requests\Finanzas;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePagoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'payment_date' => ['required', 'date'],
            'amount' => ['required', 'numeric', 'gt:0', 'max:999999999999.99', 'decimal:0,2'],
            'payment_method' => ['required', Rule::in(['efectivo', 'transferencia', 'qr', 'deposito'])],
            'reference' => ['nullable', 'string', 'max:120'],
            'payment_type' => ['sometimes', Rule::in(['anticipo', 'pago'])],
        ];
    }
}
