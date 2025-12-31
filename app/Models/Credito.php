<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Credito extends Model
{
    use HasFactory;

    protected $table = 'creditos';

    protected $fillable = [
        'user_id',
        'entidad',
        'moneda',
        'monto',
        'categoria',
        'fecha_cierre',
        'fecha_pago',
        'tea',
        'tcea', 
        'estado'
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function pagos()
    {
        return $this->hasMany(CreditoPago::class, 'credito_id');
    }
}
