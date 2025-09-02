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
}
