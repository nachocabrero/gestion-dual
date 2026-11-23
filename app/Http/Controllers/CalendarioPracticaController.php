<?php

namespace App\Http\Controllers;

use App\Models\CalendarioPractica;
use App\Models\CursoAcademico;
use App\Models\User;
use App\Support\StrSort;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CalendarioPracticaController extends Controller
{
    /**
     * Comprobar permisos para administrar calendarios (crear, editar, eliminar).
     */
    private function authorizeAdminOrCoordinador(): void
    {
        abort_unless(
            auth()->user()->hasAnyRole([User::ROLE_ADMIN, User::ROLE_COORDINADOR_DUAL]),
            403,
            'Solo los coordinadores duales y administradores pueden gestionar calendarios de prácticas.'
        );
    }

    /**
     * Listado de calendarios de prácticas.
     */
    public function index(Request $request): View
    {
        abort_unless(
            auth()->user()->hasAnyRole([User::ROLE_ADMIN, User::ROLE_COORDINADOR_DUAL, User::ROLE_PROFESOR]),
            403
        );

        $cursos = CursoAcademico::orderBy('fecha_inicio', 'desc')->get();
        $cursoActual = CursoAcademico::active()->orderBy('fecha_inicio', 'desc')->first()
            ?? $cursos->first();

        $cursoId = $request->filled('curso_academico_id')
            ? (int) $request->curso_academico_id
            : ($cursoActual?->id ?? null);

        $query = CalendarioPractica::with(['cursoAcademico'])
            ->withCount('ofertasPracticas');

        if ($cursoId) {
            $query->where('curso_academico_id', $cursoId);
        }

        if ($request->filled('search')) {
            $search = trim($request->search);
            StrSort::applySearch($query, ['nombre', 'descripcion'], $search);
        }

        if ($request->filled('active')) {
            $query->where('is_active', (bool) $request->active);
        }

        $calendarios = $query->orderBy('fecha_inicio', 'asc')
            ->paginate(15)
            ->withQueryString();

        return view('calendarios_practicas.index', compact('calendarios', 'cursos', 'cursoActual', 'cursoId'));
    }

    /**
     * Formulario de creación de calendario de prácticas.
     */
    public function create(Request $request): View
    {
        $this->authorizeAdminOrCoordinador();

        $cursos = CursoAcademico::orderBy('fecha_inicio', 'desc')->get();
        $cursoActual = CursoAcademico::active()->orderBy('fecha_inicio', 'desc')->first()
            ?? $cursos->first();

        $cursoId = $request->input('curso_academico_id', $cursoActual?->id);

        return view('calendarios_practicas.create', compact('cursos', 'cursoActual', 'cursoId'));
    }

    /**
     * Guardar nuevo calendario de prácticas.
     */
    public function store(Request $request): RedirectResponse
    {
        $this->authorizeAdminOrCoordinador();

        $validated = $request->validate([
            'curso_academico_id' => ['required', 'exists:cursos_academicos,id'],
            'nombre' => ['required', 'string', 'max:150'],
            'fecha_inicio' => ['required', 'date'],
            'fecha_fin' => ['required', 'date', 'after_or_equal:fecha_inicio'],
            'horas_diarias' => ['required', 'numeric', 'min:0.5', 'max:24'],
            'horas_totales' => ['required', 'integer', 'min:1', 'max:2000'],
            'descripcion' => ['nullable', 'string', 'max:1000'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'curso_academico_id.required' => 'Debes seleccionar el curso académico al que pertenece este calendario.',
            'nombre.required' => 'El nombre del calendario es obligatorio.',
            'fecha_inicio.required' => 'La fecha de inicio es obligatoria.',
            'fecha_fin.required' => 'La fecha de fin es obligatoria.',
            'fecha_fin.after_or_equal' => 'La fecha de fin debe ser igual o posterior a la de inicio.',
            'horas_diarias.required' => 'El número de horas diarias es obligatorio.',
            'horas_totales.required' => 'El número total de horas es obligatorio.',
        ]);

        $validated['is_active'] = $request->boolean('is_active', true);

        $calendario = CalendarioPractica::create($validated);

        return redirect()->route('calendarios-practicas.index', ['curso_academico_id' => $calendario->curso_academico_id])
            ->with('success', "Calendario '{$calendario->nombre}' creado correctamente.");
    }

    /**
     * Ver detalle del calendario de prácticas y ofertas asociadas.
     */
    public function show(CalendarioPractica $calendarios_practica): View
    {
        $calendario = $calendarios_practica;
        abort_unless(
            auth()->user()->hasAnyRole([User::ROLE_ADMIN, User::ROLE_COORDINADOR_DUAL, User::ROLE_PROFESOR]),
            403
        );

        $calendario->load(['cursoAcademico', 'ofertasPracticas.empresa']);

        return view('calendarios_practicas.show', compact('calendario'));
    }

    /**
     * Formulario de edición de calendario de prácticas.
     */
    public function edit(CalendarioPractica $calendarios_practica): View
    {
        $this->authorizeAdminOrCoordinador();
        $calendario = $calendarios_practica;

        $cursos = CursoAcademico::orderBy('fecha_inicio', 'desc')->get();

        return view('calendarios_practicas.edit', compact('calendario', 'cursos'));
    }

    /**
     * Actualizar calendario de prácticas.
     */
    public function update(Request $request, CalendarioPractica $calendarios_practica): RedirectResponse
    {
        $this->authorizeAdminOrCoordinador();
        $calendario = $calendarios_practica;

        $validated = $request->validate([
            'curso_academico_id' => ['required', 'exists:cursos_academicos,id'],
            'nombre' => ['required', 'string', 'max:150'],
            'fecha_inicio' => ['required', 'date'],
            'fecha_fin' => ['required', 'date', 'after_or_equal:fecha_inicio'],
            'horas_diarias' => ['required', 'numeric', 'min:0.5', 'max:24'],
            'horas_totales' => ['required', 'integer', 'min:1', 'max:2000'],
            'descripcion' => ['nullable', 'string', 'max:1000'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'curso_academico_id.required' => 'Debes seleccionar el curso académico al que pertenece este calendario.',
            'nombre.required' => 'El nombre del calendario es obligatorio.',
            'fecha_inicio.required' => 'La fecha de inicio es obligatoria.',
            'fecha_fin.required' => 'La fecha de fin es obligatoria.',
            'fecha_fin.after_or_equal' => 'La fecha de fin debe ser igual o posterior a la de inicio.',
            'horas_diarias.required' => 'El número de horas diarias es obligatorio.',
            'horas_totales.required' => 'El número total de horas es obligatorio.',
        ]);

        $validated['is_active'] = $request->boolean('is_active', true);

        $calendario->update($validated);

        return redirect()->route('calendarios-practicas.index', ['curso_academico_id' => $calendario->curso_academico_id])
            ->with('success', "Calendario '{$calendario->nombre}' actualizado correctamente.");
    }

    /**
     * Eliminar calendario de prácticas.
     */
    public function destroy(CalendarioPractica $calendarios_practica): RedirectResponse
    {
        $this->authorizeAdminOrCoordinador();
        $calendario = $calendarios_practica;

        $nombre = $calendario->nombre;
        $cursoId = $calendario->curso_academico_id;

        if ($calendario->ofertasPracticas()->exists()) {
            return redirect()->route('calendarios-practicas.index', ['curso_academico_id' => $cursoId])
                ->with('error', "No se puede eliminar el calendario '{$nombre}' porque está asignado a ofertas de prácticas.");
        }

        $calendario->delete();

        return redirect()->route('calendarios-practicas.index', ['curso_academico_id' => $cursoId])
            ->with('success', "Calendario '{$nombre}' eliminado correctamente.");
    }
}
