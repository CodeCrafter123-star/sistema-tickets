
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Soporte-Tecnologia | Corpesca</title>
    <link rel="stylesheet" href="{{ asset('css/style.css') }}">
</head>
<body class="dashboard-page">
    <div class="dashboard-container">
        
        <nav class="sidebar">
            <div class="logo-container" style="text-align: center; margin-bottom: 20px;">
                <img src="{{ asset('images/logo-corpesca.png') }}" alt="Logo Corpesca" style="max-width: 150px; height: auto;">
            </div>
            
            <h2>Opciones</h2>
            
            <a href="{{ route('admin.dashboard') }}" class="active">Dashboard</a>
            <a href="{{ route('tickets.index') }}">Tickets</a>
            <a href="{{ route('admin.stats') }}">Estadísticas</a>
            
            <div class="sidebar-footer" style="margin-top: auto;">
                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button type="submit" class="btn-logout-sidebar">Salir</button>
                </form>
            </div>
        </nav> <div class="main-content">
            <h1 class="main-title">Soporte Técnico - Dashboard</h1>
            
            <div class="indicators">
                <div class="indicator">
                    <div class="indicator-title">Total Soportes</div>
                    <div id="total-count" class="indicator-value">{{ $totalSoportes }}</div>
                </div>
                <div class="indicator">
                    <div class="indicator-title">Realizados</div>
                    <div id="realizados-count" class="indicator-value">{{ $realizados }}</div>
                </div>
                <div class="indicator">
                    <div class="indicator-title">Pendientes</div>
                    <div id="pendientes-count" class="indicator-value" style="color: #e74c3c;">{{ $pendientes }}</div>
                </div>
                <div class="indicator">
                    <div class="indicator-title">Cerrados</div>
                    <div id="cerrados-count" class="indicator-value">{{ $cerrados }}</div>
                </div>
            </div>
        </div>
    </div>
    <script>
        // Poll stats API every 8 seconds to keep indicators updated
        async function refreshStats() {
            try {
                const res = await fetch('/api/ticket-stats');
                if (!res.ok) return;
                const data = await res.json();
                document.getElementById('total-count').innerText = data.total;
                document.getElementById('realizados-count').innerText = data.realizados;
                document.getElementById('pendientes-count').innerText = data.pendientes;
                document.getElementById('cerrados-count').innerText = data.cerrados;
            } catch (e) {
                // ignore
            }
        }

        setInterval(refreshStats, 8000);
    </script>
</body>
</html>