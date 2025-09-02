<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Ingreso extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_cuenta_id',
        'fecha_ingreso',
        'monto',
        'categoria',
        'descripcion'
    ];

    public function usuarioCuenta()
    {
        return $this->belongsTo(UsuarioCuenta::class, 'user_cuenta_id');
    }

    public function ingresosImagenes()
    {
        return $this->hasMany(IngresosImagenes::class, 'ingreso_id');
    }
}
