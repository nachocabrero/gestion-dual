<?php

namespace Database\Factories;

use App\Models\CalendarioPractica;
use App\Models\CursoAcademico;
use Illuminate\Database\Eloquent\Factories\Factory;

class CalendarioPracticaFactory extends Factory
{
    protected $model = CalendarioPractica::class;

    public function definition(): array
    {
        return [
            'curso_academico_id' => fn () => CursoAcademico::active()->first()?->id ?? CursoAcademico::factory(),
            'nombre' => 'Calendario ' . fake()->words(2, true),
            'fecha_inicio' => now()->addDays(10)->toDateString(),
            'fecha_fin' => now()->addMonths(3)->toDateString(),
            'horas_diarias' => 7.0,
            'horas_totales' => 370,
            'descripcion' => fake()->sentence(),
            'is_active' => true,
        ];
    }
}
