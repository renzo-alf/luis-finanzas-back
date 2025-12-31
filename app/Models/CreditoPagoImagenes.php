<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CreditoPagoImagenes extends Model
{
    use HasFactory;

    protected $table = 'credito_pago_imagenes';

    protected $fillable = [
        'credito_pago_id',
        'img_path'
    ];

    public function pago()
    {
        return $this->belongsTo(CreditoPago::class, 'credito_pago_id');
    }
}
