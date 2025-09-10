<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CuentaDesembolso extends Model
{
    use HasFactory;

    protected $table = 'cuenta_desembolsos';

    protected $fillable = [
        'cuenta_id',
        'desembolso_id',
        'monto',
        'monto_final'
    ];

    // Relación inversa
    public function cuenta()
    {
        return $this->belongsTo(Cuenta::class, 'cuenta_id');
    }

    public function desembolso()
    {
        return $this->belongsTo(Desembolso::class, 'desembolso_id');
    }
}
