<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class IngresosImagenes extends Model
{
    use HasFactory;

    protected $fillable = [
        'ingreso_id',
        'img_path'
    ];

    public function ingreso()
    {
        return $this->belongsTo(Ingreso::class, 'ingreso_id');
    }
}
