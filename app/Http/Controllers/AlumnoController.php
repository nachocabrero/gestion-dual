<?php

namespace App\Http\Controllers;

use App\Models\Alumno;
use App\Models\Asignatura;
use App\Models\Familia;
use App\Models\Ciclo;
use App\Models\Linea;
use App\Models\Grupo;
use App\Models\CursoAcademico;
use App\Models\User;
use App\Services\DocumentUploadService;
use App\Support\StrSort;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

/**
 * Controlador de gestión de alumnos.
 * Acceso: Admin, Coordinador Dual, Profesor (solo su grupo).
 */
class AlumnoController extends Controller
{
    /**
     * Listar todos los alumnos con filtros.
     */
    public function index(Request $request): View
    {
        abort_unless(auth()->user()->hasAnyRole([User::ROLE_ADMIN, User::ROLE_COORDINADOR_DUAL, User::ROLE_PROFESOR]), 403);

        $cursoSeleccionadoId = $request->filled('curso_academico_id') 
            ? (int) $request->curso_academico_id 
            : CursoAcademico::active()->orderBy('fecha_inicio', 'desc')->value('id');

        $query = Alumno::with([
            'user', 
            'grupos' => function($q) use ($cursoSeleccionadoId) {
                if ($cursoSeleccionadoId) {
                    $q->where('alumno_grupo.curso_academico_id', $cursoSeleccionadoId);
                }
            },
            'grupos.linea.ciclo',
            'tutorPracticas',
            'practicas.empresa',
            'solicitudesPracticas' => fn($q) => $q->whereIn('estado', ['aceptado', 'pendiente'])
                ->whereHas('oferta', fn($qo) => $qo->where('estado', '!=', \App\Models\OfertaPractica::ESTADO_CERRADA))
                ->with('oferta.empresa'),
        ]);

        // Ordenar alfabéticamente por nombre de usuario en base de datos (insensible a tildes)
        $query->join('users', 'alumnos.user_id', '=', 'users.id')
            ->select('alumnos.*');
        \App\Support\StrSort::applyOrderBy($query, 'users.name', 'asc');

        // Filtro por grupo
        if ($request->filled('grupo_id')) {
            $grupoId = (int) $request->grupo_id;
            $query->whereHas('grupos', fn($q) => $q->where('grupos.id', $grupoId));
        }

        // Otros Filtros
        if ($request->filled('familia')) {
            $query->whereHas('grupos.linea.ciclo.familia', fn($q) => $q->where('codigo', $request->familia));
        }
        if ($request->filled('ciclo')) {
            $query->whereHas('grupos.linea.ciclo', fn($q) => $q->where('codigo', $request->ciclo));
        }
        if ($request->filled('linea')) {
            $query->whereHas('grupos.linea', fn($q) => $q->where('turno', $request->linea));
        }

        // Filtro por curso académico: por defecto el curso actual activo (o el seleccionado por el usuario)
        $cursoActual = CursoAcademico::active()->orderBy('fecha_inicio', 'desc')->first()
            ?? CursoAcademico::orderBy('fecha_inicio', 'desc')->first();

        $selectedCursoId = null;
        if ($request->has('curso_academico_id')) {
            if ($request->filled('curso_academico_id')) {
                $selectedCursoId = (int) $request->curso_academico_id;
            }
            // Si viene vacío explícitamente (curso_academico_id=""), el usuario eligió "Todos los cursos"
        } else {
            // Por defecto, curso académico actual
            $selectedCursoId = $cursoActual?->id;
        }

        if ($selectedCursoId) {
            $query->where(function ($q) use ($selectedCursoId, $cursoActual) {
                $q->whereHas('grupos', function ($gq) use ($selectedCursoId, $cursoActual) {
                    $gq->where('alumno_grupo.curso_academico_id', $selectedCursoId)
                      ->orWhere('grupos.curso_academico_id', $selectedCursoId);

                    if ($cursoActual && $selectedCursoId === $cursoActual->id) {
                        $gq->orWhereNull('grupos.curso_academico_id');
                    }
                });

                // Si es el curso actual por defecto, incluir también alumnos sin ningún grupo asignado aún
                if ($cursoActual && $selectedCursoId === $cursoActual->id) {
                    $q->orWhereDoesntHave('grupos');
                }
            });
        }
        if ($request->filled('search')) {
            $query->where(function ($sub) use ($request) {
                StrSort::applySearch($sub, ['users.name', 'users.email', 'alumnos.dni'], $request->search);
            });
        }

        // Si es profesor (y no admin ni coordinador dual), solo ver sus grupos
        $allTeacherGroups = collect();
        if (auth()->user()->hasRole(User::ROLE_PROFESOR) && !auth()->user()->hasAnyRole([User::ROLE_ADMIN, User::ROLE_COORDINADOR_DUAL])) {
            $tutorGrupos = Grupo::where('tutor_id', auth()->id())->pluck('id');
            $impartidosGroupIds = auth()->user()->profesor ? auth()->user()->profesor->gruposImpartidos()->pluck('grupos.id') : collect();
            $allTeacherGroups = $tutorGrupos->merge($impartidosGroupIds)->unique()->filter()->values();
            $query->whereHas('grupos', fn($q) => $q->whereIn('grupos.id', $allTeacherGroups));
        }

        $perPage = (int) $request->input('per_page', 15);
        if (!in_array($perPage, [10, 15, 25, 50])) {
            $perPage = 15;
        }

        $alumnos = $query->paginate($perPage)->withQueryString();

        // Datos para filtros
        $familias = Familia::active()->get();
        $ciclos = Ciclo::active()->get();
        $lineas = Linea::active()->get();
        $cursos = CursoAcademico::orderBy('fecha_inicio', 'desc')->get();

        $gruposQuery = Grupo::query()->where('is_active', true);
        if ($selectedCursoId) {
            $gruposQuery->where(function ($q) use ($selectedCursoId, $cursoActual) {
                $q->where('curso_academico_id', $selectedCursoId);
                if ($cursoActual && $selectedCursoId === $cursoActual->id) {
                    $q->orWhereNull('curso_academico_id');
                }
            });
        }
        if (auth()->user()->hasRole(User::ROLE_PROFESOR) && !auth()->user()->hasAnyRole([User::ROLE_ADMIN, User::ROLE_COORDINADOR_DUAL])) {
            $gruposQuery->whereIn('id', $allTeacherGroups);
        }
        $grupos = $gruposQuery->with(['linea.ciclo', 'cursoAcademico'])->get()->sortBy(fn($g) => \App\Support\StrSort::normalize($g->nombre))->values();

        return view('alumnos.index', compact('alumnos', 'familias', 'ciclos', 'lineas', 'cursos', 'grupos', 'cursoActual', 'selectedCursoId'));
    }

