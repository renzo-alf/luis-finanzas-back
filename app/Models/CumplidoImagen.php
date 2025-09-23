<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CumplidoImagen extends Model
{
    use HasFactory;

    protected $table = 'cumplido_imagenes';

    protected $fillable = [
        'cumplido_id',
        'img_path'
    ];

    public function cumplido()
    {
        return $this->belongsTo(Cumplido::class, 'cumplido_id');
    }
}
