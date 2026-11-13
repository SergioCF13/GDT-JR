<?php

namespace App\Http\Requests\Finanzas;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreEgresoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'expense_date' => ['required', 'date'],
            'category' => ['required', Rule::in([
                'sueldos',
                'repuestos',
                'accesorios',
                'combustible',
                'aceites',
                'mantenimiento',
                'reparaciones',
                'transporte',
                'alimentacion',
                'otros',
            ])],
            'description' => ['required', 'string', 'max:255'],
            'amount' => ['required', 'numeric', 'gt:0', 'max:999999999999.99', 'decimal:0,2'],
            'beneficiary' => ['nullable', 'string', 'max:160'],
            'maquinaria_id' => ['nullable', 'integer', Rule::exists('maquinarias', 'id')],
            'payment_method' => ['required', Rule::in(['efectivo', 'transferencia', 'qr', 'deposito'])],
            'reference' => ['nullable', 'string', 'max:120'],
            'observations' => ['nullable', 'string', 'max:5000'],
        ];
    }
}
