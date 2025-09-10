<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DesembolsoImagenes extends Model
{
    use HasFactory;

    protected $table = 'desembolso_imagenes';

    protected $fillable = [
        'desembolso_id',
        'img_path'
    ];

    public function desembolso()
    {
        return $this->belongsTo(Desembolso::class, 'desembolso_id');
    }
}