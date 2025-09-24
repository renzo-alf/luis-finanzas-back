<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AbonoImagen extends Model
{
    use HasFactory;

    protected $table = "abono_imagenes";

    protected $fillable = [
        'abono_id',
        'img_path'
    ];

    public function abono()
    {
        return $this->belongsTo(Abono::class, 'abono_id');
    }
}
