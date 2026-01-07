<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TransaccionArchivo extends Model
{
    use HasFactory;

    protected $table = 'transaccion_archivos';

    protected $fillable = [
        'transaccion_id',
        'archivo_path'
    ];

    public function transaccion()
    {
        return $this->belongsTo(Transaccion::class, 'transaccion_id');
    }
}
