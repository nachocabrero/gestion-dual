<?php

namespace App\Models;

use App\Traits\RegistrableCambio;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CalendarioPractica extends Model
{
    use HasFactory, RegistrableCambio;

    protected $table = 'calendarios_practicas';

    protected $fillable = [
        'curso_academico_id',
        'nombre',
        'fecha_inicio',
        'fecha_fin',
        'horas_diarias',
        'horas_totales',
        'descripcion',
        'is_active',
    ];

    protected $casts = [
        'fecha_inicio' => 'date',
        'fecha_fin' => 'date',
        'horas_diarias' => 'float',
        'horas_totales' => 'integer',
        'is_active' => 'boolean',
    ];

    public function cursoAcademico(): BelongsTo
    {
        return $this->belongsTo(CursoAcademico::class, 'curso_academico_id');
    }

    public function ofertasPracticas(): HasMany
    {
        return $this->hasMany(OfertaPractica::class, 'calendario_practica_id');
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopePorCurso($query, int $cursoId)
    {
        return $query->where('curso_academico_id', $cursoId);
    }
}
