<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Monitor de Tickets - Corpesca</title>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #0b132b; 
            color: #ffffff;
            overflow-x: hidden;
        }

        header {
            background-color: #1c2541;
            padding: 20px;
            text-align: center;
            border-bottom: 4px solid #3a506b;
            box-shadow: 0 4px 10px rgba(0,0,0,0.3);
        }

        header h1 {
            font-size: 2.5rem;
            letter-spacing: 2px;
            color: #5bc0be;
        }

        .container {
            padding: 30px;
        }

        .grid-tickets {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 25px;
        }

        .ticket-card {
            background: #1c2541;
            border-radius: 12px;
            padding: 20px;
            position: relative;
            border-left: 10px solid #f39c12;
            box-shadow: 0 6px 15px rgba(0,0,0,0.4);
            transition: transform 0.3s ease;
        }

        .ticket-card:hover {
            transform: scale(1.02);
        }

        .urgente {
            border-left-color: #e74c3c;
            animation: pulse-red 2s infinite;
        }

        @keyframes pulse-red {
            0% { box-shadow: 0 0 0 0px rgba(231, 76, 60, 0.7); }
            70% { box-shadow: 0 0 0 15px rgba(231, 76, 60, 0); }
            100% { box-shadow: 0 0 0 0px rgba(231, 76, 60, 0); }
        }

        .ticket-header {
            display: flex;
            justify-content: space-between;
            margin-bottom: 15px;
            border-bottom: 1px solid #3a506b;
            padding-bottom: 10px;
        }

        .area-name {
            font-weight: bold;
            font-size: 1.4rem;
            color: #5bc0be;
        }

        .ticket-body p {
            margin-bottom: 10px;
            font-size: 1.1rem;
            line-height: 1.4;
        }

        .label {
            color: #9daaf2;
            font-size: 0.9rem;
            text-transform: uppercase;
            display: block;
        }

        .ticket-footer {
            margin-top: 15px;
            text-align: right;
            font-style: italic;
            color: #6fffe9;
        }

        .no-tickets {
            text-align: center;
            font-size: 2rem;
            margin-top: 100px;
            color: #3a506b;
        }
    </style>
</head>
<body>

    <header>
        <h1>CENTRO DE MONITOREO - SOPORTE TÉCNICO</h1>
    </header>

    <div id="app" class="container">
    <div v-if="tickets.length === 0" class="no-tickets">
        <p>✅ Todo en orden. No hay tickets pendientes.</p>
    </div>

    <div v-else class="grid-tickets">
        <div v-for="ticket in tickets" :key="ticket.id_ticket" 
             class="ticket-card" :class="{ urgente: ticket.prioridad === 'Alta' }">
            
            <div class="ticket-header">
                <span class="area-name">@{{ ticket.area }}</span>
                <span style="font-size: 0.8rem; background: #3a506b; padding: 4px 8px; border-radius: 4px;">
                    #@{{ ticket.id_ticket }}
                </span>
            </div>
            
            <div class="ticket-body">
                <span class="label">Solicitante:</span>
                <p>@{{ ticket.nombre }}</p>
                
                <span class="label">Problema:</span>
                <p>@{{ ticket.descripcion }}</p>
            </div>

            <div class="ticket-footer">
                <span>🕒 @{{ formatTime(ticket.created_at) }}</span>
            </div>
        </div>
    </div>
</div>

    <script src="https://unpkg.com/vue@3/dist/vue.global.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/axios/dist/axios.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/moment.js/2.29.4/moment.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/moment.js/2.29.4/locale/es.min.js"></script>

    <script>
        // Configuración para evitar el error 419 en Axios
        axios.defaults.headers.common['X-CSRF-TOKEN'] = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

        const { createApp } = Vue;
        moment.locale('es');

        createApp({
            data() {
                return {
                    tickets: [],
                    audio: new Audio('/sounds/notification.mp3')
                }
            },
            methods: {
                fetchTickets() {
                    axios.get('/api/tickets-monitor')
                        .then(response => {
                            // Si detectamos más tickets de los que teníamos, suena la alerta
                            if (response.data.length > this.tickets.length) {
                                this.playNotification();
                            }
                            this.tickets = response.data;
                        })
                        .catch(error => {
                            console.error("Error al obtener tickets:", error);
                        });
                },
                playNotification() {
                    // Solo sonará si el usuario ya hizo click en la pantalla
                    this.audio.play().catch(e => {
                        console.log("Audio bloqueado por el navegador hasta que hagas click.");
                    });
                },
                formatTime(date) {
                    return moment(date).fromNow();
                }
            },
            mounted() {
                this.fetchTickets();
                // Actualización automática cada 5 segundos
                setInterval(this.fetchTickets, 5000);
            }
        }).mount('#app');
    </script>
</body>
</html>