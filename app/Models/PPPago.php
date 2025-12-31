<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PPPago extends Model
{
    use HasFactory;

    protected $table = 'p_p_pagos';

    protected $fillable = [
        'cuenta_id',
        'prestamo_personal_id',
        'pago_negociado',
        'fecha_pago',
        'monto',
        'numero_cuenta',
        'comision_extras'
    ];

    public function cuenta()
    {
        return $this->belongsTo(Cuenta::class, 'cuenta_id');
    }

    public function prestamoPersonal()
    {
        return $this->belongsTo(PrestamoPersonal::class, 'prestamo_personal_id');
    }

    public function imagenes()
    {
        return $this->hasMany(PPPagoImagenes::class, 'p_p_pago_id');
    }
}
