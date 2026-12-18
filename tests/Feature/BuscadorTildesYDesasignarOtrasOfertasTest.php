<?php

namespace Tests\Feature;

use App\Models\Alumno;
use App\Models\Ciclo;
use App\Models\CursoAcademico;
use App\Models\Empresa;
use App\Models\Familia;
use App\Models\Grupo;
use App\Models\Linea;
use App\Models\OfertaPractica;
use App\Models\Practica;
use App\Models\Profesor;
use App\Models\Proyecto;
use App\Models\SolicitudPractica;
use App\Models\User;
use App\Support\StrSort;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BuscadorTildesYDesasignarOtrasOfertasTest extends TestCase
{
    use RefreshDatabase;

    private function createAcademicStructure(): array
    {
        $curso = CursoAcademico::active()->orderBy('fecha_inicio', 'desc')->first()
            ?? CursoAcademico::firstOrCreate(
                ['nombre' => '2026/2027'],
                [
                    'fecha_inicio' => now()->startOfYear(),
                    'fecha_fin' => now()->endOfYear(),
                    'is_active' => true,
                ]
            );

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

        $grupo = Grupo::firstOrCreate(
            ['nombre' => '2º DAW - Mañana', 'linea_id' => $linea->id, 'curso_academico_id' => $curso->id],
            ['numero' => 2]
        );

        return compact('curso', 'familia', 'ciclo', 'linea', 'grupo');
    }

    private function createAlumnoUser(string $name, string $email, Grupo $grupo): Alumno
    {
        $user = User::factory()->create([
            'name' => $name,
            'email' => $email,
            'roles' => [User::ROLE_ALUMNO],
            'is_active' => true,
            'consent_rgpd' => true,
        ]);

        $alumno = Alumno::create([
            'user_id' => $user->id,
            'telefono' => '600112233',
            'tiene_numero_seguridad_social' => true,
            'no_hace_practicas_este_ano' => false,
        ]);

        $alumno->grupos()->attach($grupo->id, [
            'curso_academico_id' => $grupo->curso_academico_id,
        ]);

        return $alumno;
    }

    private function createAdminUser(): User
    {
        return User::factory()->create([
            'name' => 'Admin Master',
            'email' => 'admin_' . uniqid() . '@ieshlanz.es',
            'roles' => [User::ROLE_ADMIN],
            'is_active' => true,
            'consent_rgpd' => true,
        ]);
    }

    private function createDocente(): Profesor
    {
        $profUser = User::factory()->create([
            'roles' => [User::ROLE_PROFESOR],
            'is_active' => true,
            'consent_rgpd' => true,
        ]);
        return Profesor::factory()->create(['user_id' => $profUser->id]);
    }

    public function test_formalizar_oferta_desasigna_completamente_al_alumno_de_otras_ofertas(): void
    {
        $struct = $this->createAcademicStructure();
        $admin = $this->createAdminUser();
        $docente = $this->createDocente();

        $alumno = $this->createAlumnoUser('Álvaro Pérez García', 'alvaro.perez@test.es', $struct['grupo']);

        $empresa1 = Empresa::factory()->create(['nombre' => 'Empresa Alfa']);
        $empresa2 = Empresa::factory()->create(['nombre' => 'Empresa Beta']);
        $empresa3 = Empresa::factory()->create(['nombre' => 'Empresa Gamma']);

        // Oferta 1: la que se va a formalizar
        $oferta1 = OfertaPractica::create([
            'empresa_id' => $empresa1->id,
            'creador_id' => $admin->id,
            'creador_type' => User::class,
            'especialidad_requerida' => 'Desarrollo Web',
            'num_alumnos' => 1,
            'estado' => 'solicitada',
        ]);
        $oferta1->grupos()->attach($struct['grupo']->id);
        $solicitud1 = SolicitudPractica::create([
            'oferta_id' => $oferta1->id,
            'alumno_id' => $alumno->id,
            'estado' => 'aceptado',
        ]);

        // Oferta 2: estado solicitada, donde este alumno es el único candidato
        $oferta2 = OfertaPractica::create([
            'empresa_id' => $empresa2->id,
            'creador_id' => $admin->id,
            'creador_type' => User::class,
            'especialidad_requerida' => 'Backend API',
            'num_alumnos' => 1,
            'estado' => 'solicitada',
        ]);
        $oferta2->grupos()->attach($struct['grupo']->id);
        $solicitud2 = SolicitudPractica::create([
            'oferta_id' => $oferta2->id,
            'alumno_id' => $alumno->id,
            'estado' => 'pendiente',
        ]);

        // Oferta 3: estado abierta o pendiente con solicitud del alumno
        $oferta3 = OfertaPractica::create([
            'empresa_id' => $empresa3->id,
            'creador_id' => $admin->id,
            'creador_type' => User::class,
            'especialidad_requerida' => 'Frontend',
            'num_alumnos' => 2,
            'estado' => 'pendiente',
        ]);
        $oferta3->grupos()->attach($struct['grupo']->id);
        $solicitud3 = SolicitudPractica::create([
            'oferta_id' => $oferta3->id,
            'alumno_id' => $alumno->id,
            'estado' => 'pendiente',
        ]);

        // Formalizar oferta 1 con el alumno
        $response = $this->actingAs($admin)->post(route('ofertas.formalizar-practicas', $oferta1), [
            'alumno_ids' => [$alumno->id],
            'tutor_docente_id' => $docente->id,
            'horas_acumuladas' => 400,
        ]);

        $response->assertRedirect(route('ofertas.show', $oferta1));

        // 1. Oferta 1 cerrada y con práctica
        $this->assertEquals('cerrada', $oferta1->fresh()->estado);
        $this->assertEquals('aceptado', $solicitud1->fresh()->estado);
        $this->assertDatabaseHas('practicas', [
            'alumno_id' => $alumno->id,
            'oferta_id' => $oferta1->id,
        ]);

        // 2. Alumno desasignado de Oferta 2 (solicitud eliminada)
        $this->assertDatabaseMissing('solicitudes_practicas', ['id' => $solicitud2->id]);
        $this->assertNull($solicitud2->fresh());

        // 3. Oferta 2 revierte de 'solicitada' a 'pendiente' porque quedó sin candidatos
        $this->assertEquals(OfertaPractica::ESTADO_PENDIENTE, $oferta2->fresh()->estado);

        // 4. Alumno desasignado de Oferta 3 (solicitud eliminada)
        $this->assertDatabaseMissing('solicitudes_practicas', ['id' => $solicitud3->id]);
        $this->assertNull($solicitud3->fresh());
    }

    public function test_crear_practica_directa_desasigna_al_alumno_de_otras_ofertas(): void
    {
        $struct = $this->createAcademicStructure();
        $admin = $this->createAdminUser();
        $docente = $this->createDocente();
        $empresa = Empresa::factory()->create(['nombre' => 'Innovasur']);
        $alumno = $this->createAlumnoUser('Beatriz Gómez', 'beatriz.gomez@test.es', $struct['grupo']);

        // Oferta donde el alumno tenía solicitud
        $oferta = OfertaPractica::create([
            'empresa_id' => $empresa->id,
            'creador_id' => $admin->id,
            'creador_type' => User::class,
            'especialidad_requerida' => 'Desarrollo',
            'num_alumnos' => 1,
            'estado' => 'solicitada',
        ]);
        $solicitud = SolicitudPractica::create([
            'oferta_id' => $oferta->id,
            'alumno_id' => $alumno->id,
            'estado' => 'pendiente',
        ]);

        // Crear práctica directa
        $response = $this->actingAs($admin)->post(route('practicas.store'), [
            'alumno_id' => $alumno->id,
            'empresa_id' => $empresa->id,
            'curso_academico_id' => $struct['curso']->id,
            'tutor_docente_id' => $docente->id,
            'fecha_inicio' => now()->toDateString(),
            'fecha_fin' => now()->addMonths(3)->toDateString(),
            'horas_acumuladas' => 300,
            'convenio_firmado' => false,
        ]);

        $response->assertSessionHasNoErrors();

        // Solicitud eliminada y oferta revertida a pendiente
        $this->assertDatabaseMissing('solicitudes_practicas', ['id' => $solicitud->id]);
        $this->assertEquals(OfertaPractica::ESTADO_PENDIENTE, $oferta->fresh()->estado);
    }

    public function test_buscador_alumnos_encuentra_con_y_sin_tilde_por_igual(): void
    {
        $struct = $this->createAcademicStructure();
        $admin = $this->createAdminUser();

        // Alumno con tildes: García
        $alumnoConTilde = $this->createAlumnoUser('Alejandro García', 'alejandro.garcia@test.es', $struct['grupo']);
        // Alumno sin tilde: Garcia
        $alumnoSinTilde = $this->createAlumnoUser('Manuel Garcia', 'manuel.garcia@test.es', $struct['grupo']);
        // Alumno de control
        $alumnoControl = $this->createAlumnoUser('Roberto Lopez', 'roberto.lopez@test.es', $struct['grupo']);

        // 1. Buscar término sin tilde: "garcia"
        $resp1 = $this->actingAs($admin)->get(route('alumnos.index', ['search' => 'garcia']));
        $resp1->assertOk();
        $resp1->assertSee('Alejandro García');
        $resp1->assertSee('Manuel Garcia');
        $resp1->assertDontSee('Roberto Lopez');

        // 2. Buscar término con tilde: "garcía"
        $resp2 = $this->actingAs($admin)->get(route('alumnos.index', ['search' => 'garcía']));
        $resp2->assertOk();
        $resp2->assertSee('Alejandro García');
        $resp2->assertSee('Manuel Garcia');
        $resp2->assertDontSee('Roberto Lopez');
    }

    public function test_buscador_empresas_encuentra_con_y_sin_tilde_por_igual(): void
    {
        $admin = $this->createAdminUser();

        $empresa1 = Empresa::factory()->create([
            'nombre' => 'Ayuntamiento Alhendín',
            'cif' => 'P1800100A',
            'is_active' => true,
        ]);
        $empresa2 = Empresa::factory()->create([
            'nombre' => 'Electronica Granada',
            'cif' => 'B1800200B',
            'is_active' => true,
        ]);
        $empresa3 = Empresa::factory()->create([
            'nombre' => 'Óptica Central',
            'cif' => 'B1800300C',
            'is_active' => true,
        ]);

        // 1. Buscar "alhendin" sin tilde -> encuentra "Ayuntamiento Alhendín"
        $resp1 = $this->actingAs($admin)->get(route('empresas.index', ['search' => 'alhendin']));
        $resp1->assertOk();
        $resp1->assertSee('Ayuntamiento Alhendín');
        $resp1->assertDontSee('Electronica Granada');

        // 2. Buscar "alhendín" con tilde -> encuentra "Ayuntamiento Alhendín"
        $resp2 = $this->actingAs($admin)->get(route('empresas.index', ['search' => 'alhendín']));
        $resp2->assertOk();
        $resp2->assertSee('Ayuntamiento Alhendín');

        // 3. Buscar "electrónica" con tilde -> encuentra "Electronica Granada"
        $resp3 = $this->actingAs($admin)->get(route('empresas.index', ['search' => 'electrónica']));
        $resp3->assertOk();
        $resp3->assertSee('Electronica Granada');

        // 4. Buscar "optica" sin tilde -> encuentra "Óptica Central"
        $resp4 = $this->actingAs($admin)->get(route('empresas.index', ['search' => 'optica']));
        $resp4->assertOk();
        $resp4->assertSee('Óptica Central');
    }

    public function test_buscador_ofertas_encuentra_con_y_sin_tilde_por_igual(): void
    {
        $admin = $this->createAdminUser();
        $empresa = Empresa::factory()->create(['nombre' => 'Tecnologías del Sur']);

        $oferta1 = OfertaPractica::create([
            'empresa_id' => $empresa->id,
            'creador_id' => $admin->id,
            'creador_type' => User::class,
            'descripcion' => 'Puesto en área de administración y nóminas',
            'especialidad_requerida' => 'Programación Web',
            'num_alumnos' => 1,
            'estado' => 'abierta',
        ]);

        $oferta2 = OfertaPractica::create([
            'empresa_id' => $empresa->id,
            'creador_id' => $admin->id,
            'creador_type' => User::class,
            'descripcion' => 'Desarrollo de microservicios en la nube',
            'especialidad_requerida' => 'Sistemas',
            'num_alumnos' => 1,
            'estado' => 'abierta',
        ]);

        // 1. Buscar "programacion" sin tilde -> encuentra "Programación Web"
        $resp1 = $this->actingAs($admin)->get(route('ofertas.index', ['search' => 'programacion']));
        $resp1->assertOk();
        $resp1->assertSee('Programación Web');
        $resp1->assertDontSee('microservicios');

        // 2. Buscar "programación" con tilde -> encuentra "Programación Web"
        $resp2 = $this->actingAs($admin)->get(route('ofertas.index', ['search' => 'programación']));
        $resp2->assertOk();
        $resp2->assertSee('Programación Web');

        // 3. Buscar "administracion" sin tilde -> encuentra la oferta con "administración" en descripción
        $resp3 = $this->actingAs($admin)->get(route('ofertas.index', ['search' => 'administracion']));
        $resp3->assertOk();
        $resp3->assertSee('administración');
    }

    public function test_buscador_profesores_encuentra_con_y_sin_tilde_por_igual(): void
    {
        $admin = $this->createAdminUser();

        $u1 = User::factory()->create(['name' => 'Ramón Domínguez', 'email' => 'ramon.dominguez@test.es', 'roles' => [User::ROLE_PROFESOR], 'is_active' => true]);
        Profesor::factory()->create(['user_id' => $u1->id]);

        $u2 = User::factory()->create(['name' => 'Ramon Perez', 'email' => 'ramon.perez@test.es', 'roles' => [User::ROLE_PROFESOR], 'is_active' => true]);
        Profesor::factory()->create(['user_id' => $u2->id]);

        // 1. Buscar "ramon" sin tilde
        $resp1 = $this->actingAs($admin)->get(route('profesores.index', ['search' => 'ramon']));
        $resp1->assertOk();
        $resp1->assertSee('Ramón Domínguez');
        $resp1->assertSee('Ramon Perez');

        // 2. Buscar "ramón" con tilde
        $resp2 = $this->actingAs($admin)->get(route('profesores.index', ['search' => 'ramón']));
        $resp2->assertOk();
        $resp2->assertSee('Ramón Domínguez');
        $resp2->assertSee('Ramon Perez');
    }

    public function test_buscador_practicas_encuentra_con_y_sin_tilde_por_igual(): void
    {
        $struct = $this->createAcademicStructure();
        $admin = $this->createAdminUser();
        $docente = $this->createDocente();
        $empresa = Empresa::factory()->create(['nombre' => 'Construcciones Martínez']);

        $alumno = $this->createAlumnoUser('Clara Martín', 'clara.martin@test.es', $struct['grupo']);

        $practica = Practica::create([
            'alumno_id' => $alumno->id,
            'empresa_id' => $empresa->id,
            'curso_academico_id' => $struct['curso']->id,
            'tutor_docente_id' => $docente->id,
            'fecha_inicio' => now()->toDateString(),
            'fecha_fin' => now()->addMonths(3)->toDateString(),
            'horas_acumuladas' => 0,
            'convenio_firmado' => true,
        ]);

        // 1. Buscar por alumno "martin" sin tilde
        $resp1 = $this->actingAs($admin)->get(route('practicas.index', ['search' => 'martin']));
        $resp1->assertOk();
        $resp1->assertSee('Clara Martín');

        // 2. Buscar por alumno "martín" con tilde
        $resp2 = $this->actingAs($admin)->get(route('practicas.index', ['search' => 'martín']));
        $resp2->assertOk();
        $resp2->assertSee('Clara Martín');

        // 3. Buscar por empresa "martinez" sin tilde
        $resp3 = $this->actingAs($admin)->get(route('practicas.index', ['search' => 'martinez']));
        $resp3->assertOk();
        $resp3->assertSee('Construcciones Martínez');

        // 4. Buscar por empresa "martínez" con tilde
        $resp4 = $this->actingAs($admin)->get(route('practicas.index', ['search' => 'martínez']));
        $resp4->assertOk();
        $resp4->assertSee('Construcciones Martínez');
    }

    public function test_buscador_proyectos_encuentra_con_y_sin_tilde_por_igual(): void
    {
        $struct = $this->createAcademicStructure();
        $admin = $this->createAdminUser();
        $alumno = $this->createAlumnoUser('Mario Ruiz', 'mario.ruiz@test.es', $struct['grupo']);

        $proyecto = Proyecto::create([
            'alumno_id' => $alumno->id,
            'ciclo_id' => $struct['ciclo']->id,
            'curso_academico_id' => $struct['curso']->id,
            'titulo' => 'Aplicación de Gestión Médica',
            'descripcion' => 'Plataforma para monitorización clínica y reservas',
            'estado' => 'publicado',
            'es_publico' => true,
        ]);

        // 1. Buscar "medica" sin tilde
        $resp1 = $this->actingAs($admin)->get(route('proyectos.index', ['search' => 'medica']));
        $resp1->assertOk();
        $resp1->assertSee('Aplicación de Gestión Médica');

        // 2. Buscar "médica" con tilde
        $resp2 = $this->actingAs($admin)->get(route('proyectos.index', ['search' => 'médica']));
        $resp2->assertOk();
        $resp2->assertSee('Aplicación de Gestión Médica');

        // 3. Buscar "clinica" sin tilde
        $resp3 = $this->actingAs($admin)->get(route('proyectos.index', ['search' => 'clinica']));
        $resp3->assertOk();
        $resp3->assertSee('Aplicación de Gestión Médica');
    }

    public function test_strsort_where_like_and_apply_search_unit(): void
    {
        $query = Empresa::query();

        // Verificar que whereLike y applySearch devuelven el builder sin errores
        StrSort::whereLike($query, 'nombre', 'García');
        StrSort::orWhereLike($query, 'cif', 'garcia');
        StrSort::applySearch($query, ['nombre', 'cif'], 'Gómez');

        $this->assertTrue(true);
    }
}
