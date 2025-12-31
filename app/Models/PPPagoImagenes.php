<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PPPagoImagenes extends Model
{
    use HasFactory;

    protected $table = 'p_p_pago_imagenes';

    protected $fillable = [
        'p_p_pago_id',
        'img_path'
    ];

    public function prestamoPersonal()
    {
        return $this->belongsTo(PPPago::class, 'p_p_pago_id');
    }
}
