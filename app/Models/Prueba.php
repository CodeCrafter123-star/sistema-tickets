<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Prueba extends Model // <-- ¡Asegúrate de que el nombre de la clase sea 'Prueba'!
{
    use HasFactory;
    
    protected $fillable = [
        'nombre',
        'valor',
        'descripcion'
    ];
}