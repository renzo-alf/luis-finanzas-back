<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PagoImagen extends Model
{
    use HasFactory;

    protected $table = 'pago_imagenes';

    protected $fillable = [
        'pago_id',
        'img_path'
    ];

    public function pago()
    {
        return $this->belongsTo(Pago::class, 'pago_id');
    }
}
