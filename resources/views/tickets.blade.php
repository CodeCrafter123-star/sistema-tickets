<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Soporte Técnico - Tickets | Corpesca</title>
    <link rel="stylesheet" href="{{ asset('css/style.css') }}">
    <style>
        .status-finalizado { color: #2ecc71; font-weight: bold; }
        .badge.pendiente { background-color: #f39c12; color: white; padding: 5px 10px; border-radius: 4px; }
        .badge.realizado { background-color: #2ecc71; color: white; padding: 5px 10px; border-radius: 4px; }
        /* Evita que se vea el código de Vue antes de cargar */
        [v-cloak] { display: none; }
    </style>
</head>
<body class="dashboard-page">
    <div class="dashboard-container" id="app" v-cloak>
        
        <nav class="sidebar">
            <div class="logo-container" style="text-align: center; margin-bottom: 20px;">
                <img src="{{ asset('images/logo-corpesca.png') }}" alt="Logo Corpesca" style="max-width: 150px; height: auto;">
            </div>
            
            <h2>Opciones</h2>
            <a href="{{ route('admin.dashboard') }}" class="{{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">Dashboard</a>
            <a href="{{ route('tickets.index') }}" class="{{ request()->routeIs('tickets.index') ? 'active' : '' }}">Tickets</a>
            <a href="{{ route('admin.stats') }}" class="{{ request()->routeIs('admin.stats') ? 'active' : '' }}">Estadísticas</a>
            
            <div class="sidebar-footer" style="margin-top: auto; padding-top: 20px;">
                <hr style="border: 0.5px solid #444; margin-bottom: 20px;">
                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button type="submit" class="btn-logout-sidebar">Salir</button>
                </form>
            </div>
        </nav>

        <div class="main-content">
            <h1 class="main-title">Gestión de Tickets</h1>

            <div class="header-actions">
                <div class="mini-indicators">
                    <div class="mini-card">
                        <span>Realizados</span>
                        <strong>@{{ realizadosCount }}</strong>
                    </div>
                    <div class="mini-card">
                        <span>Pendientes</span>
                        <strong>@{{ pendientesCount }}</strong>
                    </div>
                </div>
            </div>

            <div class="table-container">
                <table class="tickets-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Solicitante</th>
                            <th>Problema</th>
                            <th>Estatus</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="ticket in tickets" :key="ticket.id_ticket">
                            <td>T-@{{ ticket.id_ticket }}</td>
                            <td>@{{ ticket.nombre }}</td>
                            <td>@{{ ticket.descripcion }}</td>
                            <td>
                                <div v-if="editingId === ticket.id_ticket">
                                    <select v-model="editingStatus">
                                        <option value="PENDIENTE">PENDIENTE</option>
                                        <option value="REALIZADO">REALIZADO</option>
                                        <option value="CERRADO">CERRADO</option>
                                    </select>
                                    <button @click="saveStatus(ticket)" class="btn-action">Guardar</button>
                                    <button @click="cancelEdit()" class="btn-action">Cancelar</button>
                                </div>
                                <div v-else>
                                    <span :class="['badge', ticket.estatus.toLowerCase()]" style="cursor: pointer;" @click="startEdit(ticket)">
                                        @{{ ticket.estatus }}
                                    </span>
                                </div>
                            </td>
                            <td>
                                <div v-if="ticket.estatus === 'PENDIENTE'">
                                    <button @click="completarTicket(ticket.id_ticket)" class="btn-action complete">
                                        Completar
                                    </button>
                                </div>
                                <div v-else>
                                    <span class="status-finalizado">✅ Finalizado</span>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script src="https://unpkg.com/vue@3/dist/vue.global.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/axios/dist/axios.min.js"></script>
    <script>
        // Configurar Axios para enviar CSRF token en encabezados (necesario para POST desde JSON)
        axios.defaults.headers.common['X-CSRF-TOKEN'] = '{{ csrf_token() }}';
        axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';
    </script>

    <script>
        const { createApp } = Vue;

        createApp({
            data() {
                return {
                    tickets: [],
                    editingId: null,
                    editingStatus: ''
                }
            },
            computed: {
                // Filtramos los contadores automáticamente
                realizadosCount() {
                    return this.tickets.filter(t => t.estatus === 'REALIZADO').length;
                },
                pendientesCount() {
                    return this.tickets.filter(t => t.estatus === 'PENDIENTE').length;
                }
            },
            methods: {
                fetchTickets() {
                    // Usamos la misma API del monitor pero trayendo TODOS los tickets
                    axios.get('/api/tickets-all') 
                        .then(response => {
                            this.tickets = response.data;
                        })
                        .catch(e => console.error("Error al cargar la tabla"));
                },
                completarTicket(id) {
                    if(confirm('¿Seguro que deseas completar este ticket?')) {
                        axios.post(`/tickets/${id}/completar`, {
                            _token: '{{ csrf_token() }}'
                        })
                        .then(() => {
                            this.fetchTickets(); // Refrescamos la lista sin recargar página
                        })
                        .catch(e => alert("Error al actualizar"));
                    }
                },

                startEdit(ticket) {
                    this.editingId = ticket.id_ticket;
                    this.editingStatus = ticket.estatus;
                },

                cancelEdit() {
                    this.editingId = null;
                    this.editingStatus = '';
                },

                saveStatus(ticket) {
                    const status = this.editingStatus;
                    if (!['PENDIENTE','REALIZADO','CERRADO'].includes(status)) {
                        alert('Estado no válido');
                        return;
                    }

                    if (!confirm(`Cambiar estatus a ${status}?`)) return;

                    axios.post(`/tickets/${ticket.id_ticket}/estatus`, {
                        _token: '{{ csrf_token() }}',
                        status: status
                    })
                    .then(() => {
                        this.cancelEdit();
                        this.fetchTickets();
                    })
                    .catch(e => alert('Error al cambiar estatus'));
                }
            },
            mounted() {
                this.fetchTickets();
                setInterval(this.fetchTickets, 10000); // Actualiza la tabla cada 10 seg
            }
        }).mount('#app');
    </script>
</body>
</html>


                       