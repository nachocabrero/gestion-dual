<?php

namespace App\Models;

use App\Traits\RegistrableCambio;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class OfertaPractica extends Model
{
use RegistrableCambio;
    use HasFactory;

    protected $table = 'ofertas_practicas';

    protected $fillable = [
        'empresa_id',
        'curso_academico_id',
        'calendario_practica_id',
        'creador_id',
        'creador_type',
        'especialidad_requerida',
        'num_alumnos',
        'descripcion',
        'estado',
        'token',
    ];

    protected $casts = [
        'num_alumnos' => 'integer',
    ];

    /**
     * Boot: generar creador si no se proporcionó (para tests con create() directo) y asignar token único.
     */
    protected static function booted(): void
    {
        static::creating(function ($oferta) {
            if (empty($oferta->token)) {
                $oferta->token = \Illuminate\Support\Str::random(40);
            }
            if (empty($oferta->creador_id) || empty($oferta->creador_type)) {
                $profesor = User::factory()->create(['roles' => [User::ROLE_PROFESOR]]);
                $oferta->creador_id = $profesor->id;
                $oferta->creador_type = User::class;
            }
            if (empty($oferta->empresa_id)) {
                $oferta->empresa_id = \App\Models\Empresa::factory()->create()->id;
            }
            if (empty($oferta->curso_academico_id)) {
                $curso = CursoAcademico::active()->orderBy('fecha_inicio', 'desc')->first();
                if ($curso) {
                    $oferta->curso_academico_id = $curso->id;
                }
            }
        });

        static::created(function (OfertaPractica $oferta) {
            if ($oferta->empresa_id) {
                Empresa::where('id', $oferta->empresa_id)->update(['admite_alumnos_curso_actual' => true]);
            }
        });

        static::updated(function (OfertaPractica $oferta) {
            if ($oferta->wasChanged('estado') && $oferta->estado === self::ESTADO_CERRADA) {
                app(\App\Services\NotificacionService::class)->ofertaCerrada($oferta);
                static::desasignarCandidatosNoAsignados($oferta);
            }
        });
    }

    /**
     * Regenerar token de acceso compartido para la empresa.
     */
    public function regenerarToken(): string
    {
        $this->update(['token' => \Illuminate\Support\Str::random(40)]);
        return $this->token;
    }

    public const ESTADO_PENDIENTE = 'pendiente';
    public const ESTADO_ABIERTA = 'abierta';
    public const ESTADO_SOLICITADA = 'solicitada';
    public const ESTADO_CERRADA = 'cerrada';

    /**
     * Estados válidos.
     */
    public static function estados(): array
    {
        return [
            self::ESTADO_PENDIENTE,
            self::ESTADO_ABIERTA,
            self::ESTADO_SOLICITADA,
            self::ESTADO_CERRADA,
        ];
    }

    public function esAbierta(): bool
    {
        return in_array($this->estado, ['abierta', 'activa']);
    }

    public function esPendiente(): bool
    {
        return $this->estado === self::ESTADO_PENDIENTE;
    }

    public function esSolicitada(): bool
    {
        return $this->estado === self::ESTADO_SOLICITADA;
    }

    public function esCerrada(): bool
    {
        return $this->estado === self::ESTADO_CERRADA;
    }

    /**
     * Creador (polymorphic: profesor o empresa).
     */
    public function creador(): \Illuminate\Database\Eloquent\Relations\MorphTo
    {
        return $this->morphTo();
    }

    /**
     * Empresa asociada.
     */
    public function empresa(): BelongsTo
    {
        return $this->belongsTo(Empresa::class);
    }

    /**
     * Curso académico al que pertenece la oferta.
     */
    public function cursoAcademico(): BelongsTo
    {
        return $this->belongsTo(CursoAcademico::class);
    }

    /**
     * Calendario estimado de prácticas asignado a la oferta.
     */
    public function calendarioPractica(): BelongsTo
    {
        return $this->belongsTo(CalendarioPractica::class, 'calendario_practica_id');
    }

    /**
     * Solicitudes de esta oferta.
     */
    public function solicitudes(): HasMany
    {
        return $this->hasMany(SolicitudPractica::class, 'oferta_id');
    }

    /**
     * Candidatos inscritos en esta oferta (solicitudes activas: pendiente o aceptado).
     */
    public function candidatos(): HasMany
    {
        return $this->hasMany(SolicitudPractica::class, 'oferta_id')
                    ->whereIn('estado', ['aceptado', 'pendiente']);
    }

    /**
     * Conteo de candidatos inscritos.
     */
    public function getCandidatosInscritosCountAttribute(): int
    {
        if (isset($this->attributes['candidatos_count'])) {
            return (int) $this->attributes['candidatos_count'];
        }

        if (isset($this->attributes['candidatos_inscritos_count'])) {
            return (int) $this->attributes['candidatos_inscritos_count'];
        }

        if ($this->relationLoaded('candidatos')) {
            return $this->candidatos->count();
        }

        return $this->candidatos()->count();
    }

    /**
     * Prácticas asociadas a esta oferta.
     */
    /**
     * Comunicados y mensajes enviados al alumnado en el marco de esta oferta.
     */
    public function mensajes(): HasMany
    {
        return $this->hasMany(Mensaje::class, 'oferta_id');
    }

    public function practicas(): HasMany
    {
        return $this->hasMany(Practica::class, 'oferta_id');
    }

    /**
     * Grupos (grupo clase) a los que va dirigida la oferta.
     */
    public function grupos(): BelongsToMany
    {
        return $this->belongsToMany(Grupo::class, 'grupo_oferta', 'oferta_practica_id', 'grupo_id')
                    ->withTimestamps();
    }

    /**
     * Alumnos a los que se dirigió la oferta.
     */
    public function alumnos_destinatarios(): BelongsToMany
    {
        return $this->belongsToMany(Alumno::class, 'solicitudes_practicas', 'oferta_id', 'alumno_id')
                    ->withPivot('estado', 'created_at', 'motivo_rechazo')
                    ->withTimestamps();
    }

    /**
     * Determina si la oferta está dirigida exclusivamente a alumnado de 1º curso.
     * Devuelve true si tiene grupos asignados y TODOS ellos son de 1º curso (ninguno de 2º).
     */
    public function esSoloParaPrimero(): bool
    {
        $grupos = $this->relationLoaded('grupos') ? $this->grupos : $this->grupos()->with('linea')->get();

        if ($grupos->isEmpty()) {
            return false;
        }

        return $grupos->every(fn($g) => $g->esPrimero());
    }

    /**
     * IDs de los ciclos formativos a los que pertenecen los grupos destinatarios de la oferta.
     */
    public function cicloIds(): array
    {
        $grupos = $this->relationLoaded('grupos') ? $this->grupos : $this->grupos()->with('linea')->get();

        return $grupos->pluck('linea.ciclo_id')->filter()->unique()->values()->toArray();
    }

    /**
     * Scopes
     */
    public function scopeActivas($query)
    {
        return $query->whereIn('estado', ['abierta', 'activa']);
    }

    public function scopeAbiertas($query)
    {
        return $query->whereIn('estado', ['abierta', 'activa']);
    }

    public function scopePorEspecialidad($query, string $especialidad)
    {
        return $query->where('especialidad_requerida', $especialidad);
    }

    public function scopePorAlumno($query, int $alumnoId)
    {
        return $query->whereHas('solicitudes', function ($q) use ($alumnoId) {
            $q->where('alumno_id', $alumnoId)->whereIn('estado', ['pendiente', 'aceptado']);
        });
    }

    /**
     * Desasigna a un alumno de todas las demás ofertas de prácticas en las que figure,
     * eliminando su solicitud y revirtiendo el estado de las ofertas de 'solicitada' a 'pendiente'
     * si se quedan sin candidatos activos asignados.
     */
    public static function desasignarAlumnoDeOtrasOfertas(int $alumnoId, ?int $exceptOfertaId = null): void
    {
        $query = SolicitudPractica::where('alumno_id', $alumnoId);
        if ($exceptOfertaId !== null) {
            $query->where('oferta_id', '!=', $exceptOfertaId);
        }

        $solicitudes = $query->with('oferta')->get();

        foreach ($solicitudes as $solicitud) {
            $otraOferta = $solicitud->oferta;
            $solicitud->delete();

            if ($otraOferta && $otraOferta->estado === self::ESTADO_SOLICITADA) {
                $quedanAsignados = $otraOferta->solicitudes()
                    ->whereIn('estado', ['aceptado', 'pendiente'])
                    ->exists();

                if (!$quedanAsignados) {
                    $otraOferta->update(['estado' => self::ESTADO_PENDIENTE]);
                }
            }
        }
    }

    /**
     * Marca como no seleccionados ('rechazado') a todos los candidatos de una oferta cerrada
     * que no cuenten con una práctica formalizada vinculada a esa oferta, evitando que sigan
     * figurando dentro de la oferta o como opciones asignadas en su seguimiento.
     */
    public static function desasignarCandidatosNoAsignados(OfertaPractica $oferta): void
    {
        $alumnosConPracticaIds = Practica::where('oferta_id', $oferta->id)
            ->with('alumnos:id')
            ->get()
            ->flatMap(fn($p) => $p->alumnos->pluck('id')->push($p->alumno_id))
            ->filter()
            ->map(fn($id) => (int) $id)
            ->unique()
            ->values()
            ->all();

        $query = SolicitudPractica::where('oferta_id', $oferta->id)
            ->whereIn('estado', ['pendiente', 'aceptado']);

        if (!empty($alumnosConPracticaIds)) {
            $query->whereNotIn('alumno_id', $alumnosConPracticaIds);
        }

        $query->update([
            'estado' => 'rechazado',
            'motivo_rechazo' => 'Oferta de prácticas cerrada sin asignación para el alumno',
        ]);
    }
}