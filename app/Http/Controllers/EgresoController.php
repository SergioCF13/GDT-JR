<?php

namespace App\Http\Controllers;

use App\Http\Requests\Finanzas\StoreEgresoRequest;
use App\Models\Egreso;
use App\Models\Maquinaria;
use App\Services\Finanzas\RegistrarEgreso;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class EgresoController extends Controller
{
    public function index(): View
    {
        return view('egresos.index', [
            'egresos' => Egreso::query()->with(['maquinaria', 'movimiento'])->latest('expense_date')->paginate(15),
        ]);
    }

    public function create(): View
    {
        return view('egresos.create', [
            'maquinarias' => Maquinaria::query()->where('status', '!=', 'inactiva')->orderBy('name')->get(),
            'categories' => [
                'sueldos' => 'Pago de sueldos',
                'repuestos' => 'Compra de repuestos',
                'accesorios' => 'Compra de accesorios',
                'combustible' => 'Combustible',
                'aceites' => 'Aceites y lubricantes',
                'mantenimiento' => 'Mantenimiento',
                'reparaciones' => 'Reparaciones',
                'transporte' => 'Transporte',
                'alimentacion' => 'Alimentación',
                'otros' => 'Otros gastos',
            ],
        ]);
    }

    public function store(StoreEgresoRequest $request, RegistrarEgreso $registrarEgreso): RedirectResponse
    {
        $expense = $registrarEgreso->registrar($request->validated(), (int) Auth::id());

        return redirect()->route('egresos.index')
            ->with('status', 'Egreso '.$expense->receipt_number.' registrado como pago efectivo.');
    }
}
