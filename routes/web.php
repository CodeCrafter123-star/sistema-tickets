<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\TicketController;
use Illuminate\Support\Facades\DB;

// Acceso público (Index es el Login)
Route::get('/', function () { return view('index'); })->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.post');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// Rutas protegidas por login
Route::middleware(['auth'])->group(function () {
    
    Route::get('/dashboard', [TicketController::class, 'adminIndex'])->name('admin.dashboard');
    
    // Pantalla pública interna (monitor)
    Route::get('/pantalla', function () { return view('pantalla'); })->name('pantalla.view');
    
    // API para monitor de pantalla
    Route::get('/api/tickets-monitor', [TicketController::class, 'apiMonitor'])->name('api.tickets-monitor');
    
    Route::get('/formulario', function () {
        $departamentos = DB::table('departamentos')->get();
        return view('formulario', compact('departamentos'));
    })->name('ticket.create');

    Route::post('/formulario', [TicketController::class, 'store'])->name('ticket.store');
    Route::post('/tickets/{id}/completar', [TicketController::class, 'completar'])->name('tickets.completar');
    Route::post('/tickets/{id}/estatus', [TicketController::class, 'setStatus'])->name('tickets.setStatus');
    Route::get('/api/ticket-stats', [TicketController::class, 'statsApi'])->name('api.ticket-stats');
    
    Route::get('/estadisticas', [TicketController::class, 'estadisticas'])->name('admin.stats');
    Route::get('/tickets', [TicketController::class, 'index'])->name('tickets.index');
    // API endpoint para la tabla de tickets usada por Vue
    Route::get('/api/tickets-all', [TicketController::class, 'apiAll'])->name('api.tickets-all');
});