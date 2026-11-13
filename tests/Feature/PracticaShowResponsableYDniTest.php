<?php

namespace Tests\Feature;

use App\Models\Alumno;
use App\Models\Ciclo;
use App\Models\CursoAcademico;
use App\Models\Empresa;
use App\Models\Familia;
use App\Models\Grupo;
use App\Models\Linea;
use App\Models\Practica;
use App\Models\TutorLaboral;
use App\Models\User;
use Tests\TestCase;

class PracticaShowResponsableYDniTest extends TestCase
{
    private function createAcademicStructure(): array
    {
        $curso = CursoAcademico::active()->orderBy('fecha_inicio', 'desc')->first() ?: CursoAcademico::create([
            'nombre' => '2026/2027',
            'fecha_inicio' => now()->startOfYear(),
            'fecha_fin' => now()->endOfYear(),
            'is_active' => true,
        ]);

        $familia = Familia::firstOrCreate(
            ['codigo' => 'IFC'],
            ['nombre' => 'Informática y Comunicaciones']
        );

        $ciclo = Ciclo::firstOrCreate(
            ['codigo' => 'DAW'],
            [
                'nombre' => 'Desarrollo de Aplicaciones Web',
                'familia_id' => $familia->id,
                'grado' => 'superior',
                'duracion_anos' => 2,
            ]
        );

        $linea = Linea::firstOrCreate(
            ['nombre' => 'DAW - Mañana', 'ciclo_id' => $ciclo->id],
            ['turno' => 'manana']
        );

        $grupo = Grupo::create([
            'nombre' => '2º DAW - Mañana - Test ' . uniqid(),
            'numero' => 2,
            'linea_id' => $linea->id,
            'curso_academico_id' => $curso->id,
        ]);

        return compact('curso', 'familia', 'ciclo', 'linea', 'grupo');
    }

    private function createAlumno(string $name, Grupo $grupo, CursoAcademico $curso): Alumno
    {
        $user = User::factory()->create([
            'name' => $name,
            'roles' => [User::ROLE_ALUMNO],
            'is_active' => true,
            'registration_status' => User::STATUS_APPROVED,
            'consent_rgpd' => true,
            'consent_rgpd_at' => now(),
        ]);

        $alumno = Alumno::create([
            'user_id' => $user->id,
            'curso_academico_id' => $curso->id,
            'dni' => '12345678A',
            'telefono' => '600000001',
        ]);

        $alumno->grupos()->attach($grupo->id, ['curso_academico_id' => $curso->id]);

        return $alumno;
    }

    public function test_practica_show_displays_responsable_empresa_and_dni_and_tutor_laboral_dni(): void
    {
        $academic = $this->createAcademicStructure();

        $admin = User::factory()->create([
            'roles' => [User::ROLE_ADMIN],
            'is_active' => true,
            'registration_status' => User::STATUS_APPROVED,
        ]);

        $alumno = $this->createAlumno('Alejandro Megías', $academic['grupo'], $academic['curso']);

        $empresa = Empresa::create([
            'nombre' => 'Innovasur Telecomunicaciones',
            'cif' => 'B12345678',
            'direccion' => 'Parque Tecnológico Geolit',
            'telefono' => '953000000',
            'email' => 'info@innovasur.com',
            'responsable_nombre' => 'Elena Navarro Gómez',
            'responsable_dni' => '44556677X',
            'is_active' => true,
        ]);

        $tutorLaboral = TutorLaboral::create([
            'empresa_id' => $empresa->id,
            'nombre' => 'Carlos Gutiérrez Ruiz',
            'dni' => '11223344Y',
            'email' => 'carlos@innovasur.com',
            'telefono' => '677889900',
        ]);

        $practica = Practica::create([
            'alumno_id' => $alumno->id,
            'empresa_id' => $empresa->id,
            'tutor_laboral_id' => $tutorLaboral->id,
            'curso_academico_id' => $academic['curso']->id,
            'fecha_inicio' => now()->addDays(5),
            'fecha_fin' => now()->addMonths(3),
            'horas_acumuladas' => 0,
            'convenio_firmado' => false,
            'codigo_convenio' => '2DAW M_Innovasur_A. Megías',
        ]);

        $response = $this->actingAs($admin)->get(route('practicas.show', $practica));

        $response->assertStatus(200);
        $response->assertSee('Elena Navarro Gómez');
        $response->assertSee('44556677X');
        $response->assertSee('Carlos Gutiérrez Ruiz');
        $response->assertSee('11223344Y');
        $response->assertSee('2DAW M_Innovasur_A. Megías');
    }

