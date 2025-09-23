<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Cumplido extends Model
{
    use HasFactory;

    protected $table = 'cumplidos';

    protected $fillable = [
        'cuenta_id',
        'compromiso_id',
        'monto',
        'fecha_cumplido',
        'descripcion' 
    ];

    public function cuenta()
    {
        return $this->belongsTo(Cuenta::class, 'cuenta_id');
    }

    public function compromiso()
    {
        return $this->belongsTo(Compromiso::class, 'compromiso_id');
    }

    public function imagenes()
    {
        return $this->hasMany(CumplidoImagen::class, 'cumplido_id');
    }
}
