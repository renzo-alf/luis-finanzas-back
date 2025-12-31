<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PrestamoPersonalImagenes extends Model
{
    use HasFactory;

    protected $table = 'prestamo_personal_imagenes';

    protected $fillable = [
        'prestamo_personal_id',
        'img_path'
    ];

    public function prestamoPersonal()
    {
        return $this->belongsTo(PrestamoPersonal::class, 'prestamo_personal_id');
    }
}