    public function test_practica_show_handles_empty_fields_gracefully(): void
    {
        $academic = $this->createAcademicStructure();

        $admin = User::factory()->create([
            'roles' => [User::ROLE_ADMIN],
            'is_active' => true,
            'registration_status' => User::STATUS_APPROVED,
        ]);

        $alumno = $this->createAlumno('Beatriz Romero', $academic['grupo'], $academic['curso']);

        $empresa = Empresa::create([
            'nombre' => 'Empresa Sin Responsable',
            'cif' => 'B99999999',
            'direccion' => 'Calle Principal 1',
            'telefono' => '958000000',
            'email' => 'contacto@empresa.com',
            'responsable_nombre' => null,
            'responsable_dni' => null,
            'is_active' => true,
        ]);

        $practica = Practica::create([
            'alumno_id' => $alumno->id,
            'empresa_id' => $empresa->id,
            'tutor_laboral_id' => null,
            'curso_academico_id' => $academic['curso']->id,
            'fecha_inicio' => now()->addDays(5),
            'fecha_fin' => now()->addMonths(3),
            'horas_acumuladas' => 0,
            'convenio_firmado' => false,
        ]);

        $response = $this->actingAs($admin)->get(route('practicas.show', $practica));

        $response->assertStatus(200);
        $response->assertSee('No especificado');
        $response->assertSee('Sin asignar');
    }

    public function test_alumno_can_view_own_confirmed_practica_with_responsable_and_dnis(): void
    {
        $academic = $this->createAcademicStructure();

        $alumno = $this->createAlumno('Clara Alonso', $academic['grupo'], $academic['curso']);

        $empresa = Empresa::create([
            'nombre' => 'Tech Solutions Granada',
            'cif' => 'B55443322',
            'direccion' => 'Camino de Ronda 100',
            'telefono' => '958112233',
            'email' => 'info@techsolutions.com',
            'responsable_nombre' => 'Roberto Sánchez',
            'responsable_dni' => '77889900Z',
            'is_active' => true,
        ]);

        $tutorLaboral = TutorLaboral::create([
            'empresa_id' => $empresa->id,
            'nombre' => 'María Torres',
            'dni' => '99887766M',
            'email' => 'mtorres@techsolutions.com',
        ]);

        $practica = Practica::create([
            'alumno_id' => $alumno->id,
            'empresa_id' => $empresa->id,
            'tutor_laboral_id' => $tutorLaboral->id,
            'curso_academico_id' => $academic['curso']->id,
            'fecha_inicio' => now()->addDays(1),
            'horas_acumuladas' => 0,
            'convenio_firmado' => true,
        ]);

        $response = $this->actingAs($alumno->user)->get(route('practicas.show', $practica));

        $response->assertStatus(200);
        $response->assertSee('Roberto Sánchez');
        $response->assertSee('77889900Z');
        $response->assertSee('María Torres');
        $response->assertSee('99887766M');
    }

