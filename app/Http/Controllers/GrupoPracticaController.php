<?php

namespace App\Http\Controllers;

use App\Models\Alumno;
use App\Models\CursoAcademico;
use App\Models\Grupo;
use App\Models\OfertaPractica;
use App\Models\Practica;
use App\Models\SolicitudPractica;
use App\Models\User;
use App\Services\EvaluacionGrupoService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Controlador de prácticas por grupo.
 * Acceso: admin, coordinador dual, profesores del grupo.
 */
class GrupoPracticaController extends Controller
{
    /**
     * Listar grupos del curso activo (para elegir).
     * Si el usuario es tutor de un grupo, se selecciona y carga por defecto ese grupo.
     */
    public function index(Request $request): View|RedirectResponse
    {
        abort_unless(auth()->user()->hasAnyRole([
            User::ROLE_ADMIN,
            User::ROLE_COORDINADOR_DUAL,
            User::ROLE_PROFESOR,
        ]), 403);

        $cursoActual = CursoAcademico::active()->orderBy('fecha_inicio', 'desc')->first();

        $isAdminOrCoordinador = auth()->user()->hasAnyRole([User::ROLE_ADMIN, User::ROLE_COORDINADOR_DUAL]);

        if (!$isAdminOrCoordinador && auth()->user()->hasRole(User::ROLE_PROFESOR)) {
            $grupos = Grupo::where('curso_academico_id', $cursoActual?->id)
                ->where(function ($q) {
                    $q->where('tutor_id', auth()->id())
                      ->orWhereHas('profesores', fn($qp) => $qp->where('profesores.id', auth()->user()->profesor?->id));
                })
                ->with('linea')
                ->orderBy('nombre')
                ->get();
        } else {
            $grupos = Grupo::where('curso_academico_id', $cursoActual?->id)
                ->with('linea')
                ->orderBy('nombre')
                ->get();
        }

        // Si se especificó un grupo por parámetro, cargar directamente ese grupo
        if ($request->filled('grupo')) {
            $grupoTarget = $grupos->firstWhere('id', (int) $request->input('grupo'));
            if ($grupoTarget) {
                return redirect()->route('practicas.grupos.show', $grupoTarget);
            }
        }

        // Si el usuario es tutor de un grupo, seleccionar y cargar por defecto ese grupo
        if (!$request->boolean('elegir')) {
            $grupoTutor = $grupos->first(fn($g) => (int) $g->tutor_id === (int) auth()->id());
            if ($grupoTutor) {
                return redirect()->route('practicas.grupos.show', $grupoTutor);
            }
        }

        $selectedGroupId = $request->input('grupo');

        return view('practicas.grupos.index', compact('grupos', 'selectedGroupId'));
    }

    /**
     * Mostrar la vista de prácticas por grupo.
     */
    public function show(Request $request, Grupo $grupo, EvaluacionGrupoService $evaluacionService): View
    {
        abort_unless(auth()->user()->hasAnyRole([
            User::ROLE_ADMIN,
            User::ROLE_COORDINADOR_DUAL,
            User::ROLE_PROFESOR,
        ]), 403);

        $cursoActual = CursoAcademico::active()->orderBy('fecha_inicio', 'desc')->first();

        $isAdminOrCoordinador = auth()->user()->hasAnyRole([User::ROLE_ADMIN, User::ROLE_COORDINADOR_DUAL]);

        // Verificar permisos: profesor solo puede ver sus grupos (tutor o imparte clase)
        if (!$isAdminOrCoordinador && auth()->user()->hasRole(User::ROLE_PROFESOR)) {
            $esTutor = $grupo->tutor_id === auth()->id();
            $esProfesorGrupo = $grupo->profesores()->where('profesores.id', auth()->user()->profesor?->id)->exists();
            abort_unless($esTutor || $esProfesorGrupo, 403);

            $grupos = Grupo::where('curso_academico_id', $cursoActual?->id)
                ->where(function ($q) {
                    $q->where('tutor_id', auth()->id())
                      ->orWhereHas('profesores', fn($qp) => $qp->where('profesores.id', auth()->user()->profesor?->id));
                })
                ->with('linea')
                ->orderBy('nombre')
                ->get();
        } else {
            $grupos = Grupo::where('curso_academico_id', $cursoActual?->id)
                ->with('linea')
                ->orderBy('nombre')
                ->get();
        }

        // Verificar que el grupo pertenece al curso actual
        abort_unless($grupo->curso_academico_id === $cursoActual?->id, 404);

        $criterioOrden = $request->query('orden', 'puesto');
        if (!in_array($criterioOrden, ['nombre', 'puesto', 'evaluacion'])) {
            $criterioOrden = 'puesto';
        }

        // ── 1. Alumnos sin práctica asignada ──
        $alumnosSinPracticaData = $this->getAlumnosSinPractica($grupo, $cursoActual, $evaluacionService, $criterioOrden);
        $alumnosSinPractica = $alumnosSinPracticaData['alumnos'];
        $tieneEvaluaciones = $alumnosSinPracticaData['tiene_evaluaciones'];
        $orden = $alumnosSinPracticaData['orden'];

        // ── 2. Empresas/ofertas con plazas libres ──
        $ofertasConPlazas = $this->getOfertasConPlazasLibres($grupo, $cursoActual);

        // ── 3. Alumnos con práctica asignada ──
        $alumnosConPractica = $this->getAlumnosConPractica($grupo, $cursoActual, $evaluacionService);

        return view('practicas.grupos.show', compact(
            'grupo',
            'grupos',
            'alumnosSinPractica',
            'ofertasConPlazas',
            'alumnosConPractica',
            'tieneEvaluaciones',
            'orden'
        ));
    }

