<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphOne;

class PagoTrabajador extends Model
{
    protected $table = 'pagos_trabajadores';

    protected $fillable = [
        'receipt_number',
        'periodo_pago_id',
        'payment_date',
        'amount',
        'payment_type',
        'payment_method',
        'reference',
        'created_by',
    ];

    protected function casts(): array
    {
        return ['payment_date' => 'date', 'amount' => 'decimal:2'];
    }

    public function periodo(): BelongsTo
    {
        return $this->belongsTo(PeriodoPago::class, 'periodo_pago_id');
    }

    public function movimiento(): MorphOne
    {
        return $this->morphOne(MovimientoFinanciero::class, 'source', 'source_type', 'source_id');
    }
}
