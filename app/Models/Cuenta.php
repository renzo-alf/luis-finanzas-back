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

    public function ingresos()
    {
        return $this->belongsToMany(Ingreso::class, 'cuenta_ingresos', 'cuenta_id', 'ingreso_id')
            ->withPivot(['id', 'monto']) // incluir campos extra
            ->withTimestamps();
    }

    public function cuentaIngresos()
    {
        return $this->hasMany(CuentaIngreso::class, 'cuenta_id');
    }

    public function gastos()
    {
        return $this->belongsToMany(Gasto::class, 'cuenta_gastos', 'cuenta_id', 'gasto_id')
            ->withPivot(['id', 'monto']) // incluir campos extra
            ->withTimestamps();
    }

    public function cuentaGastos()
    {
        return $this->hasMany(CuentaGasto::class, 'cuenta_id');
    }

    public function desembolsos()
    {
        return $this->belongsToMany(Desembolso::class, 'cuenta_desembolsos', 'cuenta_id', 'desembolso_id')
            ->withPivot(['id', 'monto']) // incluir campos extra
            ->withTimestamps();
    }

    public function cuentaDesembolsos()
    {
        return $this->hasMany(CuentaDesembolso::class, 'cuenta_id');
    }

    public function pagos() {
        return $this->hasMany(Pago::class, 'cuenta_id');
    }

    public function compromisos()
    {
        return $this->belongsToMany(Compromiso::class, 'cuenta_compromisos', 'cuenta_id', 'compromiso_id')
            ->withPivot(['id', 'monto']) // incluir campos extra
            ->withTimestamps();
    }

    public function cuentaCompromisos()
    {
        return $this->hasMany(CuentaCompromiso::class, 'cuenta_id');
    }

    public function cumplidos() {
        return $this->hasMany(Cumplido::class, 'cuenta_id');
    }

    public function abonos() {
        return $this->hasMany(Abono::class, 'cuenta_id');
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
