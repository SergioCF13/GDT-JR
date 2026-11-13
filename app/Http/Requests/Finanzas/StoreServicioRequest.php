<?php

namespace App\Http\Requests\Finanzas;

use App\Services\Finanzas\ImporteDecimal;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreServicioRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'cliente_id' => ['required', 'integer', Rule::exists('clientes', 'id')->where('is_active', true)],
            'maquinaria_id' => ['required', 'integer', Rule::exists('maquinarias', 'id')->whereNot('status', 'inactiva')],
            'work_date' => ['required', 'date'],
            'service_type' => ['required', 'string', 'max:120'],
            'location' => ['nullable', 'string', 'max:160'],
            'quantity' => ['required', 'numeric', 'gt:0', 'max:1000000', 'decimal:0,3'],
            'unit' => ['required', 'string', 'max:40'],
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
