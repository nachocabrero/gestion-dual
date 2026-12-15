<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Alumno;
use App\Models\CursoAcademico;
use App\Models\Grupo;
use App\Models\User;
use App\Services\DocumentUploadService;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    /**
     * Mostrar el formulario de registro con la lista de grupos activos.
     */
    public function create(): View
    {
        $cursoActivo = CursoAcademico::active()->orderBy('fecha_inicio', 'desc')->first();

        $grupos = Grupo::where('is_active', true)
            ->when($cursoActivo, fn($q) => $q->where(fn($sub) => $sub->where('curso_academico_id', $cursoActivo->id)->orWhereNull('curso_academico_id')))
            ->with(['linea.ciclo.familia', 'cursoAcademico'])
            ->get()
            ->sortBy(fn($g) => \App\Support\StrSort::normalize($g->nombre))
            ->values();

        return view('auth.register', compact('grupos'));
    }

    /**
     * Manejar un registro entrante.
     * RGPD: Consentimiento explícito obligatorio (Art. 6.1.a)
     * Alumnos: Quedan en estado de espera (is_active=false, registration_status=pending)
     * hasta aprobación por parte del administrador.
     */
    public function store(Request $request): RedirectResponse
    {
        $cursoActivo = CursoAcademico::active()->orderBy('fecha_inicio', 'desc')->first();

        $request->merge([
            'dni' => Alumno::normalizarDni($request->input('dni')),
            'numero_seguridad_social' => Alumno::normalizarNumeroSeguridadSocial($request->input('numero_seguridad_social')),
        ]);

        $requiereCertificadoPrimero = ! $request->boolean('sin_practicas_primero')
            && Alumno::declaraPracticasPrimero(
                $request->input('empresa_practicas_primero'),
                $request->input('horas_practicas_primero')
            );

        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:' . User::class],
            'dni' => Alumno::dniValidationRules(),
            'numero_seguridad_social' => Alumno::numeroSeguridadSocialValidationRules(false),
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
            'role' => ['required', 'in:alumno'],
            'grupos' => ['required', 'array', 'min:1'],
            'grupos.*' => [
                'required',
                'integer',
                Rule::exists('grupos', 'id')->where(function ($query) use ($cursoActivo) {
                    $query->where('is_active', true);
                    if ($cursoActivo) {
                        $query->where(fn($sub) => $sub->where('curso_academico_id', $cursoActivo->id)->orWhereNull('curso_academico_id'));
                    }
                }),
            ],
            'empresa_practicas_primero' => ['nullable', 'string', 'max:255'],
            'horas_practicas_primero' => ['nullable', 'integer', 'min:0', 'max:2000'],
            'certificado_practicas_primero' => Alumno::certificadoPracticasPrimeroValidationRules($requiereCertificadoPrimero),
            'sin_practicas_primero' => ['nullable', 'boolean'],
            'repitiendo_modulos_primero' => ['nullable', 'boolean'],
            'consent_rgpd' => ['required', 'accepted'],
            'privacy_policy' => ['required', 'accepted'],
        ];

        $messages = [
            'grupos.required' => 'Debes seleccionar al menos un grupo en el que estés matriculado.',
            'grupos.array' => 'El formato de grupos seleccionados no es válido.',
            'grupos.min' => 'Debes seleccionar al menos un grupo en el que estés matriculado.',
            'grupos.*.exists' => 'Uno de los grupos seleccionados no es válido para el curso académico actual.',
            'certificado_practicas_primero.required' => 'Si realizaste prácticas en 1º curso, debes subir el certificado de horas realizadas (1 archivo, máx. 2 MB).',
            'certificado_practicas_primero.file' => 'Solo puedes subir 1 archivo para el certificado de horas de 1º.',
            'certificado_practicas_primero.mimes' => 'El certificado de horas de 1º debe ser PDF, JPG, PNG o WebP.',
            'certificado_practicas_primero.max' => 'El certificado de horas de 1º no puede superar los 2 MB (2048 KB).',
        ];

        $request->validate($rules, $messages);

        $certificadoUrl = null;
        if (! $request->boolean('sin_practicas_primero') && $request->hasFile('certificado_practicas_primero')) {
            $certificadoUrl = app(DocumentUploadService::class)->storeSingleDocument(
                $request->file('certificado_practicas_primero'),
                'certificados_primero',
                'cert_'
            );
        }

        return DB::transaction(function () use ($request, $certificadoUrl) {
            $user = User::create([
                'name' => $request->name,
                'email' => $request->email,
                'password' => Hash::make($request->password),
                'roles' => [User::ROLE_ALUMNO],
                'is_active' => false, // Alumnos nacen inactivos/en espera
                'registration_status' => User::STATUS_PENDING,
                'registration_approved_at' => null,
                'consent_rgpd' => true,
                'consent_rgpd_at' => now(),
            ]);

            $sinPracticas = $request->boolean('sin_practicas_primero');

            $alumno = Alumno::create([
                'user_id' => $user->id,
                'dni' => $request->dni,
                'numero_seguridad_social' => $request->numero_seguridad_social,
                'sin_practicas_primero' => $sinPracticas,
                'repitiendo_modulos_primero' => $request->boolean('repitiendo_modulos_primero'),
                'tiene_vehiculo_propio' => $request->boolean('tiene_vehiculo_propio'),
                'tiene_numero_seguridad_social' => ! empty($request->numero_seguridad_social),
                'empresa_practicas_primero' => $sinPracticas ? null : ($request->empresa_practicas_primero ?: null),
                'horas_practicas_primero' => $sinPracticas ? 0 : ($request->filled('horas_practicas_primero') ? (int) $request->horas_practicas_primero : null),
                'certificado_practicas_primero_url' => $certificadoUrl,
            ]);

            // Asignar los grupos seleccionados
            if ($request->filled('grupos') && is_array($request->grupos)) {
                $cursoActivo = CursoAcademico::active()->orderBy('fecha_inicio', 'desc')->first();

                foreach ($request->grupos as $grupoId) {
                    $grupo = Grupo::find($grupoId);
                    $cursoId = $grupo?->curso_academico_id ?? $cursoActivo?->id;

                    $alumno->grupos()->attach($grupoId, [
                        'curso_academico_id' => $cursoId,
                    ]);
                }
            }

            event(new Registered($user));

            // No iniciar sesión automáticamente. Redirigir a login con aviso de espera
            return redirect()->route('login')->with(
                'status',
                'Tu registro como alumno se ha completado correctamente. Tu cuenta está en estado de espera hasta que un administrador la revise y apruebe.'
            );
        });
    }
}