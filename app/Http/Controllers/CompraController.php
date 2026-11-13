<?php

namespace App\Http\Controllers;

use App\Http\Requests\Finanzas\StoreCompraRequest;
use App\Http\Requests\Finanzas\StorePagoRequest;
use App\Models\Compra;
use App\Models\Maquinaria;
use App\Models\Proveedor;
use App\Services\Finanzas\ImporteDecimal;
use App\Services\Finanzas\RegistrarPagoPendiente;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class CompraController extends Controller
{
    public function index(): View
    {
        $compras = Compra::query()->with(['proveedor', 'maquinaria', 'pagos.movimiento'])
            ->withSum(['pagos as paid_amount' => fn ($query) => $query->whereHas(
                'movimiento',
                fn ($movement) => $movement->whereNull('voided_at')
            )], 'amount')
            ->latest('purchase_date')->paginate(15);
        foreach ($compras as $compra) {
            $remaining = ImporteDecimal::aUnidades((string) $compra->total_amount, 2)
                - ImporteDecimal::aUnidades((string) ($compra->paid_amount ?? '0'), 2);
            $compra->setAttribute('balance_due', ImporteDecimal::desdeUnidades(max(0, $remaining), 2));
        }

        return view('compras.index', compact('compras'));
    }

    public function create(): View
    {
        return view('compras.create', [
            'proveedores' => Proveedor::query()->where('is_active', true)->orderBy('name')->get(),
            'maquinarias' => Maquinaria::query()->where('status', '!=', 'inactiva')->orderBy('name')->get(),
        ]);
    }

    public function store(StoreCompraRequest $request): RedirectResponse
    {
        $attributes = $request->validated();
        $total = ImporteDecimal::multiplicarCantidadPorPrecio(
            (string) $attributes['quantity'],
            (string) $attributes['unit_price']
        );
        if ($total === '0.00') {
            return back()->withErrors(['quantity' => 'El total de la compra debe ser al menos Bs 0,01.'])->withInput();
        }

        DB::transaction(fn () => Compra::query()->create([
            ...$attributes,
            'total_amount' => $total,
            'payment_status' => 'pendiente',
            'created_by' => Auth::id(),
        ]));

        return redirect()->route('compras.index')->with('status', 'Compra registrada como cuenta por pagar.');
    }

    public function pagar(StorePagoRequest $request, Compra $compra, RegistrarPagoPendiente $registrarPago): RedirectResponse
    {
        $receipt = $registrarPago->pagarCompra($compra, $request->validated(), (int) Auth::id());

        return redirect()->route('compras.index')->with('status', 'Pago '.$receipt->receipt_number.' registrado.');
    }
}
