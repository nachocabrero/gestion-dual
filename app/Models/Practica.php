<?php

namespace App\Models;

use App\Traits\RegistrableCambio;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Validator;

class Practica extends Model
{
use RegistrableCambio;
    use HasFactory;

    protected $table = 'practicas';

    protected $fillable = [
        'alumno_id',
        'oferta_id',
        'empresa_id',
        'curso_academico_id',
        'tutor_laboral_id',
        'tutor_docente_id',
        'fecha_inicio',
        'fecha_fin',
        'horas_acumuladas',
        'convenio_firmado',
        'codigo_convenio',
    ];

    protected $casts = [
        'fecha_inicio' => 'date',
        'fecha_fin' => 'date',
        'horas_acumuladas' => 'integer',
        'convenio_firmado' => 'boolean',
    ];

    /**
     * Boot model events.
     */
    protected static function booted(): void
    {
        static::creating(function (Practica $practica) {
            if (empty($practica->codigo_convenio)) {
                $practica->codigo_convenio = static::generarCodigoConvenioParaPractica($practica);
            }
        });

        static::created(function (Practica $practica) {
            if ($practica->alumno_id && !$practica->alumnos()->where('alumnos.id', $practica->alumno_id)->exists()) {
                $practica->alumnos()->attach($practica->alumno_id);
            }
        });
    }

    /**
     * Generar código identificativo del grupo (ej. '2DAW M', '2DAW T', '1DAM M').
     */
    public static function generarCodigoGrupo(?Grupo $grupo): string
    {
        if (!$grupo) {
            return 'PRACT';
        }

        $curso = $grupo->numero;
        $codigoCiclo = $grupo->linea?->ciclo?->codigo;
        $turno = $grupo->linea?->turno;

        if ($curso && $codigoCiclo && $turno) {
            $turnoLetra = strtoupper(substr($turno, 0, 1));
            return "{$curso}{$codigoCiclo} {$turnoLetra}";
        }

        $nombre = $grupo->nombre ?? '';
        if (preg_match('/(\d+)\s*º?\s*([A-Za-z0-9]+)\s*[-–]?\s*([A-Za-zÁÉÍÓÚáéíóúñÑ]+)/u', $nombre, $m)) {
            $turnoLetra = strtoupper(substr(trim($m[3]), 0, 1));
            return strtoupper($m[1] . $m[2]) . ' ' . $turnoLetra;
        }

        return strtoupper(str_replace(' ', '', $nombre ?: 'GRUPO'));
    }

    /**
     * Generar código identificativo de la empresa (primeras 9 letras).
     */
    public static function generarCodigoEmpresa(?Empresa $empresa): string
    {
        if (!$empresa || empty($empresa->nombre)) {
            return 'EMPRESA';
        }

        return rtrim(mb_substr(trim($empresa->nombre), 0, 9));
    }

    /**
     * Generar código identificativo del alumno: inicial del nombre + primer apellido (ej. 'A. Megías').
     */
    public static function generarCodigoAlumno(?string $nombreCompleto): string
    {
        if (empty($nombreCompleto)) {
            return 'A. Alumno';
        }

        $parts = preg_split('/\s+/u', trim($nombreCompleto));
        if (empty($parts) || empty($parts[0])) {
            return 'A. Alumno';
        }

        $initial = mb_strtoupper(mb_substr($parts[0], 0, 1)) . '.';

        if (count($parts) === 1) {
            return $initial . ' ' . $parts[0];
        }

        $surnameParts = [];
        $i = 1;
        while ($i < count($parts) && in_array(mb_strtolower($parts[$i]), ['de', 'del', 'la', 'las', 'los'])) {
            $surnameParts[] = $parts[$i];
            $i++;
        }
        if ($i < count($parts)) {
            $surnameParts[] = $parts[$i];
        } elseif (!empty($surnameParts)) {
            $surnameParts[] = $parts[1];
        } else {
            $surnameParts[] = $parts[1];
        }

        $surname = implode(' ', $surnameParts);
        return "{$initial} {$surname}";
    }

