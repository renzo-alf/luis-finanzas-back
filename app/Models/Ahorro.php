<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Ahorro extends Model
{
    use HasFactory;

    protected $table = "ahorros";

    protected $fillable = [
        'user_id',
        'categoria',
        'moneda',
        'meta_monto',
        'fecha_fin',
        'estado',
        'descripcion',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function abonos() 
    {
        return $this->hasMany(Abono::class, 'ahorro_id');
    }
}