    /**
     * Mostrar perfil completo de un alumno.
     */
    public function show(Alumno $alumno): View
    {
        $alumno->load([
            'user',
            'grupos.linea.ciclo.familia',
            'grupos.cursoAcademico',
            'grupos.tutor',
            'grupos.profesores' => function ($q) {
                $q->active();
            },
            'grupos.profesores.user',
            'tutorPracticas',
            'ciclosMatriculados',
            'practicas.empresa',
            'practicas.oferta',
            'practicas.cursoAcademico',
            'practicas.tutorLaboral',
            'proyectos.ciclo',
            'proyectos.cursoAcademico',
            'proyectos.imagenes',
        ]);

        $asigIds = $alumno->grupos->flatMap(fn($g) => $g->profesores->pluck('pivot.asignatura_id'))->filter()->unique()->values();
        if ($asigIds->isNotEmpty()) {
            $asignaturas = Asignatura::whereIn('id', $asigIds)->get()->keyBy('id');
            foreach ($alumno->grupos as $grupo) {
                foreach ($grupo->profesores as $profesor) {
                    if ($profesor->pivot && $profesor->pivot->asignatura_id) {
                        $profesor->pivot->setRelation('asignatura', $asignaturas->get($profesor->pivot->asignatura_id));
                    }
                }
            }
        }

        return view('alumnos.show', compact('alumno'));
    }

    /**
     * Formulario para crear alumno.
     */
    public function create(): View
    {
        $cursoActivo = \App\Models\CursoAcademico::active()->orderBy('fecha_inicio', 'desc')->first();
        $grupos = Grupo::where('is_active', true)
            ->when($cursoActivo, fn($q) => $q->where('curso_academico_id', $cursoActivo->id))
            ->with(['linea.ciclo.familia', 'tutor'])
            ->get();

        $tutores = User::active()
            ->where(function ($q) {
                $q->whereJsonContains('roles', User::ROLE_PROFESOR)
                  ->orWhereJsonContains('roles', User::ROLE_COORDINADOR_DUAL);
            })
            ->get()
            ->sortBy(fn($u) => \App\Support\StrSort::normalize($u->name))
            ->values();

        return view('alumnos.create', compact('grupos', 'tutores'));
    }

