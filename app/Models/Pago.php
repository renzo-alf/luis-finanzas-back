<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Pago extends Model
{
    use HasFactory;

    protected $table = 'pagos';

    protected $fillable = [
        'cuenta_id',
        'desembolso_id',
        'monto',
        'fecha_pago',
        'descripcion' 
    ];

    public function cuenta()
    {
        return $this->belongsTo(Cuenta::class, 'cuenta_id');
    }

    public function desembolso()
    {
        return $this->belongsTo(Desembolso::class, 'desembolso_id');
    }

    public function imagenes()
    {
        return $this->hasMany(PagoImagen::class, 'pago_id');
    }
}
