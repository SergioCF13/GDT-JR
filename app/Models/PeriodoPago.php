<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PeriodoPago extends Model
{
    protected $table = 'periodos_pago';

    protected $fillable = [
        'trabajador_id',
        'period_start',
        'period_end',
        'agreed_amount',
        'deductions',
        'total_due',
        'payment_status',
        'observations',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'period_start' => 'date',
            'period_end' => 'date',
            'agreed_amount' => 'decimal:2',
            'deductions' => 'decimal:2',
            'total_due' => 'decimal:2',
        ];
    }

    public function trabajador(): BelongsTo
    {
        return $this->belongsTo(Trabajador::class, 'trabajador_id');
    }

    public function pagos(): HasMany
    {
        return $this->hasMany(PagoTrabajador::class, 'periodo_pago_id');
    }
}
