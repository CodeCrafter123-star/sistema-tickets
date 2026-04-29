<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Ticket extends Model
{
    // Nombre de la tabla
    protected $table = 'tickets';
    
    // Llave primaria (importante porque no es el estándar 'id')
    protected $primaryKey = 'id_ticket';

    // Desactivamos timestamps porque usas 'fecha_creacion' por defecto en DB
    public $timestamps = false;

    // Campos que permitimos guardar (Mass Assignment)
    protected $fillable = [
        'id_solicitante', 
        'tipo_problema', 
        'problema', // <--- CAMBIADO: En tu DB es 'problema', no 'descripcion'
        'estatus', 
        'prioridad'
    ];
}