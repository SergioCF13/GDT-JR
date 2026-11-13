<?php

namespace App\Http\Requests\Reportes;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FiltrosReporteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdministrator() ?? false;
    }

    public function rules(): array
    {
        return [
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
            'direction' => ['nullable', Rule::in(['ingreso', 'egreso'])],
            'category' => ['nullable', 'string', 'max:100'],
            'cliente_id' => ['nullable', 'integer', Rule::exists('clientes', 'id')],
            'maquinaria_id' => ['nullable', 'integer', Rule::exists('maquinarias', 'id')],
        ];
    }
}
