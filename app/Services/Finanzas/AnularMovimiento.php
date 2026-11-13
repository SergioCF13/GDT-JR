<?php

namespace App\Services\Finanzas;

use App\Models\Cobro;
use App\Models\Compra;
use App\Models\Egreso;
use App\Models\MovimientoFinanciero;
use App\Models\PagoCompra;
use App\Models\PagoTrabajador;
use App\Models\OtroIngreso;
use App\Models\PeriodoPago;
use App\Models\Servicio;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AnularMovimiento
{
    public function anular(MovimientoFinanciero $movement, string $reason, int $userId): void
    {
        DB::transaction(function () use ($movement, $reason, $userId): void {
            $locked = MovimientoFinanciero::query()->lockForUpdate()->findOrFail($movement->id);

            if ($locked->voided_at !== null) {
                throw ValidationException::withMessages([
                    'reason' => 'Este movimiento ya fue anulado.',
                ]);
            }

            $source = $locked->source;
            if (! ($source instanceof Cobro || $source instanceof Egreso || $source instanceof OtroIngreso
                || $source instanceof PagoCompra || $source instanceof PagoTrabajador)) {
                throw ValidationException::withMessages([
                    'reason' => 'El origen del movimiento no permite anulación.',
                ]);
            }

            $locked->update([
                'voided_at' => now(),
                'voided_by' => $userId,
                'void_reason' => $reason,
            ]);

            if ($source instanceof Cobro) {
                $service = Servicio::query()->lockForUpdate()->findOrFail($source->servicio_id);
                $paid = ImporteDecimal::aUnidades((string) $service->cobros()
                    ->whereHas('movimiento', fn ($query) => $query->whereNull('voided_at'))
                    ->sum('amount'), 2);
                $this->updateStatus($service, $paid, 'total_amount', 'pendiente', 'parcial', 'cobrado');
            } elseif ($source instanceof PagoCompra) {
                $purchase = Compra::query()->lockForUpdate()->findOrFail($source->compra_id);
                $paid = ImporteDecimal::aUnidades((string) $purchase->pagos()
                    ->whereHas('movimiento', fn ($query) => $query->whereNull('voided_at'))
                    ->sum('amount'), 2);
                $this->updateStatus($purchase, $paid, 'total_amount', 'pendiente', 'parcial', 'pagada', 'payment_status');
            } elseif ($source instanceof PagoTrabajador) {
                $period = PeriodoPago::query()->lockForUpdate()->findOrFail($source->periodo_pago_id);
                $paid = ImporteDecimal::aUnidades((string) $period->pagos()
                    ->whereHas('movimiento', fn ($query) => $query->whereNull('voided_at'))
                    ->sum('amount'), 2);
                $this->updateStatus($period, $paid, 'total_due', 'pendiente', 'parcial', 'pagado', 'payment_status');
            }
        });
    }

    private function updateStatus(
        Servicio|Compra|PeriodoPago $document,
        int $paid,
        string $totalColumn,
        string $unpaidStatus,
        string $partialStatus,
        string $paidStatus,
        string $statusColumn = 'status'
    ): void {
        $total = ImporteDecimal::aUnidades((string) $document->getAttribute($totalColumn), 2);
        $document->update([
            $statusColumn => $paid === 0 ? $unpaidStatus : ($paid >= $total ? $paidStatus : $partialStatus),
        ]);
    }
}
