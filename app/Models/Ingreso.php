<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Ingreso extends Model
{
    use HasFactory;

    protected $fillable = [
        'fecha_ingreso',
        'monto',
        'categoria',
        'descripcion'
    ];

    public function cuentas()
    {
        return $this->belongsToMany(Cuenta::class, 'cuenta_ingresos', 'ingreso_id', 'cuenta_id')
            ->withPivot(['id', 'monto']) // incluir campos extra
            ->withTimestamps();
    }

    public function ingresoCuentas()
    {
        return $this->hasMany(CuentaIngreso::class, 'ingreso_id');
    }

    public function ingresoImagenes()
    {
        return $this->hasMany(IngresosImagenes::class, 'ingreso_id');
    }
}
