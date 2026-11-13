<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphOne;

class PagoCompra extends Model
{
    protected $table = 'pagos_compras';

    protected $fillable = [
        'receipt_number',
        'compra_id',
        'payment_date',
        'amount',
        'payment_method',
        'reference',
        'created_by',
    ];

    protected function casts(): array
    {
        return ['payment_date' => 'date', 'amount' => 'decimal:2'];
    }

    public function compra(): BelongsTo
    {
        return $this->belongsTo(Compra::class, 'compra_id');
    }

    public function movimiento(): MorphOne
    {
        return $this->morphOne(MovimientoFinanciero::class, 'source', 'source_type', 'source_id');
    }
}