    /**
     * Alumnos del grupo sin práctica asignada, ordenados por nombre o por evaluación.
     * Incluye info de ofertas aceptadas y observaciones de profesores.
     */
    private function getAlumnosSinPractica(
        Grupo $grupo, 
        ?CursoAcademico $cursoActual, 
        EvaluacionGrupoService $evaluacionService, 
        string $criterioOrden = 'puesto'
    ): array {
        // Alumnos del grupo en este curso
        $alumnos = $grupo->alumnosEnCurso($cursoActual?->id)->with('user')->get();

        // Excluir los que ya tienen práctica en este curso
        $alumnosConPracticaIds = Practica::where('curso_academico_id', $cursoActual?->id)
            ->where(function ($q) use ($alumnos) {
                $q->whereIn('alumno_id', $alumnos->pluck('id'))
                  ->orWhereHas('alumnos', fn($qa) => $qa->whereIn('alumnos.id', $alumnos->pluck('id')));
            })
            ->with('alumnos')
            ->get()
            ->flatMap(fn($p) => $p->alumnos->pluck('id')->push($p->alumno_id))
            ->filter()
            ->unique()
            ->toArray();

        $alumnos = $alumnos->reject(function ($a) use ($alumnosConPracticaIds, $grupo) {
            return in_array($a->id, $alumnosConPracticaIds)
                || !$a->puedeHacerPracticas()
                || !$a->esElegibleEnGrupo($grupo);
        })->values();

        // Calcular datos de evaluación y ranking
        $evalData = $evaluacionService->calcularEvaluacionesGrupo($grupo, $alumnos);
        $tieneEvaluaciones = $evalData['tiene_evaluaciones'];
        $rankingAlumnos = $evalData['ranking_alumnos'];

        if (!$tieneEvaluaciones) {
            $criterioOrden = 'nombre';
        }

        // Cargar solicitudes aceptadas en batch
        $solicitudesAceptadas = SolicitudPractica::whereIn('alumno_id', $alumnos->pluck('id'))
            ->where('estado', 'aceptado')
            ->with('oferta.empresa')
            ->get()
            ->groupBy('alumno_id');

        $resultado = [];
        foreach ($alumnos as $alumno) {
            $evalItem = $rankingAlumnos->get($alumno->id);
            $sols = $solicitudesAceptadas->get($alumno->id, collect());

            $resultado[] = [
                'alumno' => $alumno,
                'nombre' => $alumno->user->name ?? '',
                'puesto' => $evalItem['puesto'] ?? null,
                'posicion' => $evalItem['posicion'] ?? null,
                'media_puesto' => $evalItem['media_puesto'] ?? null,
                'total_observaciones' => $evalItem['total_observaciones'] ?? 0,
                'observaciones' => $evalItem['observaciones'] ?? collect(),
                'ofertas_aceptadas' => $sols,
                'tiene_oferta_aceptada' => $sols->isNotEmpty(),
            ];
        }

        $resultado = $evaluacionService->ordenarLista($resultado, $criterioOrden);

        return [
            'alumnos' => $resultado,
            'tiene_evaluaciones' => $tieneEvaluaciones,
            'orden' => $criterioOrden,
        ];
    }

