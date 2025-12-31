<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CreditoPago extends Model
{
    use HasFactory;

    protected $table = 'credito_pagos';

    protected $fillable = [
        'cuenta_id',
        'credito_id',
        'fecha_pago',
        'monto',
        'descripcion'
    ];

    public function cuenta()
    {
        return $this->belongsTo(Cuenta::class, 'cuenta_id');
    }

    public function credito()
    {
        return $this->belongsTo(Credito::class, 'credito_id');
    }

    public function imagenes()
    {
        return $this->hasMany(CreditoPagoImagenes::class, 'credito_pago_id');
    }
}
