<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Gasto extends Model
{
    use HasFactory;

    protected $fillable = [
        'fecha_gasto',
        'monto',
        'categoria',
        'costo_fijo',
        'descripcion'
    ];

    public function cuentas()
    {
        return $this->belongsToMany(Cuenta::class, 'cuenta_gastos', 'gasto_id', 'cuenta_id')
            ->withPivot(['id', 'monto']) // incluir campos extra
            ->withTimestamps();
    }

    public function gastoCuentas()
    {
        return $this->hasMany(CuentaGasto::class, 'gasto_id');
    }

    public function gastoImagenes()
    {
        return $this->hasMany(GastosImagenes::class, 'gasto_id');
    }
}
