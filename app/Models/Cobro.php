<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphOne;

class Cobro extends Model
{
    protected $table = 'cobros';

    protected $fillable = [
        'receipt_number',
        'servicio_id',
        'recibo_cobro_id',
        'payment_date',
        'amount',
        'payment_method',
        'reference',
        'observations',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'payment_date' => 'date',
            'amount' => 'decimal:2',
        ];
    }

    public function servicio(): BelongsTo
    {
        return $this->belongsTo(Servicio::class, 'servicio_id');
    }

    public function recibo(): BelongsTo
    {
        return $this->belongsTo(ReciboCobro::class, 'recibo_cobro_id');
    }

    public function movimiento(): MorphOne
    {
        return $this->morphOne(MovimientoFinanciero::class, 'source', 'source_type', 'source_id');
    }
}
