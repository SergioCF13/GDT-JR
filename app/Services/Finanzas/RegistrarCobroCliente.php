<?php

namespace App\Services\Finanzas;

use App\Models\Cliente;
use App\Models\Cobro;
use App\Models\ReciboCobro;
use App\Models\Servicio;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RegistrarCobroCliente
{
    /**
     * @param array<string, mixed> $attributes
     */
    public function registrar(array $attributes, int $userId): ReciboCobro
    {
        return DB::transaction(function () use ($attributes, $userId): ReciboCobro {
            $client = Cliente::query()->findOrFail($attributes['cliente_id']);
            $payments = collect($attributes['payments'])->keyBy(fn (array $payment) => (int) $payment['service_id']);
            $serviceIds = $payments->keys()->sort()->values();

            $services = Servicio::query()
                ->where('cliente_id', $client->id)
                ->whereIn('id', $serviceIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            if ($services->count() !== $serviceIds->count()) {
                throw ValidationException::withMessages([
                    'payments' => 'Uno o más servicios no pertenecen a este cliente.',
                ]);
            }

            $totalCents = 0;
            $allocations = [];

            foreach ($payments as $serviceId => $payment) {
                /** @var Servicio $service */
                $service = $services->get($serviceId);
                $paidCents = ImporteDecimal::aUnidades((string) $service->cobros()
                    ->whereHas('movimiento', fn ($query) => $query->whereNull('voided_at'))
                    ->sum('amount'), 2);
                $serviceTotalCents = ImporteDecimal::aUnidades((string) $service->total_amount, 2);
                $amountCents = ImporteDecimal::aUnidades((string) $payment['amount'], 2);

                if ($amountCents > ($serviceTotalCents - $paidCents)) {
                    throw ValidationException::withMessages([
                        'payments.'.$serviceId.'.amount' => 'El monto supera el saldo pendiente del servicio '.$service->service_number.'.',
                    ]);
                }

                $totalCents += $amountCents;
                $allocations[] = [$service, $payment, $paidCents, $amountCents, $serviceTotalCents];
            }

            $receipt = ReciboCobro::query()->create([
                'cliente_id' => $client->id,
                'payment_date' => $attributes['payment_date'],
                'total_amount' => ImporteDecimal::desdeUnidades($totalCents, 2),
                'payment_method' => $attributes['payment_method'],
                'reference' => $attributes['reference'] ?? null,
                'observations' => $attributes['observations'] ?? null,
                'created_by' => $userId,
            ]);
            $receipt->update(['receipt_number' => sprintf('REC-%08d', $receipt->id)]);

            foreach ($allocations as [$service, $payment, $paidCents, $amountCents, $serviceTotalCents]) {
                $cobro = $service->cobros()->create([
                    'recibo_cobro_id' => $receipt->id,
                    'payment_date' => $attributes['payment_date'],
                    'amount' => ImporteDecimal::desdeUnidades($amountCents, 2),
                    'payment_method' => $attributes['payment_method'],
                    'reference' => $attributes['reference'] ?? null,
                    'observations' => $attributes['observations'] ?? null,
                    'created_by' => $userId,
                ]);
                $cobro->update(['receipt_number' => sprintf('COB-%08d', $cobro->id)]);
                $cobro->movimiento()->create([
                    'direction' => 'ingreso',
                    'amount' => $cobro->amount,
                    'movement_date' => $cobro->payment_date,
                    'category' => 'Cobro de servicio',
                    'description' => 'Recibo '.$receipt->receipt_number.' por '.$service->service_number,
                    'payment_method' => $cobro->payment_method,
                    'reference' => $cobro->reference,
                    'created_by' => $userId,
                ]);

                $newPaidCents = $paidCents + $amountCents;
                $service->update([
                    'status' => $newPaidCents === $serviceTotalCents ? 'cobrado' : 'parcial',
                ]);
            }

            return $receipt;
        });
    }
}
