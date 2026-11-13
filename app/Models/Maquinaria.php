<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Maquinaria extends Model
{
    protected $table = 'maquinarias';

    protected $fillable = [
        'name',
        'type',
        'brand',
        'model',
        'identifier',
        'description',
        'status',
        'created_by',
    ];

    public function servicios(): HasMany
    {
        return $this->hasMany(Servicio::class, 'maquinaria_id');
    }
}
