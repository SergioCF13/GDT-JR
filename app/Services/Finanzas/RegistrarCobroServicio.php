<?php

namespace App\Services\Finanzas;

use App\Models\Cobro;
use App\Models\MovimientoFinanciero;
use App\Models\Servicio;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RegistrarCobroServicio
{
    public function registrar(Servicio $servicio, array $attributes, int $userId): Cobro
    {
        return DB::transaction(function () use ($servicio, $attributes, $userId): Cobro {
            $lockedService = Servicio::query()->lockForUpdate()->findOrFail($servicio->id);
            $receivedCents = ImporteDecimal::aUnidades(
                (string) $lockedService->cobros()
                    ->whereHas('movimiento', fn ($query) => $query->whereNull('voided_at'))
                    ->sum('amount'),
                2
            );
            $totalCents = ImporteDecimal::aUnidades((string) $lockedService->total_amount, 2);
            $paymentCents = ImporteDecimal::aUnidades((string) $attributes['amount'], 2);

            if ($paymentCents > ($totalCents - $receivedCents)) {
                throw ValidationException::withMessages([
                    'amount' => 'El monto supera el saldo pendiente del servicio.',
                ]);
            }

            $receipt = $lockedService->cobros()->create([
                ...$attributes,
                'created_by' => $userId,
            ]);
            $receipt->update(['receipt_number' => sprintf('COB-%08d', $receipt->id)]);

            $receipt->movimiento()->create([
                'direction' => 'ingreso',
                'amount' => $receipt->amount,
                'movement_date' => $receipt->payment_date,
                'category' => 'Cobro de servicio',
                'description' => 'Cobro '.$receipt->receipt_number.' por '.$lockedService->service_number,
                'payment_method' => $receipt->payment_method,
                'reference' => $receipt->reference,
                'created_by' => $userId,
            ]);

            $newReceivedCents = $receivedCents + $paymentCents;
            $lockedService->update([
                'status' => $newReceivedCents === $totalCents ? 'cobrado' : 'parcial',
            ]);

            return $receipt;
        });
    }
}
