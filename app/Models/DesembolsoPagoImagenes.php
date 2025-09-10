<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DesembolsoPagoImagenes extends Model
{
    use HasFactory;

    protected $table = 'desembolso_pago_imagenes';

    protected $fillable = [
        'desembolso_pago_id',
        'img_path'
    ];

    public function desembolsoPago()
    {
        return $this->belongsTo(Desembolso::class, 'desembolso_pago_id');
    }
}
