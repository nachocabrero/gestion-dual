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
use App\Models\SolicitudPractica;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardMetricasPracticasGruposTest extends TestCase
{
    use RefreshDatabase;

    private function createAdmin(): User
    {
        return User::factory()->create([
            'name' => 'Admin User',
            'email' => 'admin_' . uniqid() . '@test.com',
            'roles' => [User::ROLE_ADMIN],
            'is_active' => true,
            'consent_rgpd' => true,
            'consent_rgpd_at' => now(),
        ]);
    }

    private function createCoordinadorDual(): User
    {
        return User::factory()->create([
            'name' => 'Coordinador Dual User',
            'email' => 'coord_' . uniqid() . '@test.com',
            'roles' => [User::ROLE_COORDINADOR_DUAL],
            'is_active' => true,
            'consent_rgpd' => true,
            'consent_rgpd_at' => now(),
        ]);
    }

    private function createProfesor(): User
    {
        $user = User::factory()->create([
            'name' => 'Profesor Docente',
            'email' => 'profesor_' . uniqid() . '@ieshlanz.es',
            'roles' => [User::ROLE_PROFESOR],
            'is_active' => true,
            'consent_rgpd' => true,
            'consent_rgpd_at' => now(),
        ]);

        Profesor::factory()->create([
            'user_id' => $user->id,
            'especialidad' => 'Informática',
        ]);

        return $user;
    }

    private function createAlumno(string $name = 'Alumno Test'): Alumno
    {
        $user = User::factory()->create([
            'name' => $name,
            'email' => 'alumno_' . uniqid() . '@ieshlanz.es',
            'roles' => [User::ROLE_ALUMNO],
            'is_active' => true,
            'consent_rgpd' => true,
            'consent_rgpd_at' => now(),
        ]);

        return Alumno::factory()->create([
            'user_id' => $user->id,
        ]);
    }

    public function test_profesor_sees_metrics_for_assigned_groups_only(): void
    {
        $curso = CursoAcademico::firstOrCreate(
            ['is_active' => true],
            ['nombre' => '2026-2027', 'fecha_inicio' => '2026-09-01', 'fecha_fin' => '2027-06-30']
        );
        $familia = Familia::firstOrCreate(['codigo' => 'INF'], ['nombre' => 'Informática', 'is_active' => true]);
        $ciclo = Ciclo::firstOrCreate(['codigo' => 'DAW'], ['nombre' => 'DAW', 'grado' => 'superior', 'familia_id' => $familia->id, 'is_active' => true]);
        $linea = Linea::create(['ciclo_id' => $ciclo->id, 'nombre' => 'Mañana', 'turno' => 'manana', 'is_active' => true]);

        $profesor = $this->createProfesor();

        // Grupo 1 del profesor (impartido)
        $grupoPropio = Grupo::create([
            'linea_id' => $linea->id,
            'curso_academico_id' => $curso->id,
            'numero' => 1,
            'nombre' => '1º DAW Propio',
            'is_active' => true,
        ]);
        $profesor->profesor->gruposImpartidos()->attach($grupoPropio->id);

        // Grupo 2 ajeno
        $grupoAjeno = Grupo::create([
            'linea_id' => $linea->id,
            'curso_academico_id' => $curso->id,
            'numero' => 2,
            'nombre' => '2º DAW Ajeno',
            'is_active' => true,
        ]);

        $alumno1 = $this->createAlumno('Alumno Uno');
        $alumno2 = $this->createAlumno('Alumno Dos');
        $grupoPropio->alumnos()->attach([$alumno1->id, $alumno2->id], ['curso_academico_id' => $curso->id]);

        $empresa = Empresa::factory()->create(['is_active' => true]);
        $oferta = OfertaPractica::factory()->create([
            'empresa_id' => $empresa->id,
            'curso_academico_id' => $curso->id,
        ]);

        // Alumno 1 tiene oferta asignada
        SolicitudPractica::create([
            'oferta_id' => $oferta->id,
            'alumno_id' => $alumno1->id,
            'estado' => 'aceptado',
        ]);

        $response = $this->actingAs($profesor)->get(route('dashboard'));

        $response->assertOk();
        $response->assertSee('Seguimiento de Prácticas por Grupo');
        $response->assertSee('1º DAW Propio');
        $response->assertDontSee('2º DAW Ajeno');

        // Métricas de alumnos
        $response->assertSee('2'); // Total alumnos
        $response->assertSee('1'); // Con oferta
    }

    public function test_coordinador_dual_sees_metrics_for_all_groups(): void
    {
        $curso = CursoAcademico::firstOrCreate(
            ['is_active' => true],
            ['nombre' => '2026-2027', 'fecha_inicio' => '2026-09-01', 'fecha_fin' => '2027-06-30']
        );
        $familia = Familia::firstOrCreate(['codigo' => 'INF'], ['nombre' => 'Informática', 'is_active' => true]);
        $ciclo = Ciclo::firstOrCreate(['codigo' => 'DAM'], ['nombre' => 'DAM', 'grado' => 'superior', 'familia_id' => $familia->id, 'is_active' => true]);
        $linea = Linea::create(['ciclo_id' => $ciclo->id, 'nombre' => 'Tarde', 'turno' => 'tarde', 'is_active' => true]);

        $grupoA = Grupo::create([
            'linea_id' => $linea->id,
            'curso_academico_id' => $curso->id,
            'numero' => 1,
            'nombre' => '1º DAM Grupo Alfa',
            'is_active' => true,
        ]);
        $grupoB = Grupo::create([
            'linea_id' => $linea->id,
            'curso_academico_id' => $curso->id,
            'numero' => 2,
            'nombre' => '2º DAM Grupo Beta',
            'is_active' => true,
        ]);

        $coord = $this->createCoordinadorDual();

        $response = $this->actingAs($coord)->get(route('dashboard'));

        $response->assertOk();
        $response->assertSee('Seguimiento de Prácticas por Grupo');
        $response->assertSee('Todos los grupos activos del centro');
        $response->assertSee('1º DAM Grupo Alfa');
        $response->assertSee('2º DAM Grupo Beta');
    }

    public function test_admin_sees_metrics_for_all_groups(): void
    {
        $curso = CursoAcademico::firstOrCreate(
            ['is_active' => true],
            ['nombre' => '2026-2027', 'fecha_inicio' => '2026-09-01', 'fecha_fin' => '2027-06-30']
        );
        $familia = Familia::firstOrCreate(['codigo' => 'INF'], ['nombre' => 'Informática', 'is_active' => true]);
        $ciclo = Ciclo::firstOrCreate(['codigo' => 'ASIR'], ['nombre' => 'ASIR', 'grado' => 'superior', 'familia_id' => $familia->id, 'is_active' => true]);
        $linea = Linea::create(['ciclo_id' => $ciclo->id, 'nombre' => 'Mañana', 'turno' => 'manana', 'is_active' => true]);

        $grupo = Grupo::create([
            'linea_id' => $linea->id,
            'curso_academico_id' => $curso->id,
            'numero' => 1,
            'nombre' => '1º ASIR Admin Check',
            'is_active' => true,
        ]);

        $admin = $this->createAdmin();

        $response = $this->actingAs($admin)->get(route('dashboard'));

        $response->assertOk();
        $response->assertSee('Seguimiento de Prácticas por Grupo');
        $response->assertSee('1º ASIR Admin Check');
    }

    public function test_metric_counts_accuracy(): void
    {
        $curso = CursoAcademico::firstOrCreate(
            ['is_active' => true],
            ['nombre' => '2026-2027', 'fecha_inicio' => '2026-09-01', 'fecha_fin' => '2027-06-30']
        );
        $familia = Familia::firstOrCreate(['codigo' => 'INF'], ['nombre' => 'Informática', 'is_active' => true]);
        $ciclo = Ciclo::firstOrCreate(['codigo' => 'DAW'], ['nombre' => 'DAW', 'grado' => 'superior', 'familia_id' => $familia->id, 'is_active' => true]);
        $linea = Linea::create(['ciclo_id' => $ciclo->id, 'nombre' => 'Mañana', 'turno' => 'manana', 'is_active' => true]);

        $profesor = $this->createProfesor();

        $grupo = Grupo::create([
            'linea_id' => $linea->id,
            'curso_academico_id' => $curso->id,
            'tutor_id' => $profesor->id,
            'numero' => 1,
            'nombre' => '2º DAW Métricas Exactas',
            'is_active' => true,
        ]);

        $alumno1 = $this->createAlumno('Alumno Uno');
        $alumno2 = $this->createAlumno('Alumno Dos');
        $alumno3 = $this->createAlumno('Alumno Tres');

        $grupo->alumnos()->attach([$alumno1->id, $alumno2->id, $alumno3->id], ['curso_academico_id' => $curso->id]);

        $empresa = Empresa::factory()->create(['is_active' => true]);
        $oferta = OfertaPractica::factory()->create([
            'empresa_id' => $empresa->id,
            'curso_academico_id' => $curso->id,
        ]);

        // Alumno 1: con oferta y con práctica
        SolicitudPractica::create([
            'oferta_id' => $oferta->id,
            'alumno_id' => $alumno1->id,
            'estado' => 'aceptado',
        ]);
        Practica::create([
            'alumno_id' => $alumno1->id,
            'oferta_id' => $oferta->id,
            'empresa_id' => $empresa->id,
            'curso_academico_id' => $curso->id,
            'fecha_inicio' => '2027-03-01',
            'fecha_fin' => '2027-06-15',
            'horas_acumuladas' => 400,
        ]);

        // Alumno 2: con oferta, sin práctica
        SolicitudPractica::create([
            'oferta_id' => $oferta->id,
            'alumno_id' => $alumno2->id,
            'estado' => 'aceptado',
        ]);

        // Alumno 3: sin oferta, sin práctica

        $response = $this->actingAs($profesor)->get(route('dashboard'));

        $response->assertOk();
        $response->assertSee('2º DAW Métricas Exactas');
        $response->assertSee('Tutoría');
        $response->assertSee('Con alguna candidatura');
        $response->assertDontSee('Con oferta asignada');

        // Total alumnos: 3
        // Con alguna candidatura / Faltan por empresa: 1 / 2 (excluye a Alumno 1 que ya tiene práctica creada)
        // Con prácticas: 1 / 3
        $stats = $response->viewData('gruposPracticasStats');
        $stat = $stats->firstWhere('grupo.id', $grupo->id);
        $this->assertNotNull($stat);
        $this->assertEquals(3, $stat['total_alumnos']);
        $this->assertEquals(1, $stat['con_candidatura']);
        $this->assertEquals(2, $stat['faltan_por_empresa']);
        $this->assertEquals(1, $stat['con_practica']);
        $response->assertSee('3');
        $response->assertSee('2');
        $response->assertSee('1');
    }

    public function test_alumno_does_not_see_grupos_metrics_block(): void
    {
        $alumno = $this->createAlumno('Alumno Simple');

        $response = $this->actingAs($alumno->user)->get(route('dashboard'));

        $response->assertOk();
        $response->assertDontSee('Seguimiento de Prácticas por Grupo');
    }

    public function test_empresa_does_not_see_grupos_metrics_block(): void
    {
        $empresaUser = User::factory()->create([
            'name' => 'Empresa User',
            'email' => 'empresa_' . uniqid() . '@test.com',
            'roles' => [User::ROLE_EMPRESA],
            'is_active' => true,
            'consent_rgpd' => true,
            'consent_rgpd_at' => now(),
        ]);

        $response = $this->actingAs($empresaUser)->get(route('dashboard'));

        $response->assertOk();
        $response->assertDontSee('Seguimiento de Prácticas por Grupo');
    }

    public function test_profesor_without_groups_sees_empty_state(): void
    {
        $profesor = $this->createProfesor();

        $response = $this->actingAs($profesor)->get(route('dashboard'));

        $response->assertOk();
        $response->assertSee('Seguimiento de Prácticas por Grupo');
        $response->assertSee('No hay grupos asignados para mostrar en este curso.');
    }

    public function test_practica_compartida_multiple_alumnos_computa_correctamente_en_metricas_dashboard(): void
    {
        $curso = CursoAcademico::firstOrCreate(
            ['is_active' => true],
            ['nombre' => '2026-2027', 'fecha_inicio' => '2026-09-01', 'fecha_fin' => '2027-06-30']
        );
        $familia = Familia::firstOrCreate(['codigo' => 'INF_MULTI'], ['nombre' => 'Informática Multi', 'is_active' => true]);
        $ciclo = Ciclo::firstOrCreate(['codigo' => 'DAW_M'], ['nombre' => 'DAW Multi', 'grado' => 'superior', 'familia_id' => $familia->id, 'is_active' => true]);
        $linea = Linea::create(['ciclo_id' => $ciclo->id, 'nombre' => 'Tarde Multi', 'turno' => 'tarde', 'is_active' => true]);

        $admin = $this->createAdmin();

        $grupo1 = Grupo::create([
            'linea_id' => $linea->id,
            'curso_academico_id' => $curso->id,
            'numero' => 2,
            'nombre' => '2º DAW Tarde Caso Multi',
            'is_active' => true,
        ]);

        $grupo2 = Grupo::create([
            'linea_id' => $linea->id,
            'curso_academico_id' => $curso->id,
            'numero' => 2,
            'nombre' => '2º DAM Mañana Caso Multi',
            'is_active' => true,
        ]);

        $alumno1 = $this->createAlumno('Hugo Barcelo Test');
        $alumno2 = $this->createAlumno('Sergio Cortes Test');

        $grupo1->alumnos()->attach($alumno1->id, ['curso_academico_id' => $curso->id]);
        $grupo2->alumnos()->attach($alumno2->id, ['curso_academico_id' => $curso->id]);

        $empresa = Empresa::factory()->create(['is_active' => true]);

        // Práctica compartida donde alumno_id directo es alumno2 (de grupo2),
        // pero alumno1 (de grupo1) está asignado en la tabla pivote alumno_practica
        $practica = Practica::create([
            'alumno_id' => $alumno2->id,
            'empresa_id' => $empresa->id,
            'curso_academico_id' => $curso->id,
            'fecha_inicio' => '2027-03-01',
            'fecha_fin' => '2027-06-15',
            'horas_acumuladas' => 400,
        ]);
        $practica->alumnos()->sync([$alumno1->id, $alumno2->id]);

        $response = $this->actingAs($admin)->get(route('dashboard'));

        $response->assertOk();
        $response->assertSee('2º DAW Tarde Caso Multi');
        $response->assertSee('2º DAM Mañana Caso Multi');

        // Verificar a través de los datos pasados a la vista que ambos grupos tienen con_practica = 1
        $stats = $response->viewData('gruposPracticasStats');
        $statGrupo1 = $stats->firstWhere('grupo.id', $grupo1->id);
        $statGrupo2 = $stats->firstWhere('grupo.id', $grupo2->id);

        $this->assertNotNull($statGrupo1);
        $this->assertEquals(1, $statGrupo1['total_alumnos']);
        $this->assertEquals(1, $statGrupo1['con_practica'], 'El grupo 1 (alumno en tabla pivote) debe tener 1 con práctica creada');

        $this->assertNotNull($statGrupo2);
        $this->assertEquals(1, $statGrupo2['total_alumnos']);
        $this->assertEquals(1, $statGrupo2['con_practica'], 'El grupo 2 (alumno en alumno_id directo y pivote) debe tener 1 con práctica creada');
    }

    public function test_con_alguna_candidatura_excluye_alumnos_con_practica_y_no_elegibles_en_grupo(): void
    {
        $curso = CursoAcademico::firstOrCreate(
            ['is_active' => true],
            ['nombre' => '2026-2027', 'fecha_inicio' => '2026-09-01', 'fecha_fin' => '2027-06-30']
        );
        $familia = Familia::firstOrCreate(['codigo' => 'INF_CAND'], ['nombre' => 'Informática Cand', 'is_active' => true]);
        $ciclo = Ciclo::firstOrCreate(['codigo' => 'DAW_CAND'], ['nombre' => 'DAW Cand', 'grado' => 'superior', 'familia_id' => $familia->id, 'is_active' => true]);
        $linea = Linea::create(['ciclo_id' => $ciclo->id, 'nombre' => 'Mañana Cand', 'turno' => 'manana', 'is_active' => true]);

        $admin = $this->createAdmin();

        $grupo = Grupo::create([
            'linea_id' => $linea->id,
            'curso_academico_id' => $curso->id,
            'numero' => 2,
            'nombre' => '2º DAW Candidaturas',
            'is_active' => true,
        ]);

        // A: con candidatura + práctica creada -> NO entra en con_candidatura NI en faltan_por_empresa
        $alumnoConPractica = $this->createAlumno('Alumno Con Practica');
        // B: marcado no_hace_practicas_este_ano -> NO entra en con_candidatura NI en faltan_por_empresa
        $alumnoNoHace = $this->createAlumno('Alumno No Hace');
        $alumnoNoHace->update(['no_hace_practicas_este_ano' => true]);
        // C: repitiendo_modulos_primero -> NO entra en faltan_por_empresa
        $alumnoRepite = $this->createAlumno('Alumno Repite');
        $alumnoRepite->update(['repitiendo_modulos_primero' => true]);
        // D: elegible, sin práctica, solicitud pendiente sin asignar por profesor -> NO entra en con_candidatura, SI entra en faltan_por_empresa
        $alumnoPendiente = $this->createAlumno('Alumno Solicitud Pendiente');
        // E: elegible, sin práctica, candidatura aceptada en oferta abierta -> SI entra en ambos
        $alumnoAceptado = $this->createAlumno('Alumno Candidatura Aceptada');
        // F: elegible, sin práctica, solo oferta cerrada -> NO entra en con_candidatura, SI entra en faltan_por_empresa
        $alumnoSoloCerrada = $this->createAlumno('Alumno Solo Cerrada');

        $grupo->alumnos()->attach([
            $alumnoConPractica->id,
            $alumnoNoHace->id,
            $alumnoRepite->id,
            $alumnoPendiente->id,
            $alumnoAceptado->id,
            $alumnoSoloCerrada->id,
        ], ['curso_academico_id' => $curso->id]);

        $empresa = Empresa::factory()->create(['is_active' => true]);
        $ofertaAbierta = OfertaPractica::factory()->create([
            'empresa_id' => $empresa->id,
            'curso_academico_id' => $curso->id,
            'estado' => OfertaPractica::ESTADO_ABIERTA,
        ]);
        $ofertaCerrada = OfertaPractica::factory()->create([
            'empresa_id' => $empresa->id,
            'curso_academico_id' => $curso->id,
            'estado' => OfertaPractica::ESTADO_CERRADA,
        ]);

        SolicitudPractica::create(['oferta_id' => $ofertaAbierta->id, 'alumno_id' => $alumnoConPractica->id, 'estado' => 'aceptado']);
        Practica::create([
            'alumno_id' => $alumnoConPractica->id,
            'oferta_id' => $ofertaAbierta->id,
            'empresa_id' => $empresa->id,
            'curso_academico_id' => $curso->id,
            'fecha_inicio' => '2027-03-01',
            'fecha_fin' => '2027-06-15',
            'horas_acumuladas' => 400,
        ]);

        SolicitudPractica::create(['oferta_id' => $ofertaAbierta->id, 'alumno_id' => $alumnoNoHace->id, 'estado' => 'aceptado']);
        SolicitudPractica::create(['oferta_id' => $ofertaAbierta->id, 'alumno_id' => $alumnoPendiente->id, 'estado' => 'pendiente']);
        SolicitudPractica::create(['oferta_id' => $ofertaAbierta->id, 'alumno_id' => $alumnoAceptado->id, 'estado' => 'aceptado']);
        SolicitudPractica::create(['oferta_id' => $ofertaCerrada->id, 'alumno_id' => $alumnoSoloCerrada->id, 'estado' => 'aceptado']);

        $response = $this->actingAs($admin)->get(route('dashboard'));
        $response->assertOk();
        $response->assertSee('Alumnos que hacen prácticas');
        $response->assertSee('Con alguna candidatura');
        $response->assertSee('Prácticas confirmadas');
        $response->assertDontSee('Con prácticas creadas');

        $stat = $response->viewData('gruposPracticasStats')->firstWhere('grupo.id', $grupo->id);
        $this->assertNotNull($stat);
        $this->assertEquals(6, $stat['total_alumnos']);
        $this->assertEquals(4, $stat['total_elegibles'], 'Excluye a los 2 no elegibles (B y C)');
        $this->assertEquals(1, $stat['con_practica']);
        $this->assertEquals(3, $stat['faltan_por_empresa'], 'Solo D, E y F faltan por tener empresa en este grupo');
        $this->assertEquals(1, $stat['con_candidatura'], 'Solo E tiene candidatura aceptada sin práctica (pendiente no computa)');
    }

    public function test_alumno_en_primero_y_segundo_solo_computa_en_pendientes_de_segundo(): void
    {
        $curso = CursoAcademico::firstOrCreate(
            ['is_active' => true],
            ['nombre' => '2026-2027', 'fecha_inicio' => '2026-09-01', 'fecha_fin' => '2027-06-30']
        );
        $familia = Familia::firstOrCreate(['codigo' => 'INF_12'], ['nombre' => 'Informática 12', 'is_active' => true]);
        $ciclo = Ciclo::firstOrCreate(['codigo' => 'DAW_12'], ['nombre' => 'DAW 12', 'grado' => 'superior', 'familia_id' => $familia->id, 'is_active' => true]);
        $linea = Linea::create(['ciclo_id' => $ciclo->id, 'nombre' => 'Mañana 12', 'turno' => 'manana', 'is_active' => true]);

        $admin = $this->createAdmin();

        $grupoPrimero = Grupo::create([
            'linea_id' => $linea->id,
            'curso_academico_id' => $curso->id,
            'numero' => 1,
            'nombre' => '1º DAW Mixto',
            'is_active' => true,
        ]);
        $grupoSegundo = Grupo::create([
            'linea_id' => $linea->id,
            'curso_academico_id' => $curso->id,
            'numero' => 2,
            'nombre' => '2º DAW Mixto',
            'is_active' => true,
        ]);

        $alumnoMixto = $this->createAlumno('Alumno Mixto Primero Segundo');
        $grupoPrimero->alumnos()->attach($alumnoMixto->id, ['curso_academico_id' => $curso->id]);
        $grupoSegundo->alumnos()->attach($alumnoMixto->id, ['curso_academico_id' => $curso->id]);

        $empresa = Empresa::factory()->create(['is_active' => true]);
        $oferta = OfertaPractica::factory()->create([
            'empresa_id' => $empresa->id,
            'curso_academico_id' => $curso->id,
            'estado' => OfertaPractica::ESTADO_ABIERTA,
        ]);
        SolicitudPractica::create(['oferta_id' => $oferta->id, 'alumno_id' => $alumnoMixto->id, 'estado' => 'aceptado']);

        $response = $this->actingAs($admin)->get(route('dashboard'));
        $response->assertOk();

        $stats = $response->viewData('gruposPracticasStats');
        $statPrimero = $stats->firstWhere('grupo.id', $grupoPrimero->id);
        $statSegundo = $stats->firstWhere('grupo.id', $grupoSegundo->id);

        $this->assertNotNull($statPrimero);
        $this->assertEquals(1, $statPrimero['total_alumnos']);
        $this->assertEquals(0, $statPrimero['total_elegibles'], 'En 1º no computa como alumno que deba hacer prácticas en ese grupo si también está en 2º');
        $this->assertEquals(0, $statPrimero['faltan_por_empresa'], 'En 1º no computa como pendiente de empresa si también está en 2º');
        $this->assertEquals(0, $statPrimero['con_candidatura']);

        $this->assertNotNull($statSegundo);
        $this->assertEquals(1, $statSegundo['total_alumnos']);
        $this->assertEquals(1, $statSegundo['total_elegibles']);
        $this->assertEquals(1, $statSegundo['faltan_por_empresa']);
        $this->assertEquals(1, $statSegundo['con_candidatura']);
    }
}
