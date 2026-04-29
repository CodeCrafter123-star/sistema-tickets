<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Soporte-Tecnologia</title>
    <link rel="stylesheet" href="{{ asset('css/style.css') }}">
</head>
<body class="form-page">

    <h1>Soporte Técnico - Solicitud</h1>

    {{-- Mensaje de éxito al enviar --}}
    @if(session('success'))
        <div style="background-color: #d4edda; color: #155724; padding: 10px; margin-bottom: 20px; border-radius: 5px; text-align: center;">
            {{ session('success') }}
        </div>
    @endif

    {{-- Contenedor principal para organizar botones --}}
    <div class="form-container">
        <form id="ticket-form" action="{{ route('ticket.store') }}" method="POST">
            @csrf
            
            {{-- Nombre automático: el usuario no tiene que escribirlo --}}
            <input type="text" name="nombre" value="{{ auth()->user()->nombre_usuario }}" readonly style="background-color: #f0f0f0; cursor: not-allowed;" title="Nombre automático">

            <select name="area" required>
                <option value="" disabled selected>Seleccione el área</option>
                @foreach($departamentos as $depto)
                    <option value="{{ $depto->nombre_departamento }}">{{ $depto->nombre_departamento }}</option>
                @endforeach
            </select>

            <select name="tipo_problema" required>
                <option value="" disabled selected>Seleccione el tipo de problema</option>
                <option value="Impresión">Problemas de Impresión</option>
                <option value="Ofimática">Problemas de Ofimática</option>
                <option value="Periféricos">Accesorios de la pc (Periféricos)</option>
                <option value="Mantenimiento">Mantenimiento</option>
                <option value="Redes">Redes / Internet</option>
            </select>

            <textarea name="descripcion" placeholder="Describe el problema" required></textarea>
            
            <button type="submit" class="btn-enviar">Enviar Ticket</button>
        </form>

        {{-- BOTÓN DE SALIDA (LOGOUT) --}}
        <form action="{{ route('logout') }}" method="POST" style="margin-top: 15px;">
            @csrf
            <button type="submit" class="btn-salir">
                Cerrar Sesión
            </button>
        </form>
    </div>

    {{-- Overlay de espera (Spinner) --}}
    <div id="espera-tecnico" style="display:none; position:fixed; top:0; left:0; width:100vw; height:100vh; background:rgba(255,255,255,0.8); z-index:9999; text-align:center;">
        <div style="margin-top:20vh;">
            <div class="spinner"></div>
            <h2>En espera... Un técnico irá a ayudarte pronto.</h2>
        </div>
    </div>

    <script>
        document.getElementById('ticket-form').addEventListener('submit', function() {
            document.getElementById('espera-tecnico').style.display = 'block';
        });
    </script>

    <style>
        /* Estilos adicionales para que se vea pro */
        .form-container {
            max-width: 500px;
            margin: 0 auto;
        }
        
        .btn-enviar {
            background-color: #3498db;
            color: white;
            padding: 12px;
            width: 100%;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 16px;
        }

        .btn-salir {
            background-color: #e74c3c; /* Rojo para indicar salida */
            color: white;
            padding: 10px;
            width: 100%;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 14px;
            transition: 0.3s;
        }

        .btn-salir:hover {
            background-color: #c0392b;
        }

        .spinner {
            margin: 0 auto 20px auto;
            width: 50px;
            height: 50px;
            border: 6px solid #ccc;
            border-top: 6px solid #3498db;
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
    </style>
</body>
</html>