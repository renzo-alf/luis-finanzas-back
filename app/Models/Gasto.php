<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Gasto extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_cuenta_id',
        'fecha_ingreso',
        'monto',
        'categoria',
        'costo_fijo',
        'descripcion'
    ];

    public function usuarioCuenta()
    {
        return $this->belongsTo(UsuarioCuenta::class, 'user_cuenta_id');
    }

    public function gastosImagenes()
    {
        return $this->hasMany(GastosImagenes::class, 'gasto_id');
    }
}
