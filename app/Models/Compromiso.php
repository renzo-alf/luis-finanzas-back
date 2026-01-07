<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Compromiso extends Model
{
    use HasFactory;

    protected $table = "compromisos";

    protected $fillable = [
        'user_id',
        'nombre_persona_entidad',
        'telefono',
        'monto',
        'fecha_inicio',
        'fecha_fin',
        'estado',
        'detalle'
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
