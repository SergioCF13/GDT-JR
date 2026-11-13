<?php

namespace App\Http\Controllers;

use App\Http\Requests\Catalogs\ClienteRequest;
use App\Models\Cliente;
use Illuminate\Http\RedirectResponse;

class ClienteController extends CatalogController
{
    protected string $modelClass = Cliente::class;

    protected string $catalogName = 'Clientes';

    protected string $routeName = 'clientes';

    protected string $primaryLabel = 'Cliente';

    protected array $fields = [
        'name' => ['label' => 'Nombre', 'required' => true],
    ];

    public function store(ClienteRequest $request): RedirectResponse
    {
        return $this->saveRecord($request->validated());
    }

    public function update(ClienteRequest $request, string $cliente): RedirectResponse
    {
        return $this->saveRecord($request->validated(), $cliente);
    }

    public function destroy(string $cliente): RedirectResponse
    {
        return $this->deactivateRecord($cliente);
    }
}
