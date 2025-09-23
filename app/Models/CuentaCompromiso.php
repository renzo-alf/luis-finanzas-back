<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CuentaCompromiso extends Model
{
    use HasFactory;

    protected $table = 'cuenta_compromisos';

    protected $fillable = [
        'cuenta_id',
        'compromiso_id',
        'monto',
    ];

    // Relación inversa
    public function cuenta()
    {
        return $this->belongsTo(Cuenta::class, 'cuenta_id');
    }

    public function compromiso()
    {
        return $this->belongsTo(Compromiso::class, 'compromiso_id');
    }
}
