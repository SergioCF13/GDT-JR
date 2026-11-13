<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphOne;

class OtroIngreso extends Model
{
    protected $table = 'otros_ingresos';

    protected $fillable = [
        'receipt_number',
        'income_date',
        'category',
        'description',
        'amount',
        'payer',
        'payment_method',
        'reference',
        'observations',
        'created_by',
    ];

    protected function casts(): array
    {
        return ['income_date' => 'date', 'amount' => 'decimal:2'];
    }

    public function movimiento(): MorphOne
    {
        return $this->morphOne(MovimientoFinanciero::class, 'source', 'source_type', 'source_id');
    }
}
