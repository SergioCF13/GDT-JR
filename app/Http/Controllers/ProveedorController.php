<?php

namespace App\Http\Controllers;

use App\Http\Requests\Catalogs\ProveedorRequest;
use App\Models\Proveedor;
use Illuminate\Http\RedirectResponse;

class ProveedorController extends CatalogController
{
    protected string $modelClass = Proveedor::class;

    protected string $catalogName = 'Proveedores';

    protected string $routeName = 'proveedores';

    protected string $primaryLabel = 'Proveedor';

    protected array $fields = [
        'name' => ['label' => 'Nombre o razón social', 'required' => true],
        'tax_id' => ['label' => 'CI/NIT'],
        'phone' => ['label' => 'Teléfono', 'type' => 'tel'],
        'address' => ['label' => 'Dirección'],
        'type' => ['label' => 'Tipo de proveedor'],
        'notes' => ['label' => 'Observaciones', 'type' => 'textarea'],
    ];

    public function store(ProveedorRequest $request): RedirectResponse
    {
        return $this->saveRecord($request->validated());
    }

    public function update(ProveedorRequest $request, string $proveedor): RedirectResponse
    {
        return $this->saveRecord($request->validated(), $proveedor);
    }

    public function destroy(string $proveedor): RedirectResponse
    {
        return $this->deactivateRecord($proveedor);
    }
}