    /**
     * Guardar nuevo alumno.
     * RGPD: Verificar consentimiento antes de crear.
     */
    public function store(Request $request): RedirectResponse
    {
        $request->merge([
            'dni' => Alumno::normalizarDni($request->input('dni')),
            'numero_seguridad_social' => Alumno::normalizarNumeroSeguridadSocial($request->input('numero_seguridad_social')),
        ]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'dni' => Alumno::dniValidationRules(),
            'numero_seguridad_social' => Alumno::numeroSeguridadSocialValidationRules(false),
            'password' => ['required', 'confirmed'],
            'grupos_ids' => ['nullable', 'array'],
            'grupos_ids.*' => ['exists:grupos,id'],
            'linkedin_url' => ['nullable', 'url', 'max:500'],
            'portfolio_url' => ['nullable', 'url', 'max:500'],
            'telefono' => ['nullable', 'string', 'max:20'],
            'domicilio' => ['nullable', 'string', 'max:500'],
            'fecha_nacimiento' => ['nullable', 'date'],
            'tutor_practicas_id' => [
                'nullable',
                \Illuminate\Validation\Rule::exists('users', 'id')->where(fn($q) => $q->where('is_active', true)),
            ],
            'empresa_practicas_primero' => ['nullable', 'string', 'max:255'],
            'horas_practicas_primero' => ['nullable', 'integer', 'min:0', 'max:2000'],
            'certificado_practicas_primero' => Alumno::certificadoPracticasPrimeroValidationRules(false),
            'sin_practicas_primero' => ['nullable', 'boolean'],
            'repitiendo_modulos_primero' => ['nullable', 'boolean'],
            'no_hace_practicas_este_ano' => ['nullable', 'boolean'],
            'tiene_vehiculo_propio' => ['nullable', 'boolean'],
            'tiene_numero_seguridad_social' => ['nullable', 'boolean'],
            'matriculas' => ['nullable', 'array'],
            'matriculas.*.ciclo_id' => ['required_with:matriculas', 'exists:ciclos,id'],
            'matriculas.*.curso_academico' => ['required_with:matriculas', 'string', 'max:7'],
        ]);

        $linkedin = trim($validated['linkedin_url'] ?? '');
        $portfolio = trim($validated['portfolio_url'] ?? '');
        $validated['linkedin_url'] = ($linkedin === 'https://' || $linkedin === 'http://' || $linkedin === '') ? null : $linkedin;
        $validated['portfolio_url'] = ($portfolio === 'https://' || $portfolio === 'http://' || $portfolio === '') ? null : $portfolio;

        $sinPracticas = $request->boolean('sin_practicas_primero');
        $repitiendoModulos = $request->boolean('repitiendo_modulos_primero');
        $noHacePracticas = $request->boolean('no_hace_practicas_este_ano');
        $tieneVehiculo = $request->boolean('tiene_vehiculo_propio');
        $numeroSeguridadSocial = $validated['numero_seguridad_social'] ?? null;
        $tieneSeguridadSocial = ! empty($numeroSeguridadSocial) || $request->boolean('tiene_numero_seguridad_social');

        $certificadoUrl = (! $sinPracticas && $request->hasFile('certificado_practicas_primero'))
            ? app(DocumentUploadService::class)->storeSingleDocument(
                $request->file('certificado_practicas_primero'),
                'certificados_primero',
                'cert_'
            )
            : null;

        return DB::transaction(function () use ($validated, $sinPracticas, $repitiendoModulos, $noHacePracticas, $tieneVehiculo, $tieneSeguridadSocial, $numeroSeguridadSocial, $certificadoUrl) {
            // Crear usuario
            $user = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => bcrypt($validated['password']),
                'roles' => [User::ROLE_ALUMNO],
                'portfolio_url' => $validated['portfolio_url'] ?? null,
                'linkedin_url' => $validated['linkedin_url'] ?? null,
                'is_active' => true,
                'consent_rgpd' => true,
                'consent_rgpd_at' => now(),
            ]);

