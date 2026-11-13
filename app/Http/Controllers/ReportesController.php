<?php

namespace App\Http\Controllers;

use App\Http\Requests\Reportes\FiltrosReporteRequest;
use App\Models\Cliente;
use App\Models\Cobro;
use App\Models\Configuracion;
use App\Models\Compra;
use App\Models\Egreso;
use App\Models\Maquinaria;
use App\Models\MovimientoFinanciero;
use App\Models\OtroIngreso;
use App\Models\PagoCompra;
use App\Models\PagoTrabajador;
use App\Models\Servicio;
use App\Services\Finanzas\ImporteDecimal;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class ReportesController extends Controller
{
    public function index(): View
    {
        return view('reportes.index', [
            'clientes' => Cliente::query()->orderBy('name')->get(),
            'maquinarias' => Maquinaria::query()->orderBy('name')->get(),
            'categories' => MovimientoFinanciero::query()->whereNull('voided_at')->distinct()->orderBy('category')->pluck('category'),
        ]);
    }

    public function financieros(FiltrosReporteRequest $request): Response
    {
        $filters = $request->validated();
        $movements = $this->filteredMovements($filters)->orderBy('movement_date')->get();
        $incomeCents = 0;
        $expenseCents = 0;

        foreach ($movements as $movement) {
            $movement->setAttribute('related_detail', $this->relatedDetail($movement));

            if ($movement->direction === 'ingreso') {
                $incomeCents += ImporteDecimal::aUnidades((string) $movement->amount, 2);
            } else {
                $expenseCents += ImporteDecimal::aUnidades((string) $movement->amount, 2);
            }
        }

        $company = Configuracion::query()->find(1);

        return Pdf::loadView('reportes.financieros-pdf', [
            'title' => 'Reporte financiero',
            'company' => $company,
            'logoDataUri' => $this->logoDataUri($company),
            'filters' => $filters,
            'movements' => $movements,
            'incomeTotal' => ImporteDecimal::desdeUnidades($incomeCents, 2),
            'expenseTotal' => ImporteDecimal::desdeUnidades($expenseCents, 2),
            'netTotal' => ImporteDecimal::desdeUnidades($incomeCents - $expenseCents, 2),
        ])->setPaper('a4', 'landscape')->download('reporte-financiero.pdf');
    }

    public function servicios(FiltrosReporteRequest $request): Response
    {
        $filters = $request->validated();
        $services = Servicio::query()
            ->with(['cliente', 'maquinaria'])
            ->withSum(['cobros as collected_amount' => fn ($query) => $query->whereHas(
                'movimiento',
                fn ($movement) => $movement->whereNull('voided_at')
            )], 'amount')
            ->when($filters['from'] ?? null, fn (Builder $query, $date) => $query->whereDate('work_date', '>=', $date))
            ->when($filters['to'] ?? null, fn (Builder $query, $date) => $query->whereDate('work_date', '<=', $date))
            ->when($filters['cliente_id'] ?? null, fn (Builder $query, $id) => $query->where('cliente_id', $id))
            ->when($filters['maquinaria_id'] ?? null, fn (Builder $query, $id) => $query->where('maquinaria_id', $id))
            ->orderBy('work_date')
            ->get();
        $billedCents = 0;
        $collectedCents = 0;

        foreach ($services as $service) {
            $billedServiceCents = ImporteDecimal::aUnidades((string) $service->total_amount, 2);
            $collectedServiceCents = ImporteDecimal::aUnidades((string) ($service->collected_amount ?? '0'), 2);
            $billedCents += $billedServiceCents;
            $collectedCents += $collectedServiceCents;
            $service->setAttribute(
                'pending_amount',
                ImporteDecimal::desdeUnidades(max(0, $billedServiceCents - $collectedServiceCents), 2)
            );
        }

        $company = Configuracion::query()->find(1);

        return Pdf::loadView('reportes.servicios-pdf', [
            'title' => 'Reporte de servicios',
            'company' => $company,
            'logoDataUri' => $this->logoDataUri($company),
            'filters' => $filters,
            'services' => $services,
            'billedTotal' => ImporteDecimal::desdeUnidades($billedCents, 2),
            'collectedTotal' => ImporteDecimal::desdeUnidades($collectedCents, 2),
            'pendingTotal' => ImporteDecimal::desdeUnidades(max(0, $billedCents - $collectedCents), 2),
        ])->setPaper('a4', 'landscape')->download('reporte-servicios.pdf');
    }

    /**
     * @param array<string, mixed> $filters
     * @return Builder<MovimientoFinanciero>
     */
    private function filteredMovements(array $filters): Builder
    {
        return MovimientoFinanciero::query()
            ->with(['source' => function (MorphTo $morphTo): void {
                $morphTo->morphWith([
                    Cobro::class => ['servicio.cliente', 'servicio.maquinaria'],
                    Egreso::class => ['maquinaria'],
                    OtroIngreso::class => [],
                    PagoCompra::class => ['compra.proveedor', 'compra.maquinaria'],
                    PagoTrabajador::class => ['periodo.trabajador'],
                ]);
            }])
            ->whereNull('voided_at')
            ->when($filters['from'] ?? null, fn (Builder $query, $date) => $query->whereDate('movement_date', '>=', $date))
            ->when($filters['to'] ?? null, fn (Builder $query, $date) => $query->whereDate('movement_date', '<=', $date))
            ->when($filters['direction'] ?? null, fn (Builder $query, $direction) => $query->where('direction', $direction))
            ->when($filters['category'] ?? null, fn (Builder $query, $category) => $query->where('category', $category))
            ->when($filters['cliente_id'] ?? null, fn (Builder $query, $id) => $query->where(
                fn (Builder $query) => $query->where(function (Builder $query) use ($id) {
                    $query->where('source_type', Cobro::class)
                        ->whereIn('source_id', Cobro::query()->whereIn(
                            'servicio_id',
                            Servicio::query()->where('cliente_id', $id)->select('id')
                        )->select('id'));
                })
            ))
            ->when($filters['maquinaria_id'] ?? null, fn (Builder $query, $id) => $query->where(
                fn (Builder $query) => $query
                    ->where(function (Builder $query) use ($id) {
                        $query->where('source_type', Cobro::class)
                            ->whereIn('source_id', Cobro::query()->whereIn(
                                'servicio_id',
                                Servicio::query()->where('maquinaria_id', $id)->select('id')
                            )->select('id'));
                    })
                    ->orWhere(function (Builder $query) use ($id) {
                        $query->where('source_type', Egreso::class)
                            ->whereIn('source_id', Egreso::query()->where('maquinaria_id', $id)->select('id'));
                    })
                    ->orWhere(function (Builder $query) use ($id) {
                        $query->where('source_type', PagoCompra::class)
                            ->whereIn('source_id', PagoCompra::query()->whereIn(
                                'compra_id',
                                Compra::query()->where('maquinaria_id', $id)->select('id')
                            )->select('id'));
                    })
            ));
    }

    private function relatedDetail(MovimientoFinanciero $movement): string
    {
        $source = $movement->source;
        $details = [];

        if ($source instanceof Cobro) {
            $service = $source->servicio;
            $details = [
                $source->receipt_number ? 'Recibo '.$source->receipt_number : null,
                $service?->service_number ? 'Servicio '.$service->service_number : null,
                $service?->cliente?->name ? 'Cliente '.$service->cliente->name : null,
                $service?->maquinaria?->name ? 'Maquinaria '.$service->maquinaria->name : null,
            ];
        } elseif ($source instanceof Egreso) {
            $details = [
                $source->receipt_number ? 'Recibo '.$source->receipt_number : null,
                $source->beneficiary ? 'Beneficiario '.$source->beneficiary : null,
                $source->maquinaria?->name ? 'Maquinaria '.$source->maquinaria->name : null,
            ];
        } elseif ($source instanceof OtroIngreso) {
            $details = [
                $source->receipt_number ? 'Recibo '.$source->receipt_number : null,
                $source->payer ? 'Pagador '.$source->payer : null,
            ];
        } elseif ($source instanceof PagoCompra) {
            $purchase = $source->compra;
            $details = [
                $source->receipt_number ? 'Recibo '.$source->receipt_number : null,
                $purchase?->proveedor?->name ? 'Proveedor '.$purchase->proveedor->name : null,
                $purchase?->item_name ? 'Compra '.$purchase->item_name : null,
                $purchase?->maquinaria?->name ? 'Maquinaria '.$purchase->maquinaria->name : null,
            ];
        } elseif ($source instanceof PagoTrabajador) {
            $details = [
                $source->receipt_number ? 'Recibo '.$source->receipt_number : null,
                $source->periodo?->trabajador?->name
                    ? 'Trabajador '.$source->periodo->trabajador->name
                    : null,
            ];
        }

        return implode(' · ', array_filter($details));
    }

    private function logoDataUri(?Configuracion $company): ?string
    {
        if ($company?->logo_path === null || ! Storage::disk('public')->exists($company->logo_path)) {
            return null;
        }

        $mime = Storage::disk('public')->mimeType($company->logo_path);
        $content = Storage::disk('public')->get($company->logo_path);

        return 'data:'.$mime.';base64,'.base64_encode($content);
    }
}
