<?php

namespace App\Http\Requests\Catalogs;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MaquinariaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdministrator() ?? false;
    }

    public function rules(): array
    {
        $id = $this->route('maquinaria');

        return [
            'name' => ['required', 'string', 'max:160'],
            'type' => ['required', 'string', 'max:100'],
            'brand' => ['nullable', 'string', 'max:100'],
            'model' => ['nullable', 'string', 'max:100'],
            'identifier' => ['nullable', 'string', 'max:80', Rule::unique('maquinarias', 'identifier')->ignore($id)],
            'description' => ['nullable', 'string', 'max:5000'],
            'status' => ['required', Rule::in(['disponible', 'trabajando', 'mantenimiento', 'inactiva'])],
        ];
    }
}
