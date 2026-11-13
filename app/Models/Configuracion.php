<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Configuracion extends Model
{
    protected $table = 'configuraciones';

    protected $fillable = [
        'company_name',
        'logo_path',
        'address',
        'phone',
        'currency',
        'opening_balance',
        'opening_balance_set_at',
    ];

    protected function casts(): array
    {
        return [
            'opening_balance' => 'decimal:2',
            'opening_balance_set_at' => 'datetime',
        ];
    }
}
