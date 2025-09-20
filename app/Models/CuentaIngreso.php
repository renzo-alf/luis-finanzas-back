<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CuentaIngreso extends Model
{
    use HasFactory;

    protected $table = 'cuenta_ingresos';

    protected $fillable = [
        'cuenta_id',
        'ingreso_id',
        'monto'
    ];

    // Relación inversa
    public function cuenta()
    {
        return $this->belongsTo(Cuenta::class, 'cuenta_id');
    }

    public function ingreso()
    {
        return $this->belongsTo(Ingreso::class, 'ingreso_id');
    }
}
