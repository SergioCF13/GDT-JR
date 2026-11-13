<?php

namespace App\Http\Controllers;

use App\Http\Requests\Finanzas\StoreCobroRequest;
use App\Http\Requests\Finanzas\StoreServicioRequest;
use App\Http\Requests\Finanzas\UpdateServicioRequest;
use App\Models\Cliente;
use App\Models\Maquinaria;
use App\Models\Servicio;
use App\Services\Finanzas\ImporteDecimal;
use App\Services\Finanzas\RegistrarCobroServicio;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ServicioController extends Controller
{
    public function index(): View
    {
        $servicios = Servicio::query()
            ->with(['cliente', 'maquinaria', 'cobros.movimiento'])
            ->withSum(['cobros as collected_amount' => fn ($query) => $query->whereHas(
                'movimiento',
                fn ($movement) => $movement->whereNull('voided_at')
            )], 'amount')
            ->latest('work_date')
            ->paginate(15);

        foreach ($servicios as $servicio) {
            $totalCents = ImporteDecimal::aUnidades((string) $servicio->total_amount, 2);
            $collectedCents = ImporteDecimal::aUnidades((string) ($servicio->collected_amount ?? '0'), 2);
            $servicio->setAttribute(
                'balance_due',
                ImporteDecimal::desdeUnidades(max(0, $totalCents - $collectedCents), 2)
            );
        }

        return view('servicios.index', [
            'servicios' => $servicios,
        ]);
    }

    public function create(): View
    {
        return $this->formView(new Servicio, false);
    }

    public function edit(Servicio $servicio): View
    {
        return $this->formView($servicio, true);
    }

    public function store(StoreServicioRequest $request): RedirectResponse
    {
        $attributes = $request->validated();
        $total = ImporteDecimal::multiplicarCantidadPorPrecio(
            (string) $attributes['quantity'],
            (string) $attributes['unit_price']
        );

        $service = DB::transaction(function () use ($attributes, $total): Servicio {
            $service = Servicio::query()->create([
                ...$attributes,
                'total_amount' => $total,
                'status' => 'pendiente',
                'created_by' => Auth::id(),
            ]);
            $service->update(['service_number' => sprintf('SRV-%08d', $service->id)]);

            return $service;
        });

        return redirect()->route('servicios.index')
            ->with('status', 'Servicio '.$service->service_number.' registrado como cuenta por cobrar.');
    }

    public function update(UpdateServicioRequest $request, Servicio $servicio): RedirectResponse
    {
        $attributes = $request->validated();
        $total = ImporteDecimal::multiplicarCantidadPorPrecio(
            (string) $attributes['quantity'],
            (string) $attributes['unit_price']
        );

        DB::transaction(function () use ($attributes, $total, $servicio): void {
            $lockedService = Servicio::query()->lockForUpdate()->findOrFail($servicio->id);
            $collectedCents = ImporteDecimal::aUnidades((string) $lockedService->cobros()
                ->whereHas('movimiento', fn ($query) => $query->whereNull('voided_at'))
                ->sum('amount'), 2);
            $newTotalCents = ImporteDecimal::aUnidades($total, 2);

            if ($newTotalCents < $collectedCents) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'quantity' => 'El nuevo total no puede ser menor al monto ya cobrado (Bs '
                        .ImporteDecimal::desdeUnidades($collectedCents, 2).').',
                ]);
            }

            $lockedService->update([
                ...$attributes,
                'total_amount' => $total,
                'status' => $collectedCents === 0
                    ? 'pendiente'
                    : ($collectedCents === $newTotalCents ? 'cobrado' : 'parcial'),
            ]);
        });

        return redirect()->route('servicios.index')
            ->with('status', 'Servicio '.$servicio->service_number.' actualizado correctamente.');
    }

    public function cobrar(StoreCobroRequest $request, Servicio $servicio, RegistrarCobroServicio $registrarCobro): RedirectResponse
    {
        $cobro = $registrarCobro->registrar($servicio, $request->validated(), (int) Auth::id());

        return redirect()->route('servicios.index')
            ->with('status', 'Cobro '.$cobro->receipt_number.' registrado correctamente.');
    }

    public function destroy(Servicio $servicio): RedirectResponse
    {
        DB::transaction(function () use ($servicio): void {
            $lockedService = Servicio::query()->lockForUpdate()->findOrFail($servicio->id);

            if ($lockedService->cobros()->exists()) {
                throw ValidationException::withMessages([
                    'servicio' => 'No se puede eliminar un servicio que ya tiene abonos registrados. Anule los cobros si corresponde; el historial financiero se conserva.',
                ]);
            }

            $lockedService->delete();
        });

        return redirect()->route('servicios.index')
            ->with('status', 'Servicio '.$servicio->service_number.' eliminado correctamente.');
    }

    private function formView(Servicio $servicio, bool $editing): View
    {
        $clients = Cliente::query()->where('is_active', true);
        $machinery = Maquinaria::query()->where('status', '!=', 'inactiva');

        if ($editing) {
            $clients->orWhere('id', $servicio->cliente_id);
            $machinery->orWhere('id', $servicio->maquinaria_id);
        }

        return view($editing ? 'servicios.edit' : 'servicios.create', [
            'servicio' => $servicio,
            'clientes' => $clients->orderBy('name')->get(),
            'maquinarias' => $machinery->orderBy('name')->get(),
            'editing' => $editing,
        ]);
    }
}
