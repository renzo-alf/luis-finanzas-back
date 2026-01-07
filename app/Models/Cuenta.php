<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Cuenta extends Model
{
    use HasFactory;

    protected $fillable = [
        'tipo_cuenta',
        'entidad_financiera',
        'archivo_general_id',
        'etiqueta',
        'cuenta',
        'moneda',
        'monto',
        'activo'
    ];

    public function users()
    {
        return $this->belongsToMany(User::class, 'usuario_cuentas', 'cuenta_id', 'user_id')
            ->withPivot(['id', 'owner'])
            ->withTimestamps();
    }

    public function transacciones()
    {
        return $this->hasMany(Transaccion::class, 'cuenta_id');
    }





    public function prestamosPersonales() {
        return $this->hasMany(PrestamoPersonal::class, 'cuenta_id');
    }

    public function PPPagos() {
        return $this->hasMany(PPPago::class, 'cuenta_id');
    }
    
    public function creditoPagos() {
        return $this->hasMany(CreditoPago::class, 'cuenta_id');
    }
}
