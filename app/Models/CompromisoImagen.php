<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CompromisoImagen extends Model
{
    use HasFactory;

    protected $table = 'compromiso_imagenes';

    protected $fillable = [
        'compromiso_id',
        'img_path'
    ];

    public function compromiso()
    {
        return $this->belongsTo(Compromiso::class, 'compromiso_id');
    }
}
