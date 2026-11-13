<?php

namespace App\Http\Controllers;

use App\Http\Requests\Finanzas\StorePagoRequest;
use App\Http\Requests\Finanzas\StorePeriodoPagoRequest;
use App\Models\PeriodoPago;
use App\Models\Trabajador;
use App\Services\Finanzas\ImporteDecimal;
use App\Services\Finanzas\RegistrarPagoPendiente;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PagoTrabajadorController extends Controller
{
    public function index(): View
    {
        $periodos = PeriodoPago::query()->with(['trabajador', 'pagos.movimiento'])
            ->withSum(['pagos as paid_amount' => fn ($query) => $query->whereHas(
                'movimiento',
                fn ($movement) => $movement->whereNull('voided_at')
            )], 'amount')
            ->latest('period_start')->paginate(15);
        foreach ($periodos as $periodo) {
            $remaining = ImporteDecimal::aUnidades((string) $periodo->total_due, 2)
                - ImporteDecimal::aUnidades((string) ($periodo->paid_amount ?? '0'), 2);
            $periodo->setAttribute('balance_due', ImporteDecimal::desdeUnidades(max(0, $remaining), 2));
        }

        return view('pagos-trabajadores.index', compact('periodos'));
    }

    public function create(): View
    {
        return view('pagos-trabajadores.create', [
            'trabajadores' => Trabajador::query()->where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function store(StorePeriodoPagoRequest $request): RedirectResponse
    {
        $attributes = $request->validated();
        $agreed = ImporteDecimal::aUnidades((string) $attributes['agreed_amount'], 2);
        $deductions = ImporteDecimal::aUnidades((string) $attributes['deductions'], 2);
        if ($deductions > $agreed) {
            return back()->withErrors(['deductions' => 'Los descuentos no pueden superar el monto acordado.'])->withInput();
        }

        DB::transaction(fn () => PeriodoPago::query()->create([
            ...$attributes,
            'total_due' => ImporteDecimal::desdeUnidades($agreed - $deductions, 2),
            'payment_status' => 'pendiente',
            'created_by' => Auth::id(),
        ]));

        return redirect()->route('pagos-trabajadores.index')->with('status', 'Período de pago registrado.');
    }

    public function pagar(
        StorePagoRequest $request,
        PeriodoPago $periodoPago,
        RegistrarPagoPendiente $registrarPago
    ): RedirectResponse {
        $attributes = $request->validated();
        $attributes['payment_type'] = $attributes['payment_type'] ?? 'pago';
        $receipt = $registrarPago->pagarNomina($periodoPago, $attributes, (int) Auth::id());

        return redirect()->route('pagos-trabajadores.index')->with('status', 'Pago '.$receipt->receipt_number.' registrado.');
    }
}