    /**
     * Generar código de convenio con formato: {GRUPO}_{EMPRESA}_{ALUMNO}
     * Si la práctica cuenta con más de un alumno asociado, la parte del alumno se sustituye por 'Varios': {GRUPO}_{EMPRESA}_Varios
     */
    public static function generarCodigoConvenio(?Grupo $grupo, ?Empresa $empresa, $alumnoOrAlumnos): string
    {
        $codigoGrupo = static::generarCodigoGrupo($grupo);
        $codigoEmpresa = static::generarCodigoEmpresa($empresa);

        if (is_array($alumnoOrAlumnos) || $alumnoOrAlumnos instanceof \Illuminate\Support\Collection) {
            $count = count($alumnoOrAlumnos);
            if ($count > 1) {
                $codigoAlumno = 'Varios';
            } elseif ($count === 1) {
                $first = is_array($alumnoOrAlumnos) ? reset($alumnoOrAlumnos) : $alumnoOrAlumnos->first();
                if ($first instanceof Alumno) {
                    $codigoAlumno = static::generarCodigoAlumno($first->user?->name);
                } elseif (is_string($first)) {
                    $codigoAlumno = static::generarCodigoAlumno($first);
                } else {
                    $codigoAlumno = 'Varios';
                }
            } else {
                $codigoAlumno = 'Varios';
            }
        } elseif ($alumnoOrAlumnos instanceof Alumno) {
            $nombreAlumno = $alumnoOrAlumnos->user?->name ?? '';
            $codigoAlumno = static::generarCodigoAlumno($nombreAlumno);
        } elseif (is_string($alumnoOrAlumnos) && !empty($alumnoOrAlumnos)) {
            $codigoAlumno = static::generarCodigoAlumno($alumnoOrAlumnos);
        } else {
            $codigoAlumno = 'Varios';
        }

        return "{$codigoGrupo}_{$codigoEmpresa}_{$codigoAlumno}";
    }

    /**
     * Generar código de convenio a partir de los datos y relaciones de una práctica.
     */
    public static function generarCodigoConvenioParaPractica(Practica $practica): string
    {
        $alumnos = null;
        if ($practica->relationLoaded('alumnos') && $practica->alumnos->isNotEmpty()) {
            $alumnos = $practica->alumnos;
        } elseif ($practica->exists) {
            $alumnos = $practica->alumnos()->with(['user', 'grupos.linea.ciclo'])->get();
        }

        $empresa = $practica->empresa ?: Empresa::find($practica->empresa_id);

        $oferta = null;
        if (!empty($practica->oferta_id)) {
            $oferta = $practica->oferta ?: OfertaPractica::with('grupos.linea.ciclo')->find($practica->oferta_id);
        }

        $primerAlumno = null;
        if ($alumnos && $alumnos->isNotEmpty()) {
            $primerAlumno = $alumnos->first();
        } elseif ($practica->alumno_id) {
            $primerAlumno = $practica->alumno ?: Alumno::with(['user', 'grupos.linea.ciclo'])->find($practica->alumno_id);
        }

        $grupo = null;
        if ($primerAlumno) {
            if ($oferta && $oferta->grupos && $oferta->grupos->isNotEmpty()) {
                $grupo = $primerAlumno->grupos->whereIn('id', $oferta->grupos->pluck('id'))->first();
            }
            if (!$grupo) {
                $grupo = $primerAlumno->gruposActuales()?->first() ?? $primerAlumno->grupos?->first();
            }
        }
        if (!$grupo && $oferta && $oferta->grupos) {
            $grupo = $oferta->grupos->first();
        }

        if ($alumnos && $alumnos->count() > 1) {
            return static::generarCodigoConvenio($grupo, $empresa, $alumnos);
        }

        return static::generarCodigoConvenio($grupo, $empresa, $primerAlumno);
    }

    /**
     * Alumnos asociados a la práctica (relación muchos a muchos).
     */
    public function alumnos(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(Alumno::class, 'alumno_practica')->withTimestamps();
    }

    /**
     * Alumno principal o directo (retrocompatibilidad).
     */
    public function alumno(): BelongsTo
    {
        return $this->belongsTo(Alumno::class, 'alumno_id');
    }

    /**
     * Nombre descriptivo de los alumnos asignados.
     */
    public function getNombreAlumnosAttribute(): string
    {
        if ($this->relationLoaded('alumnos') && $this->alumnos->count() > 1) {
            return 'Varios alumnos (' . $this->alumnos->count() . ')';
        }
        if ($this->relationLoaded('alumnos') && $this->alumnos->count() === 1) {
            return $this->alumnos->first()->user?->name ?? ('Alumno #' . $this->alumnos->first()->id);
        }
        return $this->alumno?->user?->name ?? 'Alumno eliminado';
    }

