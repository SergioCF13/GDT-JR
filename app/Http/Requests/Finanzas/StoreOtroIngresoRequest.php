<?php

namespace App\Http\Requests\Finanzas;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreOtroIngresoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'income_date' => ['required', 'date'],
            'category' => ['required', 'string', 'max:100'],
            'description' => ['required', 'string', 'max:255'],
            'amount' => ['required', 'numeric', 'gt:0', 'max:999999999999.99', 'decimal:0,2'],
            'payer' => ['nullable', 'string', 'max:160'],
            'payment_method' => ['required', Rule::in(['efectivo', 'transferencia', 'qr', 'deposito'])],
            'reference' => ['nullable', 'string', 'max:120'],
            'observations' => ['nullable', 'string', 'max:5000'],
        ];
    }
}
