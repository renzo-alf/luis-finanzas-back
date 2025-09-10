<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class UsuarioCuenta extends Model
{
    use HasFactory;

    protected $table = 'usuario_cuentas';

    protected $fillable = [
        'user_id',
        'cuenta_id',
        'owner'
    ];

    // Relación inversa
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function cuenta()
    {
        return $this->belongsTo(Cuenta::class);
    }

    public function ingreso()
    {
        return $this->hasMany(Ingreso::class, 'user_cuenta_id');
    }

    public function gastos()
    {
        return $this->hasMany(Gasto::class, 'user_cuenta_id');
    }
}
