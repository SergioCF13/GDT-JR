<?php

namespace App\Http\Requests\Finanzas;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePeriodoPagoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdministrator() ?? false;
    }

    public function rules(): array
    {
        return [
            'trabajador_id' => ['required', 'integer', Rule::exists('trabajadores', 'id')->where('is_active', true)],
            'period_start' => ['required', 'date'],
            'period_end' => ['required', 'date', 'after_or_equal:period_start'],
            'agreed_amount' => ['required', 'numeric', 'min:0', 'max:999999999999.99', 'decimal:0,2'],
            'deductions' => ['required', 'numeric', 'min:0', 'max:999999999999.99', 'decimal:0,2'],
            'observations' => ['nullable', 'string', 'max:5000'],
        ];
    }
}