            // Crear alumno
            $alumno = Alumno::create([
                'user_id' => $user->id,
                'dni' => $validated['dni'],
                'linkedin_url' => $validated['linkedin_url'] ?? null,
                'portfolio_url' => $validated['portfolio_url'] ?? null,
                'telefono' => $validated['telefono'] ?? null,
                'domicilio' => $validated['domicilio'] ?? null,
                'fecha_nacimiento' => $validated['fecha_nacimiento'] ?? null,
                'tutor_practicas_id' => $validated['tutor_practicas_id'] ?? null,
                'sin_practicas_primero' => $sinPracticas,
                'repitiendo_modulos_primero' => $repitiendoModulos,
                'no_hace_practicas_este_ano' => $noHacePracticas,
                'tiene_vehiculo_propio' => $tieneVehiculo,
                'tiene_numero_seguridad_social' => $tieneSeguridadSocial,
                'numero_seguridad_social' => $numeroSeguridadSocial,
                'empresa_practicas_primero' => $sinPracticas ? null : ($validated['empresa_practicas_primero'] ?? null),
                'horas_practicas_primero' => $sinPracticas ? 0 : (isset($validated['horas_practicas_primero']) && $validated['horas_practicas_primero'] !== ''
                    ? (int) $validated['horas_practicas_primero']
                    : null),
                'certificado_practicas_primero_url' => $certificadoUrl,
            ]);

            if (!empty($validated['grupos_ids'])) {
                $alumno->grupos()->sync($validated['grupos_ids']);
            }

            // Matricular en ciclos
            if (!empty($validated['matriculas'])) {
                foreach ($validated['matriculas'] as $m) {
                    $alumno->ciclosMatriculados()->attach(
                        $m['ciclo_id'],
                        ['curso_academico' => $m['curso_academico'], 'matriculado_at' => now()]
                    );
                }
            }

