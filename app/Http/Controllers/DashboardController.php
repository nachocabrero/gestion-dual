<?php

namespace App\Http\Controllers;

use App\Models\CursoAcademico;
use App\Models\Grupo;
use App\Models\Practica;
use App\Models\SolicitudPractica;
use App\Models\User;
use App\Support\StrSort;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Mostrar el panel principal (dashboard).
     */
    public function index(Request $request): View
    {
        $user = auth()->user();
        $cursoActual = CursoAcademico::active()->orderBy('fecha_inicio', 'desc')->first()
            ?? CursoAcademico::orderBy('fecha_inicio', 'desc')->first();

        $isAdminOrCoord = $user ? $user->hasAnyRole([User::ROLE_ADMIN, User::ROLE_COORDINADOR_DUAL]) : false;
        $isProfesor = $user ? $user->hasRole(User::ROLE_PROFESOR) : false;

        $gruposPracticasStats = collect();

        if ($user && ($isAdminOrCoord || $isProfesor)) {
            $gruposQuery = Grupo::where('is_active', true);

            if ($cursoActual) {
                $gruposQuery->where(function ($q) use ($cursoActual) {
                    $q->where('curso_academico_id', $cursoActual->id)
                      ->orWhereNull('curso_academico_id');
                });
            }

            if (!$isAdminOrCoord && $isProfesor) {
                $profesorId = $user->profesor?->id;
                $gruposQuery->where(function ($q) use ($user, $profesorId) {
                    $q->where('tutor_id', $user->id);
                    if ($profesorId) {
                        $q->orWhereHas('profesores', fn($qp) => $qp->where('profesores.id', $profesorId));
                    }
                });
            }

            $grupos = $gruposQuery->with([
                'linea.ciclo',
                'tutor',
                'alumnos' => fn($q) => $q->whereHas('user', fn($u) => $u->where('is_active', true)),
                'alumnos.grupos' => function ($q) use ($cursoActual) {
                    $q->where('grupos.is_active', true)->with('linea');
                    if ($cursoActual) {
                        $q->where(function ($qc) use ($cursoActual) {
                            $qc->whereNull('alumno_grupo.curso_academico_id')
                               ->orWhere('alumno_grupo.curso_academico_id', $cursoActual->id);
                        });
                    }
                },
            ])
            ->get()
            ->sortBy(fn($g) => StrSort::normalize($g->nombre))
            ->values();

            $allAlumnoIds = $grupos->flatMap->alumnos->pluck('id')->unique();

            $alumnosConCandidaturaIds = SolicitudPractica::whereIn('alumno_id', $allAlumnoIds)
                ->where('estado', 'aceptado')
                ->whereHas('oferta', fn($q) => $q->where('estado', '!=', \App\Models\OfertaPractica::ESTADO_CERRADA))
                ->pluck('alumno_id')
                ->unique();

            // Cargar prácticas vinculadas por alumno_id o a través de la tabla pivote alumno_practica (prácticas compartidas)
            $practicasQuery = Practica::query();
            if ($cursoActual) {
                $practicasQuery->where(function ($q) use ($cursoActual) {
                    $q->where('curso_academico_id', $cursoActual->id)
                      ->orWhereNull('curso_academico_id');
                });
            }
            $practicas = $practicasQuery->where(function ($q) use ($allAlumnoIds) {
                $q->whereIn('alumno_id', $allAlumnoIds)
                  ->orWhereHas('alumnos', fn($qa) => $qa->whereIn('alumnos.id', $allAlumnoIds));
            })->with('alumnos')->get();

            $alumnosConPracticaIds = $practicas->flatMap(function ($p) {
                return $p->alumnos->pluck('id')->push($p->alumno_id);
            })->filter()->unique();

            $alumnosConCandidaturaGlobal = $alumnosConCandidaturaIds->flip();
            $alumnosConPracticaGlobal = $alumnosConPracticaIds->flip();

            $gruposPracticasStats = $grupos->map(function ($grupo) use ($user, $alumnosConCandidaturaGlobal, $alumnosConPracticaGlobal) {
                $alumnosDelGrupo = $grupo->alumnos->filter(function ($a) use ($grupo) {
                    return !$grupo->curso_academico_id
                        || $a->pivot->curso_academico_id === null
                        || (int)$a->pivot->curso_academico_id === (int)$grupo->curso_academico_id;
                });

                $totalAlumnos = $alumnosDelGrupo->count();

                // Alumnado elegible que realiza prácticas en este grupo este curso
                $alumnosElegibles = $alumnosDelGrupo->filter(fn($a) => $a->esElegibleEnGrupo($grupo));
                $totalElegibles = $alumnosElegibles->count();

                // Alumnado que falta por tener empresa asignada:
                // alumnado elegible en este grupo este curso que aún no tiene práctica confirmada
                $alumnosFaltanPorEmpresa = $alumnosElegibles->filter(fn($a) => !$alumnosConPracticaGlobal->has($a->id));

                $faltanPorEmpresa = $alumnosFaltanPorEmpresa->count();
                $conCandidatura = $alumnosFaltanPorEmpresa
                    ->filter(fn($a) => $alumnosConCandidaturaGlobal->has($a->id))
                    ->count();
                $conPractica = $alumnosElegibles->filter(fn($a) => $alumnosConPracticaGlobal->has($a->id))->count();
                $esTutor = (int) $grupo->tutor_id === (int) $user->id;

                return [
                    'grupo' => $grupo,
                    'es_tutor' => $esTutor,
                    'total_alumnos' => $totalAlumnos,
                    'total_elegibles' => $totalElegibles,
                    'con_oferta' => $conCandidatura,
                    'con_candidatura' => $conCandidatura,
                    'faltan_por_empresa' => $faltanPorEmpresa,
                    'con_practica' => $conPractica,
                ];
            });
        }

        $practicasSinHorasProfesor = collect();
        if ($user && $user->profesor) {
            $practicasSinHorasProfesor = Practica::with(['alumno.user', 'alumnos.user', 'empresa', 'cursoAcademico'])
                ->where('tutor_docente_id', $user->profesor->id)
                ->where(function ($q) {
                    $q->whereNull('horas_acumuladas')
                      ->orWhere('horas_acumuladas', '<=', 0);
                })
                ->orderBy('fecha_inicio')
                ->get();
        }

        return view('dashboard', compact('gruposPracticasStats', 'isAdminOrCoord', 'isProfesor', 'practicasSinHorasProfesor'));
    }
}
