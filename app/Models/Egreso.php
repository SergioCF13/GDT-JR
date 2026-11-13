<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphOne;

class Egreso extends Model
{
    protected $table = 'egresos';

    protected $fillable = [
        'receipt_number',
        'expense_date',
        'category',
        'description',
        'amount',
        'beneficiary',
        'maquinaria_id',
        'payment_method',
        'reference',
        'observations',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'expense_date' => 'date',
            'amount' => 'decimal:2',
        ];
    }

    public function maquinaria(): BelongsTo
    {
        return $this->belongsTo(Maquinaria::class, 'maquinaria_id');
    }

    public function movimiento(): MorphOne
    {
        return $this->morphOne(MovimientoFinanciero::class, 'source', 'source_type', 'source_id');
    }
}