    /**
     * Divide el listado de alumnos participantes en líneas que no superen $maxLongitud caracteres.
     *
     * @return array<int, string>
     */
    public function lineasAlumnosParticipantes(int $maxLongitud = 50): array
    {
        $maxLongitud = max(1, $maxLongitud);

        $alumnos = $this->relationLoaded('alumnos')
            ? $this->alumnos
            : $this->alumnos()->with('user')->get();

        $nombres = $alumnos
            ->map(fn($a) => preg_replace('/\s+/u', ' ', trim((string) ($a->user?->name ?? ''))))
            ->filter(fn($n) => $n !== '')
            ->values()
            ->all();

        if (empty($nombres) && $this->alumno?->user?->name) {
            $nombreDirecto = preg_replace('/\s+/u', ' ', trim((string) $this->alumno->user->name));
            if ($nombreDirecto !== '') {
                $nombres = [$nombreDirecto];
            }
        }

        if (empty($nombres)) {
            return [];
        }

        $total = count($nombres);
        $tokens = [];
        foreach ($nombres as $idx => $nombre) {
            $tokens[] = ($idx < $total - 1) ? ($nombre . ',') : $nombre;
        }

        $lineas = [];
        $lineaActual = '';

        foreach ($tokens as $token) {
            if ($lineaActual !== '' && mb_strlen($lineaActual . ' ' . $token) <= $maxLongitud) {
                $lineaActual .= ' ' . $token;
                continue;
            }

            if ($lineaActual !== '') {
                $lineas[] = $lineaActual;
                $lineaActual = '';
            }

            if (mb_strlen($token) <= $maxLongitud) {
                $lineaActual = $token;
                continue;
            }

            // Si un nombre individual supera el límite, partir por palabras/caracteres sin exceder $maxLongitud
            foreach (explode(' ', $token) as $palabra) {
                if ($lineaActual !== '' && mb_strlen($lineaActual . ' ' . $palabra) <= $maxLongitud) {
                    $lineaActual .= ' ' . $palabra;
                    continue;
                }

                if ($lineaActual !== '') {
                    $lineas[] = $lineaActual;
                    $lineaActual = '';
                }

                while (mb_strlen($palabra) > $maxLongitud) {
                    $lineas[] = mb_substr($palabra, 0, $maxLongitud);
                    $palabra = mb_substr($palabra, $maxLongitud);
                }
                $lineaActual = $palabra;
            }
        }

        if ($lineaActual !== '') {
            $lineas[] = $lineaActual;
        }

        return $lineas;
    }

    /**
     * Oferta asociada.
     */
    public function oferta(): BelongsTo
    {
        return $this->belongsTo(OfertaPractica::class);
    }

    /**
     * Empresa.
     */
    public function empresa(): BelongsTo
    {
        return $this->belongsTo(Empresa::class);
    }

    /**
     * Tutor laboral.
     */
    public function tutorLaboral(): BelongsTo
    {
        return $this->belongsTo(TutorLaboral::class);
    }

    /**
     * Tutor docente (profesor).
     */
    public function tutorDocente(): BelongsTo
    {
        return $this->belongsTo(Profesor::class, 'tutor_docente_id');
    }

    /**
     * Curso académico.
     */
    public function cursoAcademico(): BelongsTo
    {
        return $this->belongsTo(CursoAcademico::class);
    }

    /**
     * ¿Está en curso?
     */
    public function estaEnCurso(): bool
    {
        return now()->between($this->fecha_inicio, $this->fecha_fin ?? now());
    }

    /**
     * Horas acumuladas del alumno en el mismo curso académico.
     */
    public function horasEnCurso(): int
    {
        return static::where('alumno_id', $this->alumno_id)
            ->where('curso_academico_id', $this->curso_academico_id)
            ->sum('horas_acumuladas');
    }

    /**
     * Total de horas acumuladas del alumno entre 1º y 2º de prácticas
     * (suma de todas sus prácticas, independientemente del curso académico).
     */
    public function totalHorasAlumno(): int
    {
        $horasPracticas = (int) static::where('alumno_id', $this->alumno_id)
            ->sum('horas_acumuladas');

        $horasPrimero = (int) ($this->alumno?->horas_practicas_primero ?? 0);

        return $horasPracticas + $horasPrimero;
    }

    /**
     * Indica si la práctica puede editarse (bloqueada una vez firmado el convenio).
     */
    public function puedeEditarse(): bool
    {
        return ! $this->convenio_firmado;
    }

