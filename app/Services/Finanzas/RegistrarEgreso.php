<?php

namespace App\Services\Finanzas;

use App\Models\Egreso;
use Illuminate\Support\Facades\DB;

class RegistrarEgreso
{
    public function registrar(array $attributes, int $userId): Egreso
    {
        return DB::transaction(function () use ($attributes, $userId): Egreso {
            $expense = Egreso::query()->create([
                ...$attributes,
                'created_by' => $userId,
            ]);
            $expense->update(['receipt_number' => sprintf('EGR-%08d', $expense->id)]);

            $expense->movimiento()->create([
                'direction' => 'egreso',
                'amount' => $expense->amount,
                'movement_date' => $expense->expense_date,
                'category' => $expense->category,
                'description' => $expense->description,
                'payment_method' => $expense->payment_method,
                'reference' => $expense->reference,
                'created_by' => $userId,
            ]);

            return $expense;
        });
    }
}
