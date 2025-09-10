<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DesembolsoPago extends Model
{
    use HasFactory;

    protected $table = 'desembolso_pagos';

    protected $fillable = [
        'desembolso_id',
        'monto'
    ];

    public function desembolso()
    {
        return $this->belongsTo(Desembolso::class, 'desembolso_id');
    }

    public function desembolsoPagoImagenes()
    {
        return $this->hasMany(DesembolsoPagoImagenes::class, 'desembolso_pago_id');
    }
}
