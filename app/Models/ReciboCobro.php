<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ReciboCobro extends Model
{
    protected $table = 'recibos_cobro';

    protected $fillable = [
        'receipt_number',
        'cliente_id',
        'payment_date',
        'total_amount',
        'payment_method',
        'reference',
        'observations',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'payment_date' => 'date',
            'total_amount' => 'decimal:2',
        ];
    }

    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class, 'cliente_id');
    }

    public function cobros(): HasMany
    {
        return $this->hasMany(Cobro::class, 'recibo_cobro_id');
    }
}
