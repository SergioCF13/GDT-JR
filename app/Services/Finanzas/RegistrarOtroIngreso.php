<?php

namespace App\Services\Finanzas;

use App\Models\OtroIngreso;
use Illuminate\Support\Facades\DB;

class RegistrarOtroIngreso
{
    public function registrar(array $attributes, int $userId): OtroIngreso
    {
        return DB::transaction(function () use ($attributes, $userId): OtroIngreso {
            $income = OtroIngreso::query()->create([...$attributes, 'created_by' => $userId]);
            $income->update(['receipt_number' => sprintf('ING-%08d', $income->id)]);
            $income->movimiento()->create([
                'direction' => 'ingreso',
                'amount' => $income->amount,
                'movement_date' => $income->income_date,
                'category' => $income->category,
                'description' => $income->description,
                'payment_method' => $income->payment_method,
                'reference' => $income->reference,
                'created_by' => $userId,
            ]);

            return $income;
        });
    }
}
