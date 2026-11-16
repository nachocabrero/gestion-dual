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
     */
    public static function generarCodigoConvenio(?Grupo $grupo, ?Empresa $empresa, ?Alumno $alumno): string
    {
        $codigoGrupo = static::generarCodigoGrupo($grupo);
        $codigoEmpresa = static::generarCodigoEmpresa($empresa);
        $nombreAlumno = $alumno?->user?->name ?? '';
        $codigoAlumno = static::generarCodigoAlumno($nombreAlumno);

        return "{$codigoGrupo}_{$codigoEmpresa}_{$codigoAlumno}";
    }

    /**
     * Generar código de convenio a partir de los datos y relaciones de una práctica.
     */
    public static function generarCodigoConvenioParaPractica(Practica $practica): string
    {
        $alumno = $practica->alumno ?: Alumno::with(['user', 'grupos.linea.ciclo'])->find($practica->alumno_id);
        $empresa = $practica->empresa ?: Empresa::find($practica->empresa_id);

        $oferta = null;
        if (!empty($practica->oferta_id)) {
            $oferta = $practica->oferta ?: OfertaPractica::with('grupos.linea.ciclo')->find($practica->oferta_id);
        }

        $grupo = null;
        if ($alumno) {
            if ($oferta && $oferta->grupos && $oferta->grupos->isNotEmpty()) {
                $grupo = $alumno->grupos->whereIn('id', $oferta->grupos->pluck('id'))->first();
            }
            if (!$grupo) {
                $grupo = $alumno->gruposActuales()?->first() ?? $alumno->grupos?->first();
            }
        }
        if (!$grupo && $oferta && $oferta->grupos) {
            $grupo = $oferta->grupos->first();
        }

        return static::generarCodigoConvenio($grupo, $empresa, $alumno);
    }

    /**
     * Alumno.
     */
    public function alumno(): BelongsTo
    {
        return $this->belongsTo(Alumno::class);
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
     * Validar los datos de una práctica.
     * No se exige un mínimo por práctica: el mínimo de 500h se valida
     * sobre la suma total acumulada entre 1º y 2º.
     */
    public static function validarDatos(array $data): array
    {
        $validator = Validator::make($data, [
            'alumno_id' => 'required|exists:alumnos,id',
            'empresa_id' => 'required|exists:empresas,id',
            'oferta_id' => 'nullable|exists:ofertas_practicas,id',
            'tutor_laboral_id' => 'nullable|exists:tutores_laborales,id',
            'tutor_docente_id' => 'required|exists:profesores,id',
            'curso_academico_id' => 'required|exists:cursos_academicos,id',
            'fecha_inicio' => 'required|date',
            'fecha_fin' => 'required|date|after_or_equal:fecha_inicio',
            'horas_acumuladas' => 'required|integer|min:0',
            'convenio_firmado' => 'boolean',
        ], [
            'tutor_docente_id.required' => 'Debes asignar un tutor docente a las prácticas.',
            'tutor_docente_id.exists' => 'El tutor docente seleccionado no es válido.',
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
}