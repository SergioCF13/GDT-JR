<?php

namespace App\Http\Requests\Finanzas;

use App\Services\Finanzas\ImporteDecimal;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCompraRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'proveedor_id' => ['required', 'integer', Rule::exists('proveedores', 'id')->where('is_active', true)],
            'maquinaria_id' => ['nullable', 'integer', Rule::exists('maquinarias', 'id')],
            'purchase_date' => ['required', 'date'],
            'item_name' => ['required', 'string', 'max:160'],
            'description' => ['nullable', 'string', 'max:5000'],
            'quantity' => ['required', 'numeric', 'gt:0', 'max:1000000', 'decimal:0,3'],
            'unit_price' => ['required', 'numeric', 'gt:0', 'max:1000000', 'decimal:0,2'],
            'observations' => ['nullable', 'string', 'max:5000'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $total = ImporteDecimal::multiplicarCantidadPorPrecio(
                (string) $this->input('quantity'),
                (string) $this->input('unit_price')
            );

            if ($total === '0.00') {
                $validator->errors()->add('quantity', 'El importe total debe ser al menos Bs 0,01.');
            } elseif (ImporteDecimal::aUnidades($total, 2) > 99999999999999) {
                $validator->errors()->add('quantity', 'El importe total excede el máximo permitido.');
            }
        });
    }
}
