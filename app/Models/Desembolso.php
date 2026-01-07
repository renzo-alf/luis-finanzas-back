<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Desembolso extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'tipo',
        'nombre_persona_entidad',
        'telefono',
        'categoria',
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
