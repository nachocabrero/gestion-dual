<?php

namespace Tests\Feature;

use App\Models\Alumno;
use App\Models\CursoAcademico;
use App\Models\Empresa;
use App\Models\Practica;
use App\Models\Profesor;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PracticasLineasAlumnosLimiteTest extends TestCase
{
    use RefreshDatabase;

    private function createAlumno(string $name): Alumno
    {
        $user = User::factory()->create([
            'name' => $name,
            'roles' => [User::ROLE_ALUMNO],
            'is_active' => true,
            'registration_status' => User::STATUS_APPROVED,
            'consent_rgpd' => true,
            'consent_rgpd_at' => now(),
        ]);

        return Alumno::factory()->create(['user_id' => $user->id]);
    }

    public function test_lineas_alumnos_participantes_no_supera_50_caracteres_con_muchos_alumnos(): void
    {
        $empresa = Empresa::factory()->create(['nombre' => 'Cívica Software SL']);
        $curso = CursoAcademico::create([
            'nombre' => '2026/2027',
            'fecha_inicio' => now()->startOfYear(),
            'fecha_fin' => now()->endOfYear(),
            'is_active' => true,
        ]);

        $profUser = User::factory()->create(['roles' => [User::ROLE_PROFESOR], 'is_active' => true, 'consent_rgpd' => true]);
        $profesor = Profesor::factory()->create(['user_id' => $profUser->id]);

        $nombres = [
            'Álvaro Muñoz Pérez',
            'Beatriz Gómez Ruiz',
            'Carlos Sánchez Díaz',
            'Daniela López Vera',
            'Eduardo Moreno Gil',
            'Fátima Navarro Cruz',
            'Gabriel Torres León',
            'Helena Domínguez Rey',
        ];

        $alumnos = collect($nombres)->map(fn($n) => $this->createAlumno($n));

        $practica = Practica::create([
            'alumno_id' => $alumnos->first()->id,
            'empresa_id' => $empresa->id,
            'tutor_docente_id' => $profesor->id,
            'curso_academico_id' => $curso->id,
            'fecha_inicio' => now()->toDateString(),
            'fecha_fin' => now()->addMonths(3)->toDateString(),
            'horas_acumuladas' => 400,
            'convenio_firmado' => true,
        ]);
        $practica->alumnos()->sync($alumnos->pluck('id')->all());
        $practica->load('alumnos.user');

        $lineas = $practica->lineasAlumnosParticipantes(50);

        $this->assertGreaterThan(1, count($lineas));
        foreach ($lineas as $linea) {
            $this->assertLessThanOrEqual(50, mb_strlen($linea), "La línea '{$linea}' excede los 50 caracteres.");
        }

        // Todos los nombres están presentes al recomponer
        $textoCompleto = implode(' ', $lineas);
        foreach ($nombres as $nombre) {
            $this->assertStringContainsString($nombre, $textoCompleto);
        }
    }

    public function test_lineas_alumnos_participantes_parte_incluso_nombre_individual_mayor_de_50_caracteres(): void
    {
        $empresa = Empresa::factory()->create(['nombre' => 'Tech Lab SL']);
        $curso = CursoAcademico::create([
            'nombre' => '2026/2027',
            'fecha_inicio' => now()->startOfYear(),
            'fecha_fin' => now()->endOfYear(),
            'is_active' => true,
        ]);

        $profUser = User::factory()->create(['roles' => [User::ROLE_PROFESOR], 'is_active' => true, 'consent_rgpd' => true]);
        $profesor = Profesor::factory()->create(['user_id' => $profUser->id]);

        $nombreMuyLargo = 'Francisco Javier De La Santísima Trinidad Domínguez Villalobos';
        $alumno1 = $this->createAlumno($nombreMuyLargo);
        $alumno2 = $this->createAlumno('Lucía Ortega');

        $practica = Practica::create([
            'alumno_id' => $alumno1->id,
            'empresa_id' => $empresa->id,
            'tutor_docente_id' => $profesor->id,
            'curso_academico_id' => $curso->id,
            'fecha_inicio' => now()->toDateString(),
            'fecha_fin' => now()->addMonths(3)->toDateString(),
            'horas_acumuladas' => 200,
            'convenio_firmado' => false,
        ]);
        $practica->alumnos()->sync([$alumno1->id, $alumno2->id]);
        $practica->load('alumnos.user');

        $lineas = $practica->lineasAlumnosParticipantes(50);

        $this->assertGreaterThanOrEqual(2, count($lineas));
        foreach ($lineas as $linea) {
            $this->assertLessThanOrEqual(50, mb_strlen($linea), "La línea '{$linea}' excede los 50 caracteres.");
        }
        $this->assertStringContainsString('Lucía Ortega', implode(' ', $lineas));
    }

    public function test_vista_gestion_practicas_renderiza_lineas_de_hasta_50_caracteres_sin_crecer_horizontalmente(): void
    {
        $admin = User::factory()->create([
            'roles' => [User::ROLE_ADMIN],
            'is_active' => true,
            'consent_rgpd' => true,
            'consent_rgpd_at' => now(),
        ]);

        $empresa = Empresa::factory()->create(['nombre' => 'Gran Empresa Multisectorial SA']);
        $curso = CursoAcademico::create([
            'nombre' => '2026/2027',
            'fecha_inicio' => now()->startOfYear(),
            'fecha_fin' => now()->endOfYear(),
            'is_active' => true,
        ]);

        $profUser = User::factory()->create(['roles' => [User::ROLE_PROFESOR], 'is_active' => true, 'consent_rgpd' => true]);
        $profesor = Profesor::factory()->create(['user_id' => $profUser->id]);

        $nombres = [
            'Antonio Benítez Carrasco',
            'Carmen Delgado Espinosa',
            'David Fernández Gallardo',
            'Elena Hernández Iglesias',
            'Fernando Jiménez Lara',
            'Gloria Martínez Navarro',
        ];
        $alumnos = collect($nombres)->map(fn($n) => $this->createAlumno($n));

        $practica = Practica::create([
            'alumno_id' => $alumnos->first()->id,
            'empresa_id' => $empresa->id,
            'tutor_docente_id' => $profesor->id,
            'curso_academico_id' => $curso->id,
            'fecha_inicio' => now()->toDateString(),
            'fecha_fin' => now()->addMonths(3)->toDateString(),
            'horas_acumuladas' => 350,
            'convenio_firmado' => true,
        ]);
        $practica->alumnos()->sync($alumnos->pluck('id')->all());
        $practica->load('alumnos.user');

        $expectedLines = $practica->lineasAlumnosParticipantes(50);

        $response = $this->actingAs($admin)->get(route('practicas.index'));

        $response->assertOk();
        $response->assertSee('Varios alumnos (6)');

        foreach ($expectedLines as $line) {
            $this->assertLessThanOrEqual(50, mb_strlen($line));
            $response->assertSee($line);
        }

        // Asegurar que ya no se renderiza una única cadena continua de 6 nombres en un <span class="block">
        $unwrappedString = implode(', ', $nombres);
        $this->assertGreaterThan(50, mb_strlen($unwrappedString));
        $response->assertDontSee('>' . $unwrappedString . '<', false);
    }
}
