<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Soporte-Tecnologia | Estadísticas</title>
    <link rel="stylesheet" href="{{ asset('css/style.css') }}">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body class="dashboard-page"> 
    <div class="dashboard-container"> 
        <nav class="sidebar">
            <div class="logo-container" style="text-align: center; margin-bottom: 20px;">
                <img src="{{ asset('images/logo-corpesca.png') }}" alt="Logo Corpesca" style="max-width: 150px; height: auto;">
            </div>
            <h2>Opciones</h2>
            <a href="{{ route('admin.dashboard') }}">Dashboard</a>
            <a href="{{ route('tickets.index') }}">Tickets</a>
            <a href="{{ route('admin.stats') }}" class="active">Estadísticas</a>
            <div class="sidebar-footer" style="margin-top: auto;">
                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button type="submit" class="btn-logout-sidebar">Salir</button>
                </form>
            </div>
        </nav>

        <div class="main-content">
            <h1 class="main-title">Panel de Estadísticas</h1>

            <div class="indicators mb-4">
                <div class="indicator">
                    <div class="indicator-title">Soportes Totales</div>
                    <div class="indicator-value">{{ $totalSoportes }}</div>
                </div>
                <div class="indicator border-start border-success border-4">
                    <div class="indicator-title">Realizados</div>
                    <div class="indicator-value text-success">{{ $realizados }}</div>
                </div>
                <div class="indicator border-start border-warning border-4">
                    <div class="indicator-title">Pendientes</div>
                    <div class="indicator-value text-warning">{{ $pendientes }}</div>
                </div>
                <div class="indicator border-start border-danger border-4">
                    <div class="indicator-title">Cerrados</div>
                    <div class="indicator-value text-danger">{{ $cerrados }}</div>
                </div>
            </div>

            <div class="table-container mb-5">
                <h5 class="fw-bold mb-4 text-center">Soportes por Coordinación</h5>
                <canvas id="barChartGerencias" style="max-height: 300px;"></canvas>
            </div>

            <h5 class="fw-bold mb-3">Fallas por Departamento</h5>
            <div class="row row-cols-1 row-cols-md-3 g-4">
                @foreach($problemasPorArea as $area => $datos)
                <div class="col">
                    <div class="card h-100 p-3 shadow-sm border-0" style="border-radius: 15px;">
                        <h6 class="text-center fw-bold mb-3">{{ $area }}</h6>
                        <canvas id="chart-{{ \Illuminate\Support\Str::slug($area) }}"></canvas>
                    </div>
                </div>
                @endforeach
            </div>
        </div>
    </div>

    <script>
        // Gráfico de Barras
        new Chart(document.getElementById('barChartGerencias').getContext('2d'), {
            type: 'bar',
            data: {
                labels: {!! json_encode($soportesPorGerencia->pluck('area')) !!},
                datasets: [{
                    label: 'Soportes',
                    data: {!! json_encode($soportesPorGerencia->pluck('total')) !!},
                    backgroundColor: '#39cff5'
                }]
            },
            options: { responsive: true }
        });

        // Gráficos de Pastel
        @foreach($problemasPorArea as $area => $datos)
        new Chart(document.getElementById('chart-{{ \Illuminate\Support\Str::slug($area) }}').getContext('2d'), {
            type: 'pie',
            data: {
                labels: {!! json_encode($datos->pluck('tipo_problema')) !!},
                datasets: [{
                    data: {!! json_encode($datos->pluck('total')) !!},
                    backgroundColor: ['#2c3e50', '#3498db', '#1abc9c', '#e74c3c', '#f1c40f']
                }]
            }
        });
        @endforeach
    </script>
</body>
</html>