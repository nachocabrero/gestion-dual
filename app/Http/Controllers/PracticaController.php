<?php

namespace App\Http\Controllers;

use App\Models\Alumno;
use App\Models\CursoAcademico;
use App\Models\Empresa;
use App\Models\Practica;
use App\Models\Profesor;
use App\Models\TutorLaboral;
use App\Services\NotificacionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Controlador de gestión de prácticas.
 */
class PracticaController extends Controller
{
    public function __construct(protected NotificacionService $notificacionService) {}
    /**
     * Listar prácticas.
     */
    public function index(Request $request): View
    {
        $user = auth()->user();
        abort_unless($user->hasAnyRole([\App\Models\User::ROLE_ADMIN, \App\Models\User::ROLE_COORDINADOR_DUAL, \App\Models\User::ROLE_PROFESOR, \App\Models\User::ROLE_EMPRESA]), 403);

        $query = Practica::with(['alumno.user', 'alumnos.user', 'empresa', 'tutorLaboral', 'cursoAcademico']);

        $isAdminOrCoordinador = $user->hasAnyRole([\App\Models\User::ROLE_ADMIN, \App\Models\User::ROLE_COORDINADOR_DUAL]);

        if (!$isAdminOrCoordinador && $user->hasRole(\App\Models\User::ROLE_EMPRESA) && !$user->hasRole(\App\Models\User::ROLE_PROFESOR)) {
            $empresa = $user->empresa;
            if ($empresa) {
                $query->where('empresa_id', $empresa->id);
            } else {
                $query->whereRaw('1 = 0');
            }
        } elseif (!$isAdminOrCoordinador && $user->hasRole(\App\Models\User::ROLE_PROFESOR)) {
            $tutorGroupIds = \App\Models\Grupo::where('tutor_id', $user->id)->pluck('id');
            $impartidosGroupIds = $user->profesor ? $user->profesor->gruposImpartidos()->pluck('grupos.id') : collect();
            $allGroupIds = $tutorGroupIds->merge($impartidosGroupIds)->unique()->filter()->values();

            $query->where(function ($qp) use ($user, $allGroupIds) {
                $qp->whereHas('alumno', function ($q) use ($user, $allGroupIds) {
                    $q->where('tutor_practicas_id', $user->id)
                      ->orWhereHas('grupos', function ($qGrupos) use ($allGroupIds) {
                          $qGrupos->whereIn('grupos.id', $allGroupIds);
                      });
                })->orWhereHas('alumnos', function ($q) use ($user, $allGroupIds) {
                    $q->where('tutor_practicas_id', $user->id)
                      ->orWhereHas('grupos', function ($qGrupos) use ($allGroupIds) {
                          $qGrupos->whereIn('grupos.id', $allGroupIds);
                      });
                })->orWhere('tutor_docente_id', $user->profesor?->id);
            });
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->whereHas('alumno.user', function ($q2) use ($search) {
                    \App\Support\StrSort::whereLike($q2, 'name', $search);
                })->orWhereHas('alumnos.user', function ($q2) use ($search) {
                    \App\Support\StrSort::whereLike($q2, 'name', $search);
                })->orWhereHas('empresa', function ($q2) use ($search) {
                    \App\Support\StrSort::whereLike($q2, 'nombre', $search);
                });
            });
        }

        if ($request->filled('convenio')) {
            $query->where('convenio_firmado', $request->convenio === 'si');
        }

        if ($request->filled('curso_academico_id')) {
            $query->where('curso_academico_id', $request->curso_academico_id);
        }

        $perPage = (int) $request->input('per_page', 15);
        if (!in_array($perPage, [10, 15, 25, 50])) {
            $perPage = 15;
        }

        $practicas = $query->orderBy('fecha_inicio', 'desc')->paginate($perPage)->withQueryString();
        $cursos = CursoAcademico::active()->get();

        return view('practicas.index', compact('practicas', 'cursos'));
    }

    /**
     * Mostrar formulario de creación.
     */
    public function create(Request $request): View
    {
        $user = auth()->user();
        abort_unless($user->hasAnyRole([\App\Models\User::ROLE_ADMIN, \App\Models\User::ROLE_COORDINADOR_DUAL, \App\Models\User::ROLE_PROFESOR]), 403);

        $isAdminOrCoordinador = $user->hasAnyRole([\App\Models\User::ROLE_ADMIN, \App\Models\User::ROLE_COORDINADOR_DUAL]);

        if (!$isAdminOrCoordinador && $user->hasRole(\App\Models\User::ROLE_PROFESOR)) {
            $tutorGroupIds = \App\Models\Grupo::where('tutor_id', $user->id)->pluck('id');
            $impartidosGroupIds = $user->profesor ? $user->profesor->gruposImpartidos()->pluck('grupos.id') : collect();
            $allGroupIds = $tutorGroupIds->merge($impartidosGroupIds)->unique()->filter()->values();

            $alumnos = Alumno::puedenHacerPracticas()
                ->where(function ($q) use ($user, $allGroupIds) {
                    $q->where('tutor_practicas_id', $user->id)
                      ->orWhereHas('grupos', fn($gq) => $gq->whereIn('grupos.id', $allGroupIds));
                })
                ->with('user')
                ->get();
        } else {
            $alumnos = Alumno::puedenHacerPracticas()->with('user')->get();
        }

        $preselectedAlumnoId = $request->filled('alumno_id') ? (int) $request->input('alumno_id') : null;
        $preselectedEmpresaId = $request->filled('empresa_id') ? (int) $request->input('empresa_id') : null;
        $preselectedOfertaId = $request->filled('oferta_id') ? (int) $request->input('oferta_id') : null;

        $preselectedOferta = $preselectedOfertaId
            ? \App\Models\OfertaPractica::with('calendarioPractica')->find($preselectedOfertaId)
            : null;
        $preselectedFechaInicio = $preselectedOferta?->calendarioPractica?->fecha_inicio?->format('Y-m-d');
        $preselectedFechaFin = $preselectedOferta?->calendarioPractica?->fecha_fin?->format('Y-m-d');
        $preselectedHorasAcumuladas = $preselectedOferta?->calendarioPractica?->horas_totales;
        if ($preselectedOferta && !$preselectedEmpresaId) {
            $preselectedEmpresaId = $preselectedOferta->empresa_id;
        }

        if ($preselectedAlumnoId && !$alumnos->contains('id', $preselectedAlumnoId)) {
            $alumnoExtra = Alumno::with('user')->find($preselectedAlumnoId);
            if ($alumnoExtra && $alumnoExtra->puedeHacerPracticas()) {
                $alumnos->push($alumnoExtra);
            }
        }

        $alumnos = $alumnos->sortBy(fn($a) => \App\Support\StrSort::normalize($a->user?->name))->values();

        $alumnosData = $alumnos->map(fn($a) => [
            'id' => $a->id,
            'nombre' => $a->user?->name ?? ('Alumno #' . $a->id),
            'horas_primero' => (int) ($a->horas_practicas_primero ?? 0),
            'empresa_primero' => $a->empresa_practicas_primero ?? '',
        ])->values();

        $empresas = Empresa::active()->get()->sortBy(fn($e) => \App\Support\StrSort::normalize($e->nombre))->values();
        $tutores = TutorLaboral::with('empresa')->get()->sortBy(fn($t) => \App\Support\StrSort::normalize($t->nombre))->values();
        $cursos = CursoAcademico::active()->get();

        $tutoresData = $tutores->map(fn($t) => [
            'id' => $t->id,
            'nombre' => $t->nombre,
            'empresa_id' => $t->empresa_id,
        ])->values();

        $profesores = Profesor::active()
            ->with('user')
            ->get()
            ->sortBy(fn($p) => \App\Support\StrSort::normalize($p->user?->name))
            ->values();

        $preselectedTutorDocenteId = null;
        if ($user->hasRole(\App\Models\User::ROLE_PROFESOR) && $user->profesor) {
            $preselectedTutorDocenteId = $user->profesor->id;
        } elseif ($preselectedAlumnoId) {
            $alumnoSel = $alumnos->firstWhere('id', $preselectedAlumnoId);
            if ($alumnoSel && $alumnoSel->tutor_practicas_id) {
                $profTutor = Profesor::where('user_id', $alumnoSel->tutor_practicas_id)->first();
                $preselectedTutorDocenteId = $profTutor?->id;
            }
        }

        return view('practicas.create', compact(
            'alumnos',
            'empresas',
            'tutores',
            'cursos',
            'profesores',
            'alumnosData',
            'tutoresData',
            'preselectedAlumnoId',
            'preselectedEmpresaId',
            'preselectedOfertaId',
            'preselectedTutorDocenteId',
            'preselectedFechaInicio',
            'preselectedFechaFin',
            'preselectedHorasAcumuladas'
        ));
    }

    /**
     * Guardar práctica.
     */
    public function store(Request $request): RedirectResponse
    {
        $user = auth()->user();
        abort_unless($user->hasAnyRole([\App\Models\User::ROLE_ADMIN, \App\Models\User::ROLE_COORDINADOR_DUAL, \App\Models\User::ROLE_PROFESOR]), 403);

        $errors = Practica::validarDatos($request->all());

        if (!empty($errors)) {
            return back()->withErrors($errors)->withInput();
        }

        $alumnoIds = $request->input('alumno_ids', []);
        if (empty($alumnoIds) && $request->filled('alumno_id')) {
            $alumnoIds = [(int) $request->input('alumno_id')];
        }
        $alumnoIds = array_values(array_unique(array_filter(array_map('intval', (array) $alumnoIds))));

        if (empty($alumnoIds)) {
            return back()->withErrors(['alumno_ids' => 'Debes seleccionar al menos un alumno para las prácticas.'])->withInput();
        }

        $validated = $request->validate([
            'alumno_id' => 'nullable|exists:alumnos,id',
            'alumno_ids' => 'nullable|array|min:1',
            'alumno_ids.*' => 'exists:alumnos,id',
            'empresa_id' => 'required|exists:empresas,id',
            'oferta_id' => 'nullable|exists:ofertas_practicas,id',
            'tutor_laboral_id' => 'nullable|exists:tutores_laborales,id',
            'tutor_docente_id' => 'required|exists:profesores,id',
            'curso_academico_id' => 'required|exists:cursos_academicos,id',
            'fecha_inicio' => 'required|date',
            'fecha_fin' => 'required|date|after_or_equal:fecha_inicio',
            'horas_acumuladas' => 'required|integer|min:1',
            'convenio_firmado' => 'boolean',
        ], [
            'tutor_docente_id.required' => 'Debes asignar un tutor docente a las prácticas.',
            'tutor_docente_id.exists' => 'El tutor docente seleccionado no es válido.',
            'horas_acumuladas.min' => 'No se permite que una práctica tenga 0h; indica al menos 1 hora.',
        ]);

        $alumnos = Alumno::whereIn('id', $alumnoIds)->with('user', 'grupos.linea.ciclo')->get();
        foreach ($alumnos as $al) {
            if (!$al->puedeHacerPracticas()) {
                return back()->withErrors(['alumno_ids' => "El alumno {$al->user?->name} no puede realizar prácticas este curso."])->withInput();
            }
        }

        if (!empty($validated['tutor_laboral_id'])) {
            $tutorBelongs = TutorLaboral::where('id', $validated['tutor_laboral_id'])
                ->where('empresa_id', $validated['empresa_id'])
                ->exists();
            if (!$tutorBelongs) {
                return back()->withErrors(['tutor_laboral_id' => 'El tutor laboral seleccionado debe pertenecer a la empresa elegida.'])->withInput();
            }
        }

        if (!$user->hasAnyRole([\App\Models\User::ROLE_ADMIN, \App\Models\User::ROLE_COORDINADOR_DUAL]) && $user->hasRole(\App\Models\User::ROLE_PROFESOR)) {
            foreach ($alumnoIds as $aId) {
                $this->authorizeProfesorAlumno($user, $aId);
            }
        }

        $primerAlumno = $alumnos->first();
        $grupo = $primerAlumno?->gruposActuales()?->first() ?? $primerAlumno?->grupos?->first();
        $empresa = Empresa::find($validated['empresa_id']);
        $codigoConvenio = Practica::generarCodigoConvenio($grupo, $empresa, $alumnos);

        $practicaData = $validated;
        $practicaData['alumno_id'] = $primerAlumno?->id;
        $practicaData['codigo_convenio'] = $codigoConvenio;

        $practica = Practica::create($practicaData);
        $practica->alumnos()->sync($alumnoIds);

        // Notificar a los alumnos la formalización oficial de su práctica
        $this->notificacionService->practicaFormalizada($practica);

        if (!empty($validated['oferta_id'])) {
            $oferta = \App\Models\OfertaPractica::find($validated['oferta_id']);
            if ($oferta) {
                \App\Models\SolicitudPractica::where('oferta_id', $oferta->id)
                    ->whereIn('alumno_id', $alumnoIds)
                    ->update(['estado' => 'aceptado']);

                foreach ($alumnoIds as $aId) {
                    \App\Models\OfertaPractica::desasignarAlumnoDeOtrasOfertas((int) $aId, (int) $oferta->id);
                }

                $plazasFormalizadas = Practica::where('oferta_id', $oferta->id)
                    ->with('alumnos:id')
                    ->get()
                    ->flatMap(fn($p) => $p->alumnos->pluck('id')->push($p->alumno_id))
                    ->filter()
                    ->unique()
                    ->count();

                if ($plazasFormalizadas >= $oferta->num_alumnos) {
                    $oferta->update(['estado' => 'cerrada']);
                }
            }

            $total = $practica->totalHorasAlumno();
            $msg = 'Práctica registrada correctamente y vinculada a la oferta.';
            if ($total < 500) {
                return redirect()->route('ofertas.show', $validated['oferta_id'])
                    ->with('warning', "{$msg} Total acumulado del alumno: {$total}h. Aún no se alcanzan las 500h mínimas entre 1º y 2º.");
            }
            return redirect()->route('ofertas.show', $validated['oferta_id'])
                ->with('success', $msg);
        }

        foreach ($alumnoIds as $aId) {
            \App\Models\OfertaPractica::desasignarAlumnoDeOtrasOfertas((int) $aId, null);
        }

        return $this->redirigirTrasGuardar($practica, 'Práctica registrada correctamente.');
    }

    /**
     * Mostrar práctica.
     */
    public function show(Practica $practica): View
    {
        $user = auth()->user();
        abort_unless($user->hasAnyRole([\App\Models\User::ROLE_ADMIN, \App\Models\User::ROLE_COORDINADOR_DUAL, \App\Models\User::ROLE_PROFESOR, \App\Models\User::ROLE_EMPRESA, \App\Models\User::ROLE_ALUMNO]), 403);

        $isAdminOrCoordinador = $user->hasAnyRole([\App\Models\User::ROLE_ADMIN, \App\Models\User::ROLE_COORDINADOR_DUAL]);

        $practica->load(['alumno.user', 'alumnos.user', 'empresa', 'tutorLaboral', 'tutorDocente.user', 'cursoAcademico']);

        if (!$isAdminOrCoordinador && $user->hasRole(\App\Models\User::ROLE_EMPRESA) && !$user->hasRole(\App\Models\User::ROLE_PROFESOR)) {
            $empresa = $user->empresa;
            abort_unless($empresa && (int) $practica->empresa_id === (int) $empresa->id, 403, 'No tienes permiso para acceder a prácticas de otra empresa.');
        } elseif (!$isAdminOrCoordinador && $user->hasRole(\App\Models\User::ROLE_PROFESOR)) {
            $this->authorizeProfesorPractica($user, $practica);
        } elseif (!$isAdminOrCoordinador && $user->hasRole(\App\Models\User::ROLE_ALUMNO)) {
            $pertenece = $user->alumno && ($practica->alumnos->contains('id', $user->alumno->id) || (int) $practica->alumno_id === (int) $user->alumno->id);
            abort_unless($pertenece, 403, 'No tienes permiso para acceder a prácticas de otro alumno.');
        }

        return view('practicas.show', compact('practica'));
    }

    /**
     * Mostrar formulario de edición.
     */
    public function edit(Practica $practica): View
    {
        $user = auth()->user();
        abort_unless($user->hasAnyRole([\App\Models\User::ROLE_ADMIN, \App\Models\User::ROLE_COORDINADOR_DUAL, \App\Models\User::ROLE_PROFESOR]), 403);
        $this->abortIfConvenioFirmado($practica);

        $isAdminOrCoordinador = $user->hasAnyRole([\App\Models\User::ROLE_ADMIN, \App\Models\User::ROLE_COORDINADOR_DUAL]);

        $practica->load(['alumno.user', 'alumnos.user', 'empresa', 'tutorLaboral', 'tutorDocente.user', 'cursoAcademico']);

        $assignedAlumnoIds = $practica->alumnos->pluck('id')->all();
        if (empty($assignedAlumnoIds) && $practica->alumno_id) {
            $assignedAlumnoIds = [(int) $practica->alumno_id];
        }

        if (!$isAdminOrCoordinador && $user->hasRole(\App\Models\User::ROLE_PROFESOR)) {
            $this->authorizeProfesorPractica($user, $practica);

            $tutorGroupIds = \App\Models\Grupo::where('tutor_id', $user->id)->pluck('id');
            $impartidosGroupIds = $user->profesor ? $user->profesor->gruposImpartidos()->pluck('grupos.id') : collect();
            $allGroupIds = $tutorGroupIds->merge($impartidosGroupIds)->unique()->filter()->values();

            $alumnos = Alumno::where('tutor_practicas_id', $user->id)
                ->orWhereHas('grupos', fn($q) => $q->whereIn('grupos.id', $allGroupIds))
                ->orWhereIn('id', $assignedAlumnoIds)
                ->with('user')
                ->get();
        } else {
            $alumnos = Alumno::with('user')->get();
        }

        $alumnos = $alumnos->sortBy(fn($a) => \App\Support\StrSort::normalize($a->user?->name))->values();

        $alumnosData = $alumnos->map(fn($a) => [
            'id' => $a->id,
            'nombre' => $a->user?->name ?? ('Alumno #' . $a->id),
            'horas_primero' => (int) ($a->horas_practicas_primero ?? 0),
            'empresa_primero' => $a->empresa_practicas_primero ?? '',
        ])->values();

        $empresas = Empresa::active()->get()->sortBy(fn($e) => \App\Support\StrSort::normalize($e->nombre))->values();
        $tutores = TutorLaboral::with('empresa')->get()->sortBy(fn($t) => \App\Support\StrSort::normalize($t->nombre))->values();
        $cursos = CursoAcademico::active()->get();

        $tutoresData = $tutores->map(fn($t) => [
            'id' => $t->id,
            'nombre' => $t->nombre,
            'empresa_id' => $t->empresa_id,
        ])->values();

        $profesores = Profesor::active()
            ->with('user')
            ->get()
            ->sortBy(fn($p) => \App\Support\StrSort::normalize($p->user?->name))
            ->values();

        return view('practicas.edit', compact('practica', 'alumnos', 'empresas', 'tutores', 'cursos', 'profesores', 'alumnosData', 'tutoresData', 'assignedAlumnoIds'));
    }

    /**
     * Actualizar práctica.
     */
    public function update(Request $request, Practica $practica): RedirectResponse
    {
        $user = auth()->user();
        abort_unless($user->hasAnyRole([\App\Models\User::ROLE_ADMIN, \App\Models\User::ROLE_COORDINADOR_DUAL, \App\Models\User::ROLE_PROFESOR]), 403);
        $this->abortIfConvenioFirmado($practica);

        if (!$user->hasAnyRole([\App\Models\User::ROLE_ADMIN, \App\Models\User::ROLE_COORDINADOR_DUAL]) && $user->hasRole(\App\Models\User::ROLE_PROFESOR)) {
            $this->authorizeProfesorPractica($user, $practica);
        }

        $errors = Practica::validarDatos($request->all());

        if (!empty($errors)) {
            return back()->withErrors($errors)->withInput();
        }

        $alumnoIds = $request->input('alumno_ids', []);
        if (empty($alumnoIds) && $request->filled('alumno_id')) {
            $alumnoIds = [(int) $request->input('alumno_id')];
        }
        $alumnoIds = array_values(array_unique(array_filter(array_map('intval', (array) $alumnoIds))));

        if (empty($alumnoIds)) {
            return back()->withErrors(['alumno_ids' => 'Debes seleccionar al menos un alumno para las prácticas.'])->withInput();
        }

        $validated = $request->validate([
            'alumno_id' => 'nullable|exists:alumnos,id',
            'alumno_ids' => 'nullable|array|min:1',
            'alumno_ids.*' => 'exists:alumnos,id',
            'empresa_id' => 'required|exists:empresas,id',
            'tutor_laboral_id' => 'nullable|exists:tutores_laborales,id',
            'tutor_docente_id' => 'required|exists:profesores,id',
            'curso_academico_id' => 'required|exists:cursos_academicos,id',
            'fecha_inicio' => 'required|date',
            'fecha_fin' => 'required|date|after_or_equal:fecha_inicio',
            'horas_acumuladas' => 'required|integer|min:1',
            'convenio_firmado' => 'boolean',
        ], [
            'tutor_docente_id.required' => 'Debes asignar un tutor docente a las prácticas.',
            'tutor_docente_id.exists' => 'El tutor docente seleccionado no es válido.',
            'horas_acumuladas.min' => 'No se permite que una práctica tenga 0h; indica al menos 1 hora.',
        ]);

        $validated['alumno_id'] = $alumnoIds[0];

        $practica->fill($validated);
        $practica->alumnos()->sync($alumnoIds);
        $practica->load('alumnos');
        $practica->codigo_convenio = Practica::generarCodigoConvenioParaPractica($practica);
        $practica->save();

        return $this->redirigirTrasGuardar($practica, 'Práctica actualizada correctamente.', 'show');
    }

    /**
     * Eliminar práctica.
     */
    public function destroy(Practica $practica): RedirectResponse
    {
        abort_unless(auth()->user()->hasRole(\App\Models\User::ROLE_ADMIN), 403);

        $practica->delete();

        return redirect()->route('practicas.index')->with('success', 'Práctica eliminada correctamente.');
    }

    /**
     * Ver prácticas de un alumno.
     */
    public function misPracticas(): View
    {
        $alumno = auth()->user()->alumno;

        abort_unless($alumno, 403);

        $practicas = Practica::where(function ($q) use ($alumno) {
                $q->where('alumno_id', $alumno->id)
                  ->orWhereHas('alumnos', fn($qa) => $qa->where('alumnos.id', $alumno->id));
            })
            ->with(['empresa', 'tutorLaboral', 'cursoAcademico', 'alumnos.user'])
            ->orderBy('fecha_inicio', 'desc')
            ->get();

        return view('practicas.mis-practicas', compact('practicas'));
    }

    /**
     * Actualizar horas (para profesor/coordinador/admin).
     */
    public function actualizarHoras(Request $request, Practica $practica): RedirectResponse
    {
        $user = auth()->user();
        abort_unless($user->hasAnyRole([\App\Models\User::ROLE_ADMIN, \App\Models\User::ROLE_COORDINADOR_DUAL, \App\Models\User::ROLE_PROFESOR]), 403);
        $this->abortIfConvenioFirmado($practica);

        if (!$user->hasAnyRole([\App\Models\User::ROLE_ADMIN, \App\Models\User::ROLE_COORDINADOR_DUAL]) && $user->hasRole(\App\Models\User::ROLE_PROFESOR)) {
            $this->authorizeProfesorPractica($user, $practica);
        }

        $validated = $request->validate([
            'horas_acumuladas' => 'required|integer|min:1',
            'convenio_firmado' => 'boolean',
        ], [
            'horas_acumuladas.min' => 'No se permite que una práctica tenga 0h; indica al menos 1 hora.',
        ]);

        $practica->update($validated);

        // Notificar si se firma el convenio por primera vez
        if (isset($validated['convenio_firmado']) && $validated['convenio_firmado'] && !$practica->getRawOriginal('convenio_firmado')) {
            $this->notificacionService->acuerdoCambiado(
                $practica->alumno_id,
                'firmado'
            );
        }

        return back()->with('success', 'Horas actualizadas correctamente.');
    }

    /**
     * Impedir la edición de una práctica cuyo convenio ya ha sido marcado como firmado.
     */
    private function abortIfConvenioFirmado(Practica $practica): void
    {
        abort_if(
            $practica->convenio_firmado,
            403,
            'No se puede editar una práctica que ya tiene el convenio firmado.'
        );
    }

    /**
     * Autorizar acceso de profesor a una práctica.
     */
    private function authorizeProfesorPractica(\App\Models\User $user, Practica $practica): void
    {
        if ($user->profesor && (int) $practica->tutor_docente_id === (int) $user->profesor->id) {
            return;
        }

        $alumnoIds = $practica->alumnos()->pluck('alumnos.id')->all();
        if (empty($alumnoIds) && $practica->alumno_id) {
            $alumnoIds = [(int) $practica->alumno_id];
        }

        foreach ($alumnoIds as $aId) {
            try {
                $this->authorizeProfesorAlumno($user, (int) $aId);
                return;
            } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
                // Siguiente alumno
            }
        }

        abort(403);
    }

    /**
     * Autorizar que un alumno pertenece al ámbito del profesor.
     */
    private function authorizeProfesorAlumno(\App\Models\User $user, int $alumnoId): void
    {
        $tutorGroupIds = \App\Models\Grupo::where('tutor_id', $user->id)->pluck('id');
        $impartidosGroupIds = $user->profesor ? $user->profesor->gruposImpartidos()->pluck('grupos.id') : collect();
        $allGroupIds = $tutorGroupIds->merge($impartidosGroupIds)->unique()->filter()->values();

        $alumno = Alumno::find($alumnoId);
        $esTutorPracticas = $alumno && $alumno->tutor_practicas_id === $user->id;
        $enGrupo = $alumno && $alumno->grupos()->whereIn('grupos.id', $allGroupIds)->exists();

        abort_unless($esTutorPracticas || $enGrupo, 403);
    }

    /**
     * Redirigir tras crear/actualizar una práctica, con aviso si el total
     * acumulado del alumno aún no alcanza las 500h mínimas entre 1º y 2º.
     */
    private function redirigirTrasGuardar(Practica $practica, string $mensajeExito, string $destino = 'index'): RedirectResponse
    {
        $total = $practica->totalHorasAlumno();

        if ($total < 500) {
            return redirect()->route('practicas.' . $destino, $destino === 'show' ? $practica : [])
                ->with('warning', "{$mensajeExito} Total acumulado del alumno: {$total}h. Aún no se alcanzan las 500h mínimas entre 1º y 2º.");
        }

        return redirect()->route('practicas.' . $destino, $destino === 'show' ? $practica : [])
            ->with('success', $mensajeExito);
    }
}