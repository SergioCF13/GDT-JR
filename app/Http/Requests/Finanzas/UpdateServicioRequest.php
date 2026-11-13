<?php

namespace App\Http\Requests\Finanzas;

use App\Models\Servicio;
use Illuminate\Validation\Rule;

class UpdateServicioRequest extends StoreServicioRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdministrator() ?? false;
    }

    public function rules(): array
    {
        $service = $this->route('servicio');

        return [
            ...parent::rules(),
            'cliente_id' => [
                'required',
                'integer',
                Rule::exists('clientes', 'id')->where(fn ($query) => $query
                    ->where('is_active', true)
                    ->orWhere('id', $service instanceof Servicio ? $service->cliente_id : 0)),
            ],
            'maquinaria_id' => [
                'required',
                'integer',
                Rule::exists('maquinarias', 'id')->where(fn ($query) => $query
                    ->whereNot('status', 'inactiva')
                    ->orWhere('id', $service instanceof Servicio ? $service->maquinaria_id : 0)),
            ],
        ];
    }
}
