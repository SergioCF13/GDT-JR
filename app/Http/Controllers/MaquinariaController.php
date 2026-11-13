<?php

namespace App\Http\Controllers;

use App\Http\Requests\Catalogs\MaquinariaRequest;
use App\Models\Maquinaria;
use Illuminate\Http\RedirectResponse;

class MaquinariaController extends CatalogController
{
    protected string $modelClass = Maquinaria::class;

    protected string $catalogName = 'Maquinaria';

    protected string $routeName = 'maquinarias';

    protected string $primaryLabel = 'Maquinaria';

    protected string $inactiveAttribute = 'status';

    protected mixed $inactiveValue = 'inactiva';

    protected array $fields = [
        'name' => ['label' => 'Nombre', 'required' => true],
        'type' => ['label' => 'Tipo', 'required' => true],
        'brand' => ['label' => 'Marca'],
        'model' => ['label' => 'Modelo'],
        'identifier' => ['label' => 'Identificación o placa'],
        'description' => ['label' => 'Descripción', 'type' => 'textarea'],
        'status' => [
            'label' => 'Estado',
            'type' => 'select',
            'required' => true,
            'options' => [
                'disponible' => 'Disponible',
                'trabajando' => 'Trabajando',
                'mantenimiento' => 'Mantenimiento',
                'inactiva' => 'Inactiva',
            ],
        ],
    ];

    public function store(MaquinariaRequest $request): RedirectResponse
    {
        return $this->saveRecord($request->validated());
    }

    public function update(MaquinariaRequest $request, string $maquinaria): RedirectResponse
    {
        return $this->saveRecord($request->validated(), $maquinaria);
    }

    public function destroy(string $maquinaria): RedirectResponse
    {
        return $this->deactivateRecord($maquinaria);
    }
}
