<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class GastosImagenes extends Model
{
    use HasFactory;

    protected $fillable = [
        'gasto_id',
        'img_path'
    ];

    public function ingreso()
    {
        return $this->belongsTo(Gasto::class, 'gasto_id');
    }
}
