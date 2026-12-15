<?php

namespace App\Models;

use App\Traits\RegistrableCambio;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Alumno extends Model
{
use RegistrableCambio;
    use HasFactory;

    protected $fillable = [
        'user_id',
        'dni',
        'grupo_id',
        'linkedin_url',
        'portfolio_url',
        'telefono',
        'domicilio',
        'fecha_nacimiento',
        'tutor_practicas_id',
        'empresa_practicas_primero',
        'horas_practicas_primero',
        'certificado_practicas_primero_url',
        'sin_practicas_primero',
        'repitiendo_modulos_primero',
        'no_hace_practicas_este_ano',
        'tiene_vehiculo_propio',
        'tiene_numero_seguridad_social',
        'numero_seguridad_social',
    ];

    /**
     * Atributos sensibles ocultos por defecto en serializaciones JSON/array (RGPD).
     */
    protected $hidden = [
        'dni',
        'numero_seguridad_social',
        'certificado_practicas_primero_url',
    ];

    protected static function booted(): void
    {
        static::saving(function (Alumno $alumno) {
            if ($alumno->isDirty('numero_seguridad_social')) {
                $alumno->numero_seguridad_social = self::normalizarNumeroSeguridadSocial($alumno->numero_seguridad_social);
                $alumno->tiene_numero_seguridad_social = ! empty($alumno->numero_seguridad_social);
            }
        });
    }

    protected $casts = [
        'fecha_nacimiento' => 'date',
        'horas_practicas_primero' => 'integer',
        'sin_practicas_primero' => 'boolean',
        'repitiendo_modulos_primero' => 'boolean',
        'no_hace_practicas_este_ano' => 'boolean',
        'tiene_vehiculo_propio' => 'boolean',
        'tiene_numero_seguridad_social' => 'boolean',
    ];

    /**
     * Normaliza un DNI/NIE eliminando espacios y pasando a mayúsculas.
     */
    public static function normalizarDni(?string $dni): ?string
    {
        if ($dni === null) {
            return null;
        }

        $limpio = strtoupper((string) preg_replace('/\s+/', '', trim($dni)));

        return $limpio === '' ? null : $limpio;
    }

    /**
     * Reglas de validación compartidas para el campo DNI/NIE de un alumno.
     */
    public static function dniValidationRules(?int $ignoreAlumnoId = null): array
    {
        return [
            'required',
            'string',
            'min:5',
            'max:20',
            'regex:/^[A-Za-z0-9\-]+$/',
            \Illuminate\Validation\Rule::unique('alumnos', 'dni')->ignore($ignoreAlumnoId),
        ];
    }

    /**
     * Normaliza un Número de la Seguridad Social eliminando espacios y pasando a mayúsculas.
     */
    public static function normalizarNumeroSeguridadSocial(?string $numero): ?string
    {
        return self::normalizarDni($numero);
    }

    /**
     * Reglas de validación compartidas para el Número de la Seguridad Social de un alumno.
     */
    public static function numeroSeguridadSocialValidationRules(bool $required = false): array
    {
        return [
            $required ? 'required' : 'nullable',
            'string',
            'min:5',
            'max:30',
            'regex:/^[A-Za-z0-9\-\/]+$/',
        ];
    }

    /**
     * Reglas de validación compartidas para el certificado de horas de prácticas en 1º (1 único archivo, máx. 2 MB).
     */
    public static function certificadoPracticasPrimeroValidationRules(bool $required = false): array
    {
        return [
            $required ? 'required' : 'nullable',
            'file',
            'mimes:pdf,jpg,jpeg,png,webp',
            'max:2048',
        ];
    }

    /**
     * Determina si los valores enviados declaran haber realizado prácticas en 1º curso.
     */
    public static function declaraPracticasPrimero(?string $empresa, mixed $horas): bool
    {
        return trim((string) $empresa) !== '' || (is_numeric($horas) && (int) $horas > 0);
    }

    /**
     * Indica si el alumno aún no ha rellenado su Número de la Seguridad Social.
     */
    public function faltaNumeroSeguridadSocial(): bool
    {
        return empty(trim((string) $this->numero_seguridad_social));
    }

    /**
     * Determina si un usuario tiene permiso para ver datos identificativos sensibles del alumno.
     * Solo puede verlos el propio alumno y el profesorado (Profesor, Coordinador Dual y Admin).
     */
    private function esPropioOProfesorado(?User $viewer = null): bool
    {
        $viewer = $viewer ?? auth()->user();
        if (! $viewer) {
            return false;
        }

        if ((int) $this->user_id === (int) $viewer->id) {
            return true;
        }

        return $viewer->hasAnyRole([
            User::ROLE_PROFESOR,
            User::ROLE_COORDINADOR_DUAL,
            User::ROLE_ADMIN,
        ]);
    }

    /**
     * Determina si un usuario tiene permiso para visualizar el DNI de este alumno.
     * Solo puede verlo el propio alumno y el profesorado (Profesor, Coordinador Dual y Admin).
     */
    public function puedeVerDni(?User $viewer = null): bool
    {
        return $this->esPropioOProfesorado($viewer);
    }

    /**
     * Determina si un usuario tiene permiso para visualizar el Número de la Seguridad Social de este alumno.
     */
    public function puedeVerNumeroSeguridadSocial(?User $viewer = null): bool
    {
        return $this->esPropioOProfesorado($viewer);
    }

    /**
     * Determina si el alumno puede realizar prácticas en el curso actual.
     * Si está repitiendo con módulos pendientes de 1º o tiene marcado que no hace prácticas
     * (menor de 16 años, no superó PRL...), la normativa no permite prácticas.
     */
    public function puedeHacerPracticas(): bool
    {
        return !$this->repitiendo_modulos_primero && !$this->no_hace_practicas_este_ano;
    }

    /**
     * Scope para filtrar alumnos que pueden hacer prácticas (no están repitiendo 1º y no tienen marcado que no hacen prácticas).
     */
    public function scopePuedenHacerPracticas($query)
    {
        return $query->where(function ($q) {
            $q->where('repitiendo_modulos_primero', false)
              ->orWhereNull('repitiendo_modulos_primero');
        })->where(function ($q) {
            $q->where('no_hace_practicas_este_ano', false)
              ->orWhereNull('no_hace_practicas_este_ano');
        });
    }

    /**
     * Determina si el alumno ha realizado prácticas en 1º curso o tiene convalidación / 0 horas.
     */
    public function haRealizadoPracticasPrimero(): bool
    {
        return !$this->sin_practicas_primero && (!empty($this->empresa_practicas_primero) || ($this->horas_practicas_primero && $this->horas_practicas_primero > 0) || !empty($this->certificado_practicas_primero_url));
    }

    /**
     * Determina si el alumno está matriculado en algún grupo de 2º curso.
     */
    public function esSegundoCurso(): bool
    {
        if ($this->relationLoaded('grupos')) {
            $grupos = $this->grupos;
        } else {
            $grupos = $this->gruposActuales()->get();
            if ($grupos->isEmpty()) {
                $grupos = $this->grupos()->get();
            }
        }

        return $grupos->contains(function ($grupo) {
            if ((int) $grupo->numero === 2) {
                return true;
            }
            if ((int) $grupo->numero === 1) {
                return false;
            }

            $nombre = $grupo->nombre ?? '';
            if (str_contains($nombre, '1º') || str_contains($nombre, '1.º')) {
                return false;
            }

            return str_contains($nombre, '2º') || str_contains($nombre, '2.º');
        });
    }

    /**
     * Determina si el alumno está matriculado exclusivamente en grupos de 1º curso
     * (es decir, tiene al menos un grupo asignado y ninguno de ellos es de 2º curso).
     */
    public function soloEnGruposPrimero(): bool
    {
        if ($this->relationLoaded('grupos')) {
            $grupos = $this->grupos;
        } else {
            $grupos = $this->gruposActuales()->get();
            if ($grupos->isEmpty()) {
                $grupos = $this->grupos()->get();
            }
        }

        if ($grupos->isEmpty()) {
            return false;
        }

        // Si pertenece a algún grupo de 2º, no está solo en primero
        if ($this->esSegundoCurso()) {
            return false;
        }

        // Verificar que todos los grupos en los que está son de 1º
        return $grupos->every(function ($grupo) {
            if ((int) $grupo->numero === 1) {
                return true;
            }
            if ((int) $grupo->numero === 2) {
                return false;
            }

            $nombre = $grupo->nombre ?? '';
            if (str_contains($nombre, '2º') || str_contains($nombre, '2.º')) {
                return false;
            }

            return str_contains($nombre, '1º') || str_contains($nombre, '1.º');
        });
    }

    /**
     * Determina si el alumno está matriculado simultáneamente en 1º y en 2º curso de un ciclo formativo.
     * Si se pasa $cicloId, lo comprueba específicamente para ese ciclo.
     * Si no se pasa $cicloId, devuelve true si está en 1º y 2º de algún ciclo.
     */
    public function estaEnPrimeroYSegundoDeCiclo(?int $cicloId = null): bool
    {
        $grupos = $this->relationLoaded('grupos')
            ? $this->grupos
            : $this->gruposActuales()->with('linea')->get();

        if ($grupos->isEmpty()) {
            $grupos = $this->grupos()->with('linea')->get();
        }

        if ($cicloId !== null) {
            $gruposCiclo = $grupos->filter(fn($g) => (int) ($g->linea?->ciclo_id ?? 0) === (int) $cicloId);
            $tiene1 = $gruposCiclo->contains(fn($g) => $g->esPrimero());
            $tiene2 = $gruposCiclo->contains(fn($g) => $g->esSegundo());
            return $tiene1 && $tiene2;
        }

        $porCiclo = $grupos->groupBy(fn($g) => (int) ($g->linea?->ciclo_id ?? 0));
        foreach ($porCiclo as $cId => $gruposCiclo) {
            if (!$cId) {
                continue;
            }
            $tiene1 = $gruposCiclo->contains(fn($g) => $g->esPrimero());
            $tiene2 = $gruposCiclo->contains(fn($g) => $g->esSegundo());
            if ($tiene1 && $tiene2) {
                return true;
            }
        }

        return false;
    }

    /**
     * Obtiene los grupos en los que el alumno es elegible para realizar prácticas.
     * Si el alumno está en 1º y en 2º de un mismo ciclo, es elegible exclusivamente
     * como si estuviera en 2º, por lo que sus grupos de 1º de ese ciclo quedan excluidos.
     */
    public function gruposElegiblesPracticas()
    {
        $grupos = $this->relationLoaded('grupos')
            ? $this->grupos
            : $this->gruposActuales()->with('linea')->get();

        if ($grupos->isEmpty()) {
            $grupos = $this->grupos()->with('linea')->get();
        }

        return $grupos->filter(function ($g) use ($grupos) {
            $cicloId = $g->linea?->ciclo_id;
            if ($g->esPrimero() && $cicloId) {
                $tiene2EnMismoCiclo = $grupos->contains(function ($otroG) use ($cicloId) {
                    return (int) ($otroG->linea?->ciclo_id ?? 0) === (int) $cicloId && $otroG->esSegundo();
                });
                if ($tiene2EnMismoCiclo) {
                    return false;
                }
            }

            return true;
        })->values();
    }

    /**
     * Determina si el alumno es elegible para prácticas dentro de un grupo específico.
     * Si el grupo es de 1º curso y el alumno está también en 2º de ese ciclo, devuelve false.
     */
    public function esElegibleEnGrupo(Grupo $grupo): bool
    {
        if (!$this->puedeHacerPracticas()) {
            return false;
        }

        $cicloId = $grupo->linea?->ciclo_id;
        if ($grupo->esPrimero() && $cicloId && $this->estaEnPrimeroYSegundoDeCiclo($cicloId)) {
            return false;
        }

        return true;
    }

    /**
     * Determina si el alumno ya cuenta con una práctica formalizada en el curso académico indicado
     * (por asignación directa en `practicas.alumno_id` o en la tabla pivote `alumno_practica`).
     */
    public function tienePracticaEnCurso(?int $cursoAcademicoId = null): bool
    {
        $cursoId = $cursoAcademicoId ?? CursoAcademico::active()->orderBy('fecha_inicio', 'desc')->first()?->id;
        if (!$cursoId) {
            return false;
        }

        return !empty(Practica::alumnoIdsConPracticaEnCurso($cursoId, [$this->id]));
    }

    /**
     * Determina si el alumno es elegible para una oferta de prácticas.
     * Si la oferta va dirigida exclusivamente a alumnado de 1º curso, y el alumno
     * está en 1º y en 2º de ese ciclo, no es elegible para dicha oferta.
     */
    public function esElegibleParaOferta(OfertaPractica $oferta): bool
    {
        if (!$this->puedeHacerPracticas()) {
            return false;
        }

        if ($oferta->esSoloParaPrimero()) {
            $ciclosOferta = $oferta->cicloIds();
            foreach ($ciclosOferta as $cicloId) {
                if ($this->estaEnPrimeroYSegundoDeCiclo($cicloId)) {
                    return false;
                }
            }
        }

        return true;
    }

    /**
     * Usuario asociado (extiende User).
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Portfolio URL con fallback al usuario.
     */
    public function getPortfolioUrlAttribute(?string $value): ?string
    {
        return $value ?: $this->user?->portfolio_url;
    }

    /**
     * Práctica formal confirmada en 2º curso (creada en módulo de prácticas).
     */
    public function getPracticaConfirmadaAttribute(): ?Practica
    {
        $cursoActual = CursoAcademico::active()->orderBy('fecha_inicio', 'desc')->first();

        if ($this->relationLoaded('practicas')) {
            return $this->practicas
                ->filter(fn($p) => $cursoActual ? $p->curso_academico_id === $cursoActual->id : true)
                ->first() ?? $this->practicas->sortByDesc('fecha_inicio')->first();
        }

        return $this->practicas()
            ->when($cursoActual, fn($q) => $q->where('curso_academico_id', $cursoActual->id))
            ->with('empresa')
            ->latest('fecha_inicio')
            ->first() ?? $this->practicas()->with('empresa')->latest('fecha_inicio')->first();
    }

    /**
     * Solicitud o propuesta de prácticas asignada (en oferta pero sin práctica formal creada aún).
     */
    public function getPropuestaPracticaAttribute(): ?SolicitudPractica
    {
        if ($this->relationLoaded('solicitudesPracticas')) {
            return $this->solicitudesPracticas
                ->whereIn('estado', ['aceptado', 'pendiente'])
                ->filter(fn($s) => $s->oferta && $s->oferta->estado !== OfertaPractica::ESTADO_CERRADA)
                ->first();
        }

        return $this->solicitudesPracticas()
            ->whereIn('estado', ['aceptado', 'pendiente'])
            ->whereHas('oferta', fn($q) => $q->where('estado', '!=', OfertaPractica::ESTADO_CERRADA))
            ->with('oferta.empresa')
            ->latest('created_at')
            ->first();
    }

    /**
     * Empresa asignada en 2º curso (práctica registrada o solicitud de oferta aceptada).
     */
    public function getEmpresaSegundoAttribute(): ?string
    {
        $cursoActual = CursoAcademico::active()->orderBy('fecha_inicio', 'desc')->first();

        // 1. Práctica formal registrada (preferencia al curso actual o más reciente)
        if ($this->relationLoaded('practicas')) {
            $practica = $this->practicas
                ->filter(fn($p) => $cursoActual ? $p->curso_academico_id === $cursoActual->id : true)
                ->first() ?? $this->practicas->sortByDesc('fecha_inicio')->first();
            if ($practica && $practica->empresa) {
                return $practica->empresa->nombre;
            }
        } else {
            $practica = $this->practicas()
                ->when($cursoActual, fn($q) => $q->where('curso_academico_id', $cursoActual->id))
                ->with('empresa')
                ->latest('fecha_inicio')
                ->first() ?? $this->practicas()->with('empresa')->latest('fecha_inicio')->first();
            if ($practica && $practica->empresa) {
                return $practica->empresa->nombre;
            }
        }

        // 2. Solicitud de oferta de prácticas aceptada (no cerrada)
        if ($this->relationLoaded('solicitudesPracticas')) {
            $solicitud = $this->solicitudesPracticas
                ->where('estado', 'aceptado')
                ->filter(fn($s) => $s->oferta && $s->oferta->estado !== OfertaPractica::ESTADO_CERRADA)
                ->first();
            if ($solicitud && $solicitud->oferta && $solicitud->oferta->empresa) {
                return $solicitud->oferta->empresa->nombre;
            }
        } else {
            $solicitud = $this->solicitudesPracticas()
                ->where('estado', 'aceptado')
                ->whereHas('oferta', fn($q) => $q->where('estado', '!=', OfertaPractica::ESTADO_CERRADA))
                ->with('oferta.empresa')
                ->latest('created_at')
                ->first();
            if ($solicitud && $solicitud->oferta && $solicitud->oferta->empresa) {
                return $solicitud->oferta->empresa->nombre;
            }
        }

        return null;
    }

    /**
     * Primer grupo del alumno (solo lectura, usar con precaución).
     * Nota: no es una relación Eloquent válida — usar ->grupos->first() en su lugar.
     */
    public function getGrupoAttribute(): ?Grupo
    {
        return $this->grupos()->first();
    }

    /**
     * Todos los grupos a los que pertenece (cualquier curso académico).
     */
    public function grupos()
    {
        return $this->belongsToMany(Grupo::class, 'alumno_grupo')
            ->withPivot('curso_academico_id')
            ->withTimestamps();
    }

    /**
     * Grupos del alumno en un curso concreto (histórico o actual).
     */
    public function gruposEnCurso($cursoId)
    {
        return $this->grupos()
            ->wherePivot('curso_academico_id', $cursoId instanceof CursoAcademico ? $cursoId->getKey() : $cursoId);
    }

    /**
     * Grupos del alumno en el curso académico activo (el curso en marcha).
     */
    public function gruposActuales()
    {
        $activo = CursoAcademico::active()->orderBy('fecha_inicio', 'desc')->first();
        if (!$activo) {
            return $this->grupos();
        }

        return $this->gruposEnCurso($activo->id);
    }

    /**
     * Tutor de prácticas.
     */
    public function tutorPracticas()
    {
        return $this->belongsTo(User::class, 'tutor_practicas_id');
    }

    /**
     * Anotaciones del alumno.
     */
    public function anotaciones(): HasMany
    {
        return $this->hasMany(Anotacion::class);
    }

    /**
     * Solicitudes de prácticas.
     */
    public function solicitudesPracticas(): HasMany
    {
        return $this->hasMany(SolicitudPractica::class, 'alumno_id');
    }

    /**
     * Prácticas realizadas por el alumno.
     */
    public function practicas(): BelongsToMany
    {
        return $this->belongsToMany(Practica::class, 'alumno_practica')->withTimestamps();
    }

    /**
     * Proyectos del alumno.
     */
    public function proyectos(): HasMany
    {
        return $this->hasMany(Proyecto::class);
    }

    /**
     * Convenios del alumno.
     */
    public function convenios(): HasMany
    {
        return $this->hasMany(Convenio::class);
    }

    /**
     * Ciclos en los que está matriculado (puede estar en varios a la vez).
     */
    public function ciclosMatriculados(): BelongsToMany
    {
        return $this->belongsToMany(Ciclo::class, 'alumno_ciclo_matricula')
                    ->using(AlumnoCicloMatricula::class)
                    ->withPivot('curso_academico', 'matriculado_at', 'graduado_at')
                    ->withTimestamps();
    }

    /**
     * Sanitiza el nombre del alumno para usarlo en nombres de archivos descargables.
     */
    private function sanitizarNombreArchivo(?string $path, string $defaultExt = 'pdf'): array
    {
        $user = $this->user;
        $extension = $path ? (strtolower(pathinfo($path, PATHINFO_EXTENSION)) ?: $defaultExt) : $defaultExt;
        $nombre = trim(preg_replace('/\s+/', ' ', str_replace(['/', '\\', '?', '%', '*', ':', '|', '"', '<', '>'], ' ', $user?->name ?: ('alumno_' . $this->id))));

        return [$nombre, $extension];
    }

    /**
     * Obtener el nombre de archivo normalizado para la descarga del CV.
     * Formato: CV IESHLANZ - {nombre del alumno}.pdf
     */
    public function getCvDownloadFilenameAttribute(): string
    {
        [$nombre, $extension] = $this->sanitizarNombreArchivo($this->user?->cv_url);

        return "CV IESHLANZ - {$nombre}.{$extension}";
    }

    /**
     * Obtener el nombre de archivo normalizado para la descarga del certificado de prácticas de 1º.
     */
    public function getCertificadoPrimeroDownloadFilenameAttribute(): string
    {
        [$nombre, $extension] = $this->sanitizarNombreArchivo($this->certificado_practicas_primero_url);

        return "Certificado 1º IESHLANZ - {$nombre}.{$extension}";
    }
}