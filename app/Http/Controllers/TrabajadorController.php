<?php

namespace App\Http\Controllers;

use App\Http\Requests\Catalogs\TrabajadorRequest;
use App\Models\Trabajador;
use Illuminate\Http\RedirectResponse;

class TrabajadorController extends CatalogController
{
    protected string $modelClass = Trabajador::class;

    protected string $catalogName = 'Trabajadores';

    protected string $routeName = 'trabajadores';

    protected string $primaryLabel = 'Trabajador';

    protected array $fields = [
        'name' => ['label' => 'Nombre', 'required' => true],
    ];

    public function store(TrabajadorRequest $request): RedirectResponse
    {
        return $this->saveRecord($request->validated());
    }

    public function update(TrabajadorRequest $request, string $trabajador): RedirectResponse
    {
        return $this->saveRecord($request->validated(), $trabajador);
    }

    public function destroy(string $trabajador): RedirectResponse
    {
        return $this->deactivateRecord($trabajador);
    }
}
