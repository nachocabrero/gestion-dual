<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Cambio;
use App\Models\User;
use Illuminate\Http\Request;

class CambioController extends Controller
{
    public function index(Request $request)
    {
        $query = Cambio::with([
                'usuario',
                'registrable' => function (\Illuminate\Database\Eloquent\Relations\MorphTo $morphTo) {
                    $morphTo->morphWith([
                        \App\Models\ComunicacionEmpresa::class => ['empresa'],
                    ]);
                },
            ])
            ->orderBy('created_at', 'desc');

        // Filtros
        if ($request->filled('usuario_id')) {
            $query->where('usuario_id', $request->usuario_id);
        }

        if ($request->filled('accion')) {
            $query->where('accion', $request->accion);
        }

        if ($request->filled('registrable_type')) {
            $query->where('registrable_type', $request->registrable_type);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                \App\Support\StrSort::applySearch($q, ['descripcion', 'campo'], $search);
                $q->orWhereHas('usuario', function ($qu) use ($search) {
                    \App\Support\StrSort::whereLike($qu, 'name', $search);
                });
            });
        }

        $cambios = $query->paginate(50)->withQueryString();

        // Opciones de filtro: administradores y cualquier usuario con actividad en auditoría (profesores, coordinadores, etc.)
        $usuarioIdsConCambios = Cambio::whereNotNull('usuario_id')->distinct()->pluck('usuario_id');
        $usuarios = User::where(function ($q) use ($usuarioIdsConCambios) {
                $q->whereJsonContains('roles', User::ROLE_ADMIN);
                if ($usuarioIdsConCambios->isNotEmpty()) {
                    $q->orWhereIn('id', $usuarioIdsConCambios);
                }
            })
            ->orderBy('name')
            ->get(['id', 'name', 'email']);

        $acciones = ['created', 'updated', 'deleted', 'estado_cambiado', 'asignado', 'anotado'];
        
        // Tipos de registrable disponibles
        $tiposRegistrable = [
            'App\\Models\\User' => 'Usuarios',
            'App\\Models\\Alumno' => 'Alumnos',
            'App\\Models\\Profesor' => 'Profesores',
            'App\\Models\\Empresa' => 'Empresas',
            'App\\Models\\ComunicacionEmpresa' => 'Comunicaciones Empresa',
            'App\\Models\\Convenio' => 'Convenios',
            'App\\Models\\Proyecto' => 'Proyectos',
            'App\\Models\\Practica' => 'Prácticas',
            'App\\Models\\CalendarioPractica' => 'Calendarios Prácticas',
            'App\\Models\\OfertaPractica' => 'Ofertas',
            'App\\Models\\SolicitudPractica' => 'Solicitudes',
            'App\\Models\\Ciclo' => 'Ciclos',
            'App\\Models\\Grupo' => 'Grupos',
            'App\\Models\\Calificacion' => 'Calificaciones',
            'App\\Models\\Anotacion' => 'Anotaciones',
        ];

        return view('admin.cambios.index', compact('cambios', 'usuarios', 'acciones', 'tiposRegistrable'));
    }

    public function show(Cambio $cambio)
    {
        $cambio->load(['usuario', 'registrable']);
        return view('admin.cambios.show', compact('cambio'));
    }
}