    public function test_alumno_cannot_view_another_alumnos_practica(): void
    {
        $academic = $this->createAcademicStructure();

        $alumno1 = $this->createAlumno('Alumno Uno', $academic['grupo'], $academic['curso']);
        $alumno2 = $this->createAlumno('Alumno Dos', $academic['grupo'], $academic['curso']);

        $empresa = Empresa::create([
            'nombre' => 'Empresa Test',
            'cif' => 'B11111111',
            'is_active' => true,
        ]);

        $practica = Practica::create([
            'alumno_id' => $alumno1->id,
            'empresa_id' => $empresa->id,
            'curso_academico_id' => $academic['curso']->id,
            'fecha_inicio' => now(),
            'horas_acumuladas' => 0,
        ]);

        // Alumno 2 intenta ver la práctica de Alumno 1
        $response = $this->actingAs($alumno2->user)->get(route('practicas.show', $practica));

        $response->assertStatus(403);
    }

    public function test_alumnos_show_displays_responsable_empresa_and_dnis(): void
    {
        $academic = $this->createAcademicStructure();

        $admin = User::factory()->create([
            'roles' => [User::ROLE_ADMIN],
            'is_active' => true,
            'registration_status' => User::STATUS_APPROVED,
        ]);

        $alumno = $this->createAlumno('David García', $academic['grupo'], $academic['curso']);

        $empresa = Empresa::create([
            'nombre' => 'Cloud Dev SL',
            'cif' => 'B33333333',
            'responsable_nombre' => 'Lucía Mendoza',
            'responsable_dni' => '33445566T',
            'is_active' => true,
        ]);

        $tutorLaboral = TutorLaboral::create([
            'empresa_id' => $empresa->id,
            'nombre' => 'Sergio Ramos Tutor',
            'dni' => '22334455R',
            'email' => 'sergio@clouddev.es',
        ]);

        Practica::create([
            'alumno_id' => $alumno->id,
            'empresa_id' => $empresa->id,
            'tutor_laboral_id' => $tutorLaboral->id,
            'curso_academico_id' => $academic['curso']->id,
            'fecha_inicio' => now(),
            'horas_acumuladas' => 20,
            'convenio_firmado' => true,
        ]);

        $response = $this->actingAs($admin)->get(route('alumnos.show', $alumno));

        $response->assertStatus(200);
        $response->assertSee('Cloud Dev SL');
        $response->assertSee('Lucía Mendoza');
        $response->assertSee('33445566T');
        $response->assertSee('Sergio Ramos Tutor');
        $response->assertSee('22334455R');
    }

    public function test_practicas_grupos_show_displays_responsable_and_tutor_laboral_dni(): void
    {
        $academic = $this->createAcademicStructure();

        $admin = User::factory()->create([
            'roles' => [User::ROLE_ADMIN],
            'is_active' => true,
            'registration_status' => User::STATUS_APPROVED,
        ]);

        $alumno = $this->createAlumno('Eva Martín', $academic['grupo'], $academic['curso']);

        $empresa = Empresa::create([
            'nombre' => 'Grupo Hermes',
            'cif' => 'B77777777',
            'responsable_nombre' => 'Fernando Castro',
            'responsable_dni' => '55667788Q',
            'is_active' => true,
        ]);

        $tutorLaboral = TutorLaboral::create([
            'empresa_id' => $empresa->id,
            'nombre' => 'Patricia Morales',
            'dni' => '66778899P',
            'email' => 'patricia@grupohermes.es',
        ]);

        Practica::create([
            'alumno_id' => $alumno->id,
            'empresa_id' => $empresa->id,
            'tutor_laboral_id' => $tutorLaboral->id,
            'curso_academico_id' => $academic['curso']->id,
            'fecha_inicio' => now(),
            'horas_acumuladas' => 0,
            'convenio_firmado' => false,
            'codigo_convenio' => '2DAW M_Hermes_E. Martín',
        ]);

        $response = $this->actingAs($admin)->get(route('practicas.grupos.show', $academic['grupo']));

        $response->assertStatus(200);
        $response->assertSee('Grupo Hermes');
        $response->assertSee('Fernando Castro');
        $response->assertSee('55667788Q');
        $response->assertSee('Patricia Morales');
        $response->assertSee('66778899P');
    }
}