    /**
     * Indica si la práctica tiene 0 o ninguna hora asignada y requiere corrección urgente.
     */
    public function faltanHoras(): bool
    {
        return (int) $this->horas_acumuladas <= 0;
    }

    /**
     * Validar los datos de una práctica.
     * Admite alumno_ids (array con 1 o más alumnos) o alumno_id individual.
     */
    public static function validarDatos(array $data): array
    {
        $rules = [
            'empresa_id' => 'required|exists:empresas,id',
            'oferta_id' => 'nullable|exists:ofertas_practicas,id',
            'tutor_laboral_id' => 'nullable|exists:tutores_laborales,id',
            'tutor_docente_id' => 'required|exists:profesores,id',
            'curso_academico_id' => 'required|exists:cursos_academicos,id',
            'fecha_inicio' => 'required|date',
            'fecha_fin' => 'required|date|after_or_equal:fecha_inicio',
            'horas_acumuladas' => 'required|integer|min:1',
            'convenio_firmado' => 'boolean',
        ];

        if (!empty($data['alumno_ids']) && is_array($data['alumno_ids'])) {
            $rules['alumno_ids'] = 'required|array|min:1';
            $rules['alumno_ids.*'] = 'required|exists:alumnos,id';
        } else {
            $rules['alumno_id'] = 'required|exists:alumnos,id';
        }

        $validator = Validator::make($data, $rules, [
            'alumno_id.required' => 'Debes seleccionar al menos un alumno para las prácticas.',
            'alumno_ids.required' => 'Debes seleccionar al menos un alumno para las prácticas.',
            'alumno_ids.min' => 'Debes seleccionar al menos un alumno para las prácticas.',
            'tutor_docente_id.required' => 'Debes asignar un tutor docente a las prácticas.',
            'tutor_docente_id.exists' => 'El tutor docente seleccionado no es válido.',
            'horas_acumuladas.min' => 'No se permite que una práctica tenga 0h; indica al menos 1 hora.',
        ]);

        return $validator->errors()->toArray();
    }

    /**
     * Scope: prácticas en curso.
     */
    public function scopeEnCurso($query)
    {
        return $query->where('fecha_fin', '>=', now())
            ->where('fecha_inicio', '<=', now());
    }

    /**
     * Scope: prácticas finalizadas.
     */
    public function scopeFinalizadas($query)
    {
        return $query->where('fecha_fin', '<', now());
    }

    /**
     * Scope: prácticas pendientes.
     */
    public function scopePendientes($query)
    {
        return $query->where('fecha_inicio', '>', now());
    }

    /**
     * Obtiene los IDs de alumnos que ya tienen al menos una práctica formalizada en el curso académico indicado,
     * contemplando tanto el campo directo `practicas.alumno_id` como la relación pivote `alumno_practica`.
     *
     * @param  int|array<int>|null  $cursoAcademicoIds
     * @param  iterable<int>  $alumnoIdsFiltrar
     * @return array<int>
     */
    public static function alumnoIdsConPracticaEnCurso(int|array|null $cursoAcademicoIds, iterable $alumnoIdsFiltrar = []): array
    {
        $idsFiltrar = collect($alumnoIdsFiltrar)
            ->map(fn($id) => (int) $id)
            ->filter()
            ->unique()
            ->values();

        if ($alumnoIdsFiltrar !== [] && $idsFiltrar->isEmpty()) {
            return [];
        }

        $cursoIds = is_array($cursoAcademicoIds)
            ? array_values(array_unique(array_filter(array_map('intval', $cursoAcademicoIds))))
            : ($cursoAcademicoIds !== null ? [(int) $cursoAcademicoIds] : []);

        if (empty($cursoIds)) {
            return [];
        }

        $query = static::query()->whereIn('curso_academico_id', $cursoIds);

        if ($idsFiltrar->isNotEmpty()) {
            $idsArray = $idsFiltrar->all();
            $query->where(function ($q) use ($idsArray) {
                $q->whereIn('alumno_id', $idsArray)
                  ->orWhereHas('alumnos', fn($qa) => $qa->whereIn('alumnos.id', $idsArray));
            });
        }

        $encontrados = $query->with('alumnos:id')
            ->get()
            ->flatMap(fn($p) => $p->alumnos->pluck('id')->push($p->alumno_id))
            ->filter()
            ->map(fn($id) => (int) $id)
            ->unique();

        if ($idsFiltrar->isNotEmpty()) {
            $encontrados = $encontrados->intersect($idsFiltrar);
        }

        return $encontrados->values()->all();
    }
}