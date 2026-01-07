<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ArchivosGenerales extends Model
{
    use HasFactory;

    protected $fillable = [
        'tabla_nombre',
        'tabla_element_id',
        'archivo_path'
    ];

}
