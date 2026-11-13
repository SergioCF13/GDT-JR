<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ConfiguracionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdministrator() ?? false;
    }

    public function rules(): array
    {
        return [
            'company_name' => ['required', 'string', 'max:160'],
            'address' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:60'],
            'currency' => ['required', 'string', 'max:10'],
            'opening_balance' => ['required', 'numeric', 'min:0', 'max:999999999999.99', 'decimal:0,2'],
            'logo' => ['nullable', 'image', 'max:2048'],
        ];
    }
}
