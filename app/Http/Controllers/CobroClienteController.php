<?php

namespace App\Http\Controllers;

use App\Http\Requests\Finanzas\StoreCobroClienteRequest;
use App\Models\Cliente;
use App\Models\Configuracion;
use App\Models\Cobro;
use App\Models\ReciboCobro;
use App\Models\Servicio;
use App\Services\Finanzas\ImporteDecimal;
use App\Services\Finanzas\RegistrarCobroCliente;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class CobroClienteController extends Controller
{
    public function index(): View
    {
        return view('cobros-clientes.index', [
            'recibos' => ReciboCobro::query()
                ->with('cliente')
                ->withCount('cobros')
                ->latest('payment_date')
                ->paginate(15),
        ]);
    }

    public function create(Request $request): View
    {
        $clientId = $request->integer('cliente_id') ?: null;
        $clients = Cliente::query()->orderBy('name')->get();
        $services = collect();

        if ($clientId !== null) {
            abort_unless($clients->contains('id', $clientId), 404);
            $services = Servicio::query()
                ->withSum(['cobros as collected_amount' => fn ($query) => $query->whereHas(
                    'movimiento',
                    fn ($movement) => $movement->whereNull('voided_at')
                )], 'amount')
                ->where('cliente_id', $clientId)
                ->whereIn('status', ['pendiente', 'parcial'])
                ->orderBy('work_date')
                ->get();

            foreach ($services as $service) {
                $totalCents = ImporteDecimal::aUnidades((string) $service->total_amount, 2);
                $paidCents = ImporteDecimal::aUnidades((string) ($service->collected_amount ?? '0'), 2);
                $service->setAttribute(
                    'balance_due',
                    ImporteDecimal::desdeUnidades(max(0, $totalCents - $paidCents), 2)
                );
            }
        }

        return view('cobros-clientes.create', [
            'clientes' => $clients,
            'clienteId' => $clientId,
            'servicios' => $services,
        ]);
    }

    public function store(
        StoreCobroClienteRequest $request,
        RegistrarCobroCliente $registrarCobro
    ): RedirectResponse {
        $receipt = $registrarCobro->registrar($request->validated(), (int) $request->user()->id);

        return redirect()->route('cobros-clientes.pdf', $receipt)
            ->with('status', 'Cobro registrado. Descarga o imprime el comprobante.');
    }

    public function pdf(Request $request, ReciboCobro $recibo): Response
    {
        $recibo->load(['cliente', 'cobros.servicio.maquinaria', 'cobros.movimiento']);
        $company = Configuracion::query()->find(1);
        $logoDataUri = null;

        if ($company?->logo_path && Storage::disk('public')->exists($company->logo_path)) {
            $logoDataUri = 'data:'.Storage::disk('public')->mimeType($company->logo_path)
                .';base64,'.base64_encode(Storage::disk('public')->get($company->logo_path));
        }

        $activeTotalCents = $recibo->cobros
            ->filter(fn (Cobro $cobro) => $cobro->movimiento?->voided_at === null)
            ->sum(fn (Cobro $cobro) => ImporteDecimal::aUnidades((string) $cobro->amount, 2));

        $pdf = Pdf::loadView('cobros-clientes.pdf', [
            'recibo' => $recibo,
            'empresa' => $company,
            'logoDataUri' => $logoDataUri,
            'activeTotal' => ImporteDecimal::desdeUnidades($activeTotalCents, 2),
        ])->setPaper('a4');

        return $request->boolean('inline')
            ? $pdf->stream($recibo->receipt_number.'.pdf')
            : $pdf->download($recibo->receipt_number.'.pdf');
    }

    public function cobroPdf(Request $request, Cobro $cobro): Response
    {
        $cobro->load(['servicio.cliente', 'servicio.maquinaria', 'movimiento']);
        $company = Configuracion::query()->find(1);
        $logoDataUri = null;

        if ($company?->logo_path && Storage::disk('public')->exists($company->logo_path)) {
            $logoDataUri = 'data:'.Storage::disk('public')->mimeType($company->logo_path)
                .';base64,'.base64_encode(Storage::disk('public')->get($company->logo_path));
        }

        $pdf = Pdf::loadView('cobros-clientes.cobro-pdf', [
            'cobro' => $cobro,
            'empresa' => $company,
            'logoDataUri' => $logoDataUri,
        ])->setPaper('a4');

        return $request->boolean('inline')
            ? $pdf->stream($cobro->receipt_number.'.pdf')
            : $pdf->download($cobro->receipt_number.'.pdf');
    }
}
