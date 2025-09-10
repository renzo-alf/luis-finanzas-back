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
}