            return redirect()->route('alumnos.index')
                ->with('success', 'Alumno creado correctamente.');
        });
    }

    /**
     * Formulario para editar alumno.
     */
    public function edit(Alumno $alumno): View
    {
        $alumno->load(['grupos', 'ciclosMatriculados']);
        $tutores = User::active()
            ->where(function ($q) {
                $q->whereJsonContains('roles', User::ROLE_PROFESOR)
                  ->orWhereJsonContains('roles', User::ROLE_COORDINADOR_DUAL);
            })
            ->get()
            ->sortBy(fn($u) => \App\Support\StrSort::normalize($u->name))
            ->values();

        $grupos = Grupo::where('is_active', true)
            ->with(['linea.ciclo.familia', 'cursoAcademico'])
            ->get()
            ->sortByDesc(fn($g) => $g->cursoAcademico?->fecha_inicio ?? now()->subYears(10)->toDateString())
            ->values();

        return view('alumnos.edit', compact('alumno', 'grupos', 'tutores'));
    }

    /**
     * Actualizar alumno.
     */
    public function update(Request $request, Alumno $alumno): RedirectResponse
    {
        $request->merge([
            'dni' => Alumno::normalizarDni($request->input('dni')),
            'numero_seguridad_social' => Alumno::normalizarNumeroSeguridadSocial($request->input('numero_seguridad_social')),
        ]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email,' . $alumno->user_id],
            'dni' => Alumno::dniValidationRules($alumno->id),
            'numero_seguridad_social' => Alumno::numeroSeguridadSocialValidationRules(false),
            'grupos_ids' => ['nullable', 'array'],
            'grupos_ids.*' => ['exists:grupos,id'],
            'linkedin_url' => ['nullable', 'url', 'max:500'],
            'portfolio_url' => ['nullable', 'url', 'max:500'],
            'telefono' => ['nullable', 'string', 'max:20'],
            'domicilio' => ['nullable', 'string', 'max:500'],
            'fecha_nacimiento' => ['nullable', 'date'],
            'tutor_practicas_id' => [
                'nullable',
                \Illuminate\Validation\Rule::exists('users', 'id')->where(fn($q) => $q->where('is_active', true)),
            ],
            'empresa_practicas_primero' => ['nullable', 'string', 'max:255'],
            'horas_practicas_primero' => ['nullable', 'integer', 'min:0', 'max:2000'],
            'certificado_practicas_primero' => Alumno::certificadoPracticasPrimeroValidationRules(false),
            'sin_practicas_primero' => ['nullable', 'boolean'],
            'repitiendo_modulos_primero' => ['nullable', 'boolean'],
            'no_hace_practicas_este_ano' => ['nullable', 'boolean'],
            'tiene_vehiculo_propio' => ['nullable', 'boolean'],
            'tiene_numero_seguridad_social' => ['nullable', 'boolean'],
        ]);

        $linkedin = trim($validated['linkedin_url'] ?? '');
        $portfolio = trim($validated['portfolio_url'] ?? '');
        $validated['linkedin_url'] = ($linkedin === 'https://' || $linkedin === 'http://' || $linkedin === '') ? null : $linkedin;
        $validated['portfolio_url'] = ($portfolio === 'https://' || $portfolio === 'http://' || $portfolio === '') ? null : $portfolio;

        $sinPracticas = $request->boolean('sin_practicas_primero');
        $repitiendoModulos = $request->boolean('repitiendo_modulos_primero');
        $noHacePracticas = $request->boolean('no_hace_practicas_este_ano');
        $tieneVehiculo = $request->boolean('tiene_vehiculo_propio');
        $numeroSeguridadSocial = $request->has('numero_seguridad_social')
            ? ($validated['numero_seguridad_social'] ?? null)
            : $alumno->numero_seguridad_social;
        $tieneSeguridadSocial = $request->has('numero_seguridad_social')
            ? ! empty($numeroSeguridadSocial)
            : $request->boolean('tiene_numero_seguridad_social');

        $gruposIds = $validated['grupos_ids'] ?? [];
        $esSegundo = false;
        if (!empty($gruposIds)) {
            $esSegundo = Grupo::whereIn('id', $gruposIds)->get()->contains(function ($g) {
                return (int) $g->numero === 2 || str_contains($g->nombre ?? '', '2º');
            });
        } else {
            $esSegundo = $alumno->esSegundoCurso();
        }

        $certificadoUrl = $alumno->certificado_practicas_primero_url;
        if (! $sinPracticas && $request->hasFile('certificado_practicas_primero')) {
            $certificadoUrl = app(DocumentUploadService::class)->storeSingleDocument(
                $request->file('certificado_practicas_primero'),
                'certificados_primero',
                'cert_',
                $alumno->certificado_practicas_primero_url
            );
        }

        return DB::transaction(function () use ($validated, $alumno, $sinPracticas, $repitiendoModulos, $noHacePracticas, $tieneVehiculo, $tieneSeguridadSocial, $numeroSeguridadSocial, $certificadoUrl, $gruposIds, $esSegundo) {
            // Actualizar usuario
            $alumno->user->update([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'portfolio_url' => $validated['portfolio_url'] ?? null,
                'linkedin_url' => $validated['linkedin_url'] ?? null,
            ]);

            $alumnoData = [
                'dni' => $validated['dni'],
                'linkedin_url' => $validated['linkedin_url'] ?? null,
                'portfolio_url' => $validated['portfolio_url'] ?? null,
                'telefono' => $validated['telefono'] ?? null,
                'domicilio' => $validated['domicilio'] ?? null,
                'fecha_nacimiento' => $validated['fecha_nacimiento'] ?? null,
                'tutor_practicas_id' => $validated['tutor_practicas_id'] ?? null,
                'no_hace_practicas_este_ano' => $noHacePracticas,
                'tiene_vehiculo_propio' => $tieneVehiculo,
                'tiene_numero_seguridad_social' => $tieneSeguridadSocial,
                'numero_seguridad_social' => $numeroSeguridadSocial,
            ];

            if ($esSegundo) {
                $alumnoData['sin_practicas_primero'] = $sinPracticas;
                $alumnoData['repitiendo_modulos_primero'] = $repitiendoModulos;
                $alumnoData['empresa_practicas_primero'] = $sinPracticas ? null : ($validated['empresa_practicas_primero'] ?? null);
                $alumnoData['horas_practicas_primero'] = $sinPracticas ? 0 : (isset($validated['horas_practicas_primero']) && $validated['horas_practicas_primero'] !== ''
                    ? (int) $validated['horas_practicas_primero']
                    : null);
                $alumnoData['certificado_practicas_primero_url'] = $certificadoUrl;
            } elseif ($certificadoUrl !== $alumno->certificado_practicas_primero_url) {
                $alumnoData['certificado_practicas_primero_url'] = $certificadoUrl;
            }

            // Actualizar alumno
            $alumno->update($alumnoData);

            $pivotData = [];
            if (!empty($gruposIds)) {
                $pivotData = Grupo::whereIn('id', $gruposIds)
                    ->pluck('curso_academico_id', 'id')
                    ->map(fn($cursoId) => ['curso_academico_id' => $cursoId])
                    ->toArray();
            }
            $alumno->grupos()->sync($pivotData);

            return redirect()->route('alumnos.show', $alumno)
                ->with('success', 'Alumno actualizado correctamente.');
        });
    }

    /**
     * Desactivar alumno (soft).
     */
    public function deactivate(Alumno $alumno): RedirectResponse
    {
        $alumno->user->update(['is_active' => false]);
        return back()->with('success', 'Alumno desactivado.');
    }

    /**
     * Eliminar alumno (hard delete - solo admin).
     * RGPD: Art. 17 - Supresión definitiva.
     */
    public function destroy(Alumno $alumno): RedirectResponse
    {
        abort_unless(auth()->user()->hasRole(User::ROLE_ADMIN), 403);

        $email = $alumno->user->email;

        // Log de eliminación
        \Illuminate\Support\Facades\Log::info('Alumno eliminado', [
            'admin_id' => auth()->id(),
            'alumno_id' => $alumno->id,
            'email' => $email,
        ]);

        if ($alumno->certificado_practicas_primero_url) {
            Storage::disk('public')->delete($alumno->certificado_practicas_primero_url);
        }

        $alumno->user->forceDelete();
        $alumno->forceDelete();

        return back()->with('success', 'Alumno eliminado definitivamente.');
    }

    /**
     * Eliminar una matrícula individual.
     */
    public function destroyMatricula(Request $request, Alumno $alumno): RedirectResponse
    {
        abort_unless(auth()->user()->hasRole(User::ROLE_ADMIN) || auth()->user()->hasRole(User::ROLE_COORDINADOR_DUAL), 403);

        $request->validate([
            'matricula_id' => ['required', 'exists:alumno_ciclo_matricula,id'],
        ]);

        $alumno->ciclosMatriculados()->detach($request->matricula_id);

        return back()->with('success', 'Matrícula eliminada.');
    }

    /**
     * Descargar el CV del alumno con el nombre de archivo normalizado.
     */
    public function descargarCv(Alumno $alumno)
    {
        $user = $alumno->user;
        if (! $user || ! $user->cv_url || ! Storage::disk('public')->exists($user->cv_url)) {
            return back()->with('warning', 'El alumno no tiene ningún Currículum Vitae subido.');
        }

        $fileName = $alumno->cv_download_filename;

        return Storage::disk('public')->download($user->cv_url, $fileName);
    }

    /**
     * Descargar el certificado de horas de prácticas en 1º curso del alumno.
     */
    public function descargarCertificadoPrimero(Alumno $alumno)
    {
        if (! $alumno->certificado_practicas_primero_url || ! Storage::disk('public')->exists($alumno->certificado_practicas_primero_url)) {
            return back()->with('warning', 'El alumno no tiene ningún certificado de prácticas de 1º subido.');
        }

        return Storage::disk('public')->download(
            $alumno->certificado_practicas_primero_url,
            $alumno->certificado_primero_download_filename
        );
    }

    /**
     * Actualizar situación de prácticas (profesor, coordinador dual, admin).
     * Permite marcar si este año no hace prácticas (por ejemplo, menor de 16 años o falta de PRL).
     */
    public function updateSituacionPracticas(Request $request, Alumno $alumno): RedirectResponse
    {
        abort_unless(auth()->user()->hasAnyRole([User::ROLE_ADMIN, User::ROLE_COORDINADOR_DUAL, User::ROLE_PROFESOR]), 403);

        $noHacePracticas = $request->boolean('no_hace_practicas_este_ano');
        $alumno->update(['no_hace_practicas_este_ano' => $noHacePracticas]);

        $msg = $noHacePracticas
            ? 'El alumno ha sido marcado como NO elegible para prácticas este año.'
            : 'El alumno ha sido marcado como elegible para prácticas este año.';

        return back()->with('success', $msg);
    }
}