<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Compromiso extends Model
{
    use HasFactory;

    protected $table = "compromisos";

    protected $fillable = [
        'nombre_persona_entidad',
        'telefono',
        'monto',
        'fecha_inicio',
        'fecha_fin',
        'estado',
        'detalle'
    ];

    public function imagenes()
    {
        return $this->hasMany(CompromisoImagen::class, 'compromiso_id');
    }

    public function cuentas()
    {
        return $this->belongsToMany(Cuenta::class, 'cuenta_compromisos', 'compromiso_id', 'cuenta_id')
            ->withPivot(['id', 'monto'])
            ->withTimestamps();
    }

    public function compromisoCuentas()
    {
        return $this->hasMany(CuentaCompromiso::class, 'compromiso_id');
    }

    public function cumplidos() {
        return $this->hasMany(Cumplido::class, 'compromiso_id');
    }
}
