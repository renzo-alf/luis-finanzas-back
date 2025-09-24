<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Abono extends Model
{
    use HasFactory;

    protected $table = "abonos";

    protected $fillable = [
        'cuenta_id',
        'ahorro_id',
        'monto',
        'fecha_abono',
        'descripcion'
    ];

    public function ahorro()
    {
        return $this->belongsTo(Ahorro::class, 'ahorro_id');
    }

    public function cuenta()
    {
        return $this->belongsTo(Cuenta::class, 'cuenta_id');
    }

    public function imagenes() 
    {
        return $this->hasMany(AbonoImagen::class, 'abono_id');
    }
}
