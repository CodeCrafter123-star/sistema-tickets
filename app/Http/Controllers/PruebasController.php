<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Prueba;
use Illuminate\Routing\Controller; // Usar Illuminate\Routing\Controller si no existe Controller.php

class PruebasController extends Controller
{
    /**
     * Muestra una lista de todos los registros.
     */
    public function index()
    {
        // Esto podría fallar si no tienes la vista 'lista_registros'
        $pruebas = Prueba::all();
        return view('lista_registros', compact('pruebas'));
    }

    /**
     * Muestra el formulario para crear un nuevo registro.
     */
   public function create()
{
    // ¡PRUEBA CRÍTICA!
    return view('welcome'); // <- Carga la vista de bienvenida de Laravel
}
    /**
     * Almacena un nuevo registro en la base de datos.
     */
    public function store(Request $request)
    {
        // 1. Validar los datos
        $validatedData = $request->validate([
            'nombre'      => 'required|string|max:255',
            'valor'       => 'required|integer',
            'descripcion' => 'required|string',
        ]);

        // 2. Crear y guardar el nuevo registro
        Prueba::create($validatedData);

        // 3. Redireccionar con un mensaje de éxito
        return redirect()->route('pruebas.index')->with('success', 'El registro se ha guardado exitosamente.');
    }

    // ... aquí van otros métodos si los necesitas
}