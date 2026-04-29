<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class TicketController extends Controller
{
    // 1. DASHBOARD PARA SUPERUSUARIO
    public function adminIndex()
    {
        $totalSoportes = DB::table('tickets')->count();
        $realizados = DB::table('tickets')->where('estatus', 'REALIZADO')->count(); 
        $pendientes = DB::table('tickets')->where('estatus', 'PENDIENTE')->count();
        $cerrados = DB::table('tickets')->where('estatus', 'CERRADO')->count();

        return view('dashboard', compact('totalSoportes', 'realizados', 'pendientes', 'cerrados'));
    }

    // 2. LISTADO GENERAL DE TICKETS
    public function index()
    {
        $user = auth()->user();

        if (!$user) {
            return redirect()->route('login');
        }

        // Admin y secretaria ven todos los tickets
        if (in_array($user->rol, ['admin', 'secretaria'])) {
            $tickets = DB::table('tickets')
                ->join('usuarios', 'tickets.id_solicitante', '=', 'usuarios.id_usuario')
                ->select('tickets.*', 'tickets.problema as descripcion', 'usuarios.nombre_usuario as nombre')
                ->get();

        // Técnicos/soporte ven tickets de su misma coordinacion
        } elseif (in_array($user->rol, ['tecnico', 'soporte'])) {
            $tickets = DB::table('tickets')
                ->join('usuarios', 'tickets.id_solicitante', '=', 'usuarios.id_usuario')
                ->where('usuarios.coordinacion', $user->coordinacion)
                ->select('tickets.*', 'tickets.problema as descripcion', 'usuarios.nombre_usuario as nombre')
                ->get();

        // Usuarios normales solo ven sus propios tickets
        } else {
            $tickets = DB::table('tickets')
                ->join('usuarios', 'tickets.id_solicitante', '=', 'usuarios.id_usuario')
                ->where('tickets.id_solicitante', $user->id_usuario)
                ->select('tickets.*', 'tickets.problema as descripcion', 'usuarios.nombre_usuario as nombre')
                ->get();
        }

        return view('tickets', compact('tickets'));
    }

    // API: devuelve tickets en JSON (misma lógica de filtrado que index)
    public function apiAll()
    {
        $user = auth()->user();

        if (!$user) {
            return response()->json([], 401);
        }

        if (in_array($user->rol, ['admin', 'secretaria'])) {
            $tickets = DB::table('tickets')
                ->join('usuarios', 'tickets.id_solicitante', '=', 'usuarios.id_usuario')
                ->select('tickets.*', 'tickets.problema as descripcion', 'usuarios.nombre_usuario as nombre')
                ->get();
        } elseif (in_array($user->rol, ['tecnico', 'soporte'])) {
            $tickets = DB::table('tickets')
                ->join('usuarios', 'tickets.id_solicitante', '=', 'usuarios.id_usuario')
                ->where('usuarios.coordinacion', $user->coordinacion)
                ->select('tickets.*', 'tickets.problema as descripcion', 'usuarios.nombre_usuario as nombre')
                ->get();
        } else {
            $tickets = DB::table('tickets')
                ->join('usuarios', 'tickets.id_solicitante', '=', 'usuarios.id_usuario')
                ->where('tickets.id_solicitante', $user->id_usuario)
                ->select('tickets.*', 'tickets.problema as descripcion', 'usuarios.nombre_usuario as nombre')
                ->get();
        }

        return response()->json($tickets);
    }

    // API para el monitor (pantalla)
    public function apiMonitor()
    {
        $user = auth()->user();

        if (!$user) {
            return response()->json([], 401);
        }

        // Devuelve tickets abiertos / pendientes para el monitor.
        // Incluimos nombre del solicitante y coordinacion como 'area'.
        $tickets = DB::table('tickets')
            ->join('usuarios', 'tickets.id_solicitante', '=', 'usuarios.id_usuario')
            ->select(
                'tickets.id_ticket',
                'tickets.problema as descripcion',
                'tickets.tipo_problema',
                'tickets.estatus',
                'tickets.fecha_creacion as created_at',
                'usuarios.nombre_usuario as nombre',
                'usuarios.coordinacion as area'
            )
            ->where('tickets.estatus', '<>', 'CERRADO')
            ->orderBy('tickets.fecha_creacion', 'desc')
            ->get()
            ->map(function ($t) {
                // Normalizar prioridad simple
                $prioridad = 'Normal';
                $tp = strtolower($t->tipo_problema ?? '');
                if (str_contains($tp, 'urg') || str_contains($tp, 'alta')) {
                    $prioridad = 'Alta';
                }

                return (object) array_merge((array) $t, [
                    'prioridad' => $prioridad,
                ]);
            });

        return response()->json($tickets);
    }

    // Marcar ticket como REALIZADO
    public function completar($id)
    {
        $user = auth()->user();

        if (!$user) {
            return response()->json(['error' => 'No autenticado'], 401);
        }

        try {
            $updated = DB::table('tickets')->where('id_ticket', $id)->update(['estatus' => 'REALIZADO']);

            if (!$updated) {
                return response()->json(['error' => 'Ticket no encontrado o no se pudo actualizar'], 404);
            }

            return response()->json(['success' => true]);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Error al guardar: ' . $e->getMessage()], 500);
        }
    }

    // Actualizar estado a cualquier valor válido
    public function setStatus($id, Request $request)
    {
        $user = auth()->user();
        Log::info('setStatus called', ['id'=>$id, 'user'=> $user?->id_usuario, 'input'=>$request->all()]);

        if (!$user) {
            return response()->json(['error' => 'No autenticado'], 401);
        }

        $status = strtoupper($request->input('status', ''));
        $allowed = ['PENDIENTE', 'REALIZADO', 'CERRADO'];

        if (!in_array($status, $allowed)) {
            return response()->json(['error' => 'Estado no válido'], 422);
        }

        try {
            $updated = DB::table('tickets')->where('id_ticket', $id)->update(['estatus' => $status]);

            if (!$updated) {
                Log::warning('setStatus no updated', ['id'=>$id]);
                return response()->json(['error' => 'Ticket no encontrado o no se pudo actualizar'], 404);
            }

            Log::info('setStatus success', ['id'=>$id, 'status'=>$status]);
            return response()->json(['success' => true]);
        } catch (\Exception $e) {
            Log::error('setStatus exception', ['msg'=>$e->getMessage(), 'trace'=>$e->getTraceAsString()]);
            return response()->json(['error' => 'Error al guardar: ' . $e->getMessage()], 500);
        }
    }

    // API que devuelve contadores (filtrados por rol)
    public function statsApi()
    {
        $user = auth()->user();

        if (!$user) {
            return response()->json([], 401);
        }

        $query = DB::table('tickets');

        if (!in_array($user->rol, ['admin', 'secretaria'])) {
            if (in_array($user->rol, ['tecnico', 'soporte'])) {
                $query = DB::table('tickets')
                    ->join('usuarios', 'tickets.id_solicitante', '=', 'usuarios.id_usuario')
                    ->where('usuarios.coordinacion', $user->coordinacion)
                    ->select('tickets.*');
            } else {
                $query = DB::table('tickets')->where('id_solicitante', $user->id_usuario);
            }
        }

        // Si $query es un Join builder con select, we need to clone queries for counts
        $total = DB::table('tickets')->count();
        if (in_array($user->rol, ['admin', 'secretaria'])) {
            $total = DB::table('tickets')->count();
            $realizados = DB::table('tickets')->where('estatus', 'REALIZADO')->count();
            $pendientes = DB::table('tickets')->where('estatus', 'PENDIENTE')->count();
            $cerrados = DB::table('tickets')->where('estatus', 'CERRADO')->count();
        } else {
            if (in_array($user->rol, ['tecnico', 'soporte'])) {
                $realizados = DB::table('tickets')
                    ->join('usuarios', 'tickets.id_solicitante', '=', 'usuarios.id_usuario')
                    ->where('usuarios.coordinacion', $user->coordinacion)
                    ->where('tickets.estatus', 'REALIZADO')
                    ->count();

                $pendientes = DB::table('tickets')
                    ->join('usuarios', 'tickets.id_solicitante', '=', 'usuarios.id_usuario')
                    ->where('usuarios.coordinacion', $user->coordinacion)
                    ->where('tickets.estatus', 'PENDIENTE')
                    ->count();

                $cerrados = DB::table('tickets')
                    ->join('usuarios', 'tickets.id_solicitante', '=', 'usuarios.id_usuario')
                    ->where('usuarios.coordinacion', $user->coordinacion)
                    ->where('tickets.estatus', 'CERRADO')
                    ->count();

                $total = DB::table('tickets')
                    ->join('usuarios', 'tickets.id_solicitante', '=', 'usuarios.id_usuario')
                    ->where('usuarios.coordinacion', $user->coordinacion)
                    ->count();
            } else {
                $total = DB::table('tickets')->where('id_solicitante', $user->id_usuario)->count();
                $realizados = DB::table('tickets')->where('id_solicitante', $user->id_usuario)->where('estatus', 'REALIZADO')->count();
                $pendientes = DB::table('tickets')->where('id_solicitante', $user->id_usuario)->where('estatus', 'PENDIENTE')->count();
                $cerrados = DB::table('tickets')->where('id_solicitante', $user->id_usuario)->where('estatus', 'CERRADO')->count();
            }
        }

        return response()->json([
            'total' => $total,
            'realizados' => $realizados ?? 0,
            'pendientes' => $pendientes ?? 0,
            'cerrados' => $cerrados ?? 0,
        ]);
    }

    // 3. ESTADÍSTICAS (EL QUE DA EL ERROR DE PLUCK)
    public function estadisticas()
    {
        $totalSoportes = DB::table('tickets')->count();
        $realizados = DB::table('tickets')->where('estatus', 'REALIZADO')->count(); 
        $pendientes = DB::table('tickets')->where('estatus', 'PENDIENTE')->count();
        $cerrados = DB::table('tickets')->where('estatus', 'CERRADO')->count();

        // Gráfico de Barras
        $soportesPorGerencia = DB::table('tickets')
            ->join('usuarios', 'tickets.id_solicitante', '=', 'usuarios.id_usuario')
            ->select('usuarios.coordinacion as area', DB::raw('count(*) as total'))
            ->groupBy('usuarios.coordinacion')
            ->get();

        // Gráficos de Pastel (Corregido con values() para que la vista no explote)
        $ticketsRaw = DB::table('tickets')
            ->join('usuarios', 'tickets.id_solicitante', '=', 'usuarios.id_usuario')
            ->select('tickets.tipo_problema', 'usuarios.coordinacion')
            ->get();

        $problemasPorArea = $ticketsRaw->groupBy('coordinacion')->map(function ($items) {
            return $items->groupBy('tipo_problema')->map(function ($group) {
                return (object) [
                    'tipo_problema' => $group->first()->tipo_problema,
                    'total' => $group->count()
                ];
            })->values(); // ESTO arregla el error de la imagen que me pasaste
        });

        return view('estadistica', compact(
            'totalSoportes', 'realizados', 'pendientes', 'cerrados', 'soportesPorGerencia', 'problemasPorArea'
        ));
    }

    // 4. GUARDAR TICKET
    // 4. GUARDAR TICKET (CORREGIDO CON EL NOMBRE REAL DE LA COLUMNA)
    public function store(Request $request)
    {
        $request->validate([
            'tipo_problema' => 'required|string',
            'descripcion' => 'required|string',
        ]);

        DB::table('tickets')->insert([
            'id_solicitante' => auth()->user()->id_usuario,
            'tipo_problema' => $request->tipo_problema,
            'problema'      => $request->descripcion,
            'estatus'       => 'PENDIENTE',
            'fecha_creacion'=> now(),
        ]);

        return redirect()->back()->with('success', '¡Ticket enviado con éxito!');
    }
}