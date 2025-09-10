<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Desembolso extends Model
{
    use HasFactory;

    protected $fillable = [
        'tipo',
        'nombre_persona_entidad',
        'telefono',
        'monto',
        'fecha_inicio',
        'fecha_fin',
        'estado',
        'detalle'
    ];

    public function desembolsoImagenes()
    {
        return $this->hasMany(DesembolsoImagenes::class, 'desembolso_id');
    }

    public function desembolsoPagos()
    {
        return $this->hasMany(DesembolsoPago::class, 'desembolso_id');
    }

    public function cuentas()
    {
        return $this->belongsToMany(Cuenta::class, 'cuenta_desembolsos', 'desembolso_id', 'cuenta_id')
            ->withPivot(['id', 'monto'])
            ->withTimestamps();
    }

    public function desembolsoCuentas()
    {
        return $this->hasMany(CuentaDesembolso::class, 'desembolso_id');
    }
}
