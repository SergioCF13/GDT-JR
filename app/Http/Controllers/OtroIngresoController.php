<?php

namespace App\Http\Controllers;

use App\Http\Requests\Finanzas\StoreOtroIngresoRequest;
use App\Models\OtroIngreso;
use App\Services\Finanzas\RegistrarOtroIngreso;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class OtroIngresoController extends Controller
{
    public function index(): View
    {
        return view('ingresos.index', [
            'ingresos' => OtroIngreso::query()->with('movimiento')->latest('income_date')->paginate(15),
        ]);
    }

    public function create(): View
    {
        return view('ingresos.create');
    }

    public function store(StoreOtroIngresoRequest $request, RegistrarOtroIngreso $registrar): RedirectResponse
    {
        $income = $registrar->registrar($request->validated(), (int) Auth::id());

        return redirect()->route('ingresos.index')->with('status', 'Ingreso '.$income->receipt_number.' registrado.');
    }
}
