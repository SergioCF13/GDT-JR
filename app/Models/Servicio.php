<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Servicio extends Model
{
    protected $table = 'servicios';

    protected $fillable = [
        'service_number',
        'cliente_id',
        'maquinaria_id',
        'work_date',
        'service_type',
        'location',
        'quantity',
        'unit',
        'unit_price',
        'total_amount',
        'observations',
        'status',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'work_date' => 'date',
            'quantity' => 'decimal:3',
            'unit_price' => 'decimal:2',
            'total_amount' => 'decimal:2',
        ];
    }

    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class, 'cliente_id');
    }

    public function maquinaria(): BelongsTo
    {
        return $this->belongsTo(Maquinaria::class, 'maquinaria_id');
    }

    public function cobros(): HasMany
    {
        return $this->hasMany(Cobro::class, 'servicio_id');
    }
}
