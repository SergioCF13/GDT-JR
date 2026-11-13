<?php

namespace App\Http\Requests\Finanzas;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCobroClienteRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $selectedServices = $this->input('selected_service_ids');
        $amounts = $this->input('amounts');

        if (! is_array($selectedServices) || ! is_array($amounts)) {
            return;
        }

        $payments = [];

        foreach ($selectedServices as $serviceId) {
            $payments[] = [
                'service_id' => $serviceId,
                'amount' => $amounts[$serviceId] ?? null,
            ];
        }

        $this->merge(['payments' => $payments]);
    }

    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'cliente_id' => ['required', 'integer', Rule::exists('clientes', 'id')],
            'payment_date' => ['required', 'date'],
            'payment_method' => ['required', Rule::in(['efectivo', 'transferencia', 'qr', 'deposito'])],
            'reference' => ['nullable', 'string', 'max:120'],
            'observations' => ['nullable', 'string', 'max:5000'],
            'payments' => ['required', 'array', 'min:1', 'max:50'],
            'payments.*.service_id' => [
                'required',
                'integer',
                'distinct',
                Rule::exists('servicios', 'id')->where('cliente_id', $this->input('cliente_id')),
            ],
            'payments.*.amount' => ['required', 'numeric', 'gt:0', 'max:999999999999.99', 'decimal:0,2'],
        ];
    }
}
