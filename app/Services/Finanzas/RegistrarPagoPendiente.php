<?php

namespace App\Services\Finanzas;

use App\Models\Compra;
use App\Models\MovimientoFinanciero;
use App\Models\PagoCompra;
use App\Models\PagoTrabajador;
use App\Models\PeriodoPago;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RegistrarPagoPendiente
{
    public function pagarCompra(Compra $compra, array $attributes, int $userId): PagoCompra
    {
        return DB::transaction(function () use ($compra, $attributes, $userId): PagoCompra {
            $locked = Compra::query()->lockForUpdate()->findOrFail($compra->id);
            $paid = ImporteDecimal::aUnidades((string) $locked->pagos()
                ->whereHas('movimiento', fn ($query) => $query->whereNull('voided_at'))
                ->sum('amount'), 2);
            $total = ImporteDecimal::aUnidades((string) $locked->total_amount, 2);
            $payment = ImporteDecimal::aUnidades((string) $attributes['amount'], 2);
            $this->assertWithinBalance($payment, $total - $paid);

            $receipt = $locked->pagos()->create([...$attributes, 'created_by' => $userId]);
            $receipt->update(['receipt_number' => sprintf('PCO-%08d', $receipt->id)]);
            $receipt->movimiento()->create([
                'direction' => 'egreso',
                'amount' => $receipt->amount,
                'movement_date' => $receipt->payment_date,
                'category' => 'Pago de compra',
                'description' => 'Pago '.$receipt->receipt_number.' a '.$locked->proveedor->name,
                'payment_method' => $receipt->payment_method,
                'reference' => $receipt->reference,
                'created_by' => $userId,
            ]);

            $locked->update(['payment_status' => $paid + $payment === $total ? 'pagada' : 'parcial']);

            return $receipt;
        });
    }

    public function pagarNomina(PeriodoPago $periodo, array $attributes, int $userId): PagoTrabajador
    {
        return DB::transaction(function () use ($periodo, $attributes, $userId): PagoTrabajador {
            $locked = PeriodoPago::query()->lockForUpdate()->findOrFail($periodo->id);
            $paid = ImporteDecimal::aUnidades((string) $locked->pagos()
                ->whereHas('movimiento', fn ($query) => $query->whereNull('voided_at'))
                ->sum('amount'), 2);
            $total = ImporteDecimal::aUnidades((string) $locked->total_due, 2);
            $payment = ImporteDecimal::aUnidades((string) $attributes['amount'], 2);
            $this->assertWithinBalance($payment, $total - $paid);

            $receipt = $locked->pagos()->create([...$attributes, 'created_by' => $userId]);
            $receipt->update(['receipt_number' => sprintf('PTR-%08d', $receipt->id)]);
            $receipt->movimiento()->create([
                'direction' => 'egreso',
                'amount' => $receipt->amount,
                'movement_date' => $receipt->payment_date,
                'category' => $receipt->payment_type === 'anticipo' ? 'Anticipo de sueldo' : 'Pago de sueldo',
                'description' => $receipt->payment_type.' a '.$locked->trabajador->name,
                'payment_method' => $receipt->payment_method,
                'reference' => $receipt->reference,
                'created_by' => $userId,
            ]);

            $locked->update(['payment_status' => $paid + $payment === $total ? 'pagado' : 'parcial']);

            return $receipt;
        });
    }

    private function assertWithinBalance(int $payment, int $balance): void
    {
        if ($balance <= 0 || $payment > $balance) {
            throw ValidationException::withMessages([
                'amount' => 'El monto supera el saldo pendiente.',
            ]);
        }
    }
}
