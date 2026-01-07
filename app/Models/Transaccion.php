<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Transaccion extends Model
{
    use HasFactory;

    protected $table = 'transacciones';

    protected $fillable = [
        'cuenta_id',
        'tipo',
        'flujo',
        'estado',
        'monto',
        'origen_id',
        'origen_tipo',
        'fecha_artificial',
        'descripcion'
    ];

    public function cuenta()
    {
        return $this->belongsTo(Cuenta::class, 'cuenta_id');
    }

    public function archivos()
    {
        return $this->hasMany(TransaccionArchivo::class, 'transaccion_id');
    }
}
