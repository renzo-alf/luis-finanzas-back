<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PrestamoPersonal extends Model
{
    use HasFactory;

    protected $table = 'prestamo_personales';

    protected $fillable = [
        'cuenta_id',
        'entidad',
        'monto',
        'interes_mora_otros',
        'fecha_desembolso',
        'numero_cuotas',
        'tea',
        'tcea',
        'desgravamen',
        'desgravamen_monto',
        'mensual_cuota',
        'dia_pago',
        'estado'
    ];

    public function cuenta()
    {
        return $this->belongsTo(Cuenta::class, 'cuenta_id');
    }

    public function PPPagos()
    {
        return $this->hasMany(PPPago::class, 'prestamo_personal_id');
    }

    public function imagenes()
    {
        return $this->hasMany(PrestamoPersonalImagenes::class, 'prestamo_personal_id');
    }
}