    /**
     * Ofertas activas o pendientes para este grupo con plazas libres.
     */
    private function getOfertasConPlazasLibres(Grupo $grupo, ?CursoAcademico $cursoActual): array
    {
        // Ofertas dirigidas a este grupo y que no estén cerradas (abiertas, solicitadas o pendientes)
        $ofertas = OfertaPractica::whereIn('estado', ['abierta', 'activa', 'solicitada', 'pendiente'])
            ->where(function ($q) use ($cursoActual) {
                if ($cursoActual) {
                    $q->where('curso_academico_id', $cursoActual->id)
                      ->orWhereNull('curso_academico_id');
                }
            })
            ->whereHas('grupos', fn($q) => $q->where('grupos.id', $grupo->id))
            ->with(['empresa'])
            ->get();

        $resultado = [];
        $totalPlazasLibres = 0;

        foreach ($ofertas as $oferta) {
            // Plazas asignadas = alumnos con solicitud aceptada o con práctica vinculada a la oferta
            $solicitudesAceptadas = SolicitudPractica::where('oferta_id', $oferta->id)
                ->where('estado', 'aceptado')
                ->pluck('alumno_id');

            $practicasVinculadas = Practica::where('oferta_id', $oferta->id)
                ->with('alumnos')
                ->get()
                ->flatMap(fn($p) => $p->alumnos->pluck('id')->push($p->alumno_id))
                ->filter()
                ->unique();

            $plazasAsignadas = $solicitudesAceptadas->merge($practicasVinculadas)->unique()->count();

            $plazasLibres = $oferta->num_alumnos - $plazasAsignadas;
            $totalSolicitudes = SolicitudPractica::where('oferta_id', $oferta->id)->count();

            if ($plazasLibres > 0) {
                $resultado[] = [
                    'oferta' => $oferta,
                    'plazas_libres' => $plazasLibres,
                    'total_solicitudes' => $totalSolicitudes,
                    'solicitudes_count' => $totalSolicitudes,
                    'plazas_asignadas' => $plazasAsignadas,
                    'total_plazas' => $oferta->num_alumnos,
                ];
                $totalPlazasLibres += $plazasLibres;
            }
        }

        return [
            'ofertas' => $resultado,
            'total_libres' => $totalPlazasLibres,
        ];
    }

    /**
     * Alumnos del grupo con práctica asignada.
     */
    private function getAlumnosConPractica(
        Grupo $grupo, 
        ?CursoAcademico $cursoActual,
        EvaluacionGrupoService $evaluacionService
    ): array {
        $alumnos = $grupo->alumnosEnCurso($cursoActual?->id)->with('user')->get();
        $alumnos = $alumnos->filter(fn($a) => $a->esElegibleEnGrupo($grupo))->values();
        $alumnosIds = $alumnos->pluck('id')->toArray();

        $evalData = $evaluacionService->calcularEvaluacionesGrupo($grupo, $alumnos);
        $rankingAlumnos = $evalData['ranking_alumnos'];

        $practicas = Practica::where('curso_academico_id', $cursoActual?->id)
            ->where(function ($q) use ($alumnosIds) {
                $q->whereIn('alumno_id', $alumnosIds)
                  ->orWhereHas('alumnos', fn($qa) => $qa->whereIn('alumnos.id', $alumnosIds));
            })
            ->with(['alumno.user', 'alumnos.user', 'empresa', 'oferta', 'tutorLaboral', 'tutorDocente.user'])
            ->get();

        $resultado = [];
        foreach ($alumnos as $alumno) {
            $p = $practicas->first(fn($pr) => (int) $pr->alumno_id === (int) $alumno->id || $pr->alumnos->contains('id', $alumno->id));
            if ($p) {
                $evalItem = $rankingAlumnos->get($alumno->id);
                $resultado[] = [
                    'practica' => $p,
                    'alumno' => $alumno,
                    'nombre' => $alumno->user->name ?? '',
                    'empresa' => $p->empresa,
                    'puesto' => $evalItem['puesto'] ?? null,
                    'media_puesto' => $evalItem['media_puesto'] ?? null,
                    'total_observaciones' => $evalItem['total_observaciones'] ?? 0,
                    'observaciones' => $evalItem['observaciones'] ?? collect(),
                ];
            }
        }

        return collect($resultado)->sortBy(fn($item) => \App\Support\StrSort::normalize($item['alumno']->user->name ?? ''))->values()->toArray();
    }
}
