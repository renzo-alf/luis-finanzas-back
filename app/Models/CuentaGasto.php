<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CuentaGasto extends Model
{
    use HasFactory;

    protected $table = 'cuenta_gastos';

    protected $fillable = [
        'cuenta_id',
        'gasto_id',
        'monto'
    ];

    // Relación inversa
    public function cuenta()
    {
        return $this->belongsTo(Cuenta::class, 'cuenta_id');
    }

    public function gasto()
    {
        return $this->belongsTo(Gasto::class, 'gasto_id');
    }
}
