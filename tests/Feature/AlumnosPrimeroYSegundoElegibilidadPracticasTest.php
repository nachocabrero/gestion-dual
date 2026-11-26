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
use App\Models\Profesor;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AlumnosPrimeroYSegundoElegibilidadPracticasTest extends TestCase
{
    use RefreshDatabase;

    private function createAcademicEnvironment(): array
    {
        $curso = CursoAcademico::create([
            'nombre' => '2026/2027',
            'fecha_inicio' => '2026-09-15',
            'fecha_fin' => '2027-06-25',
            'is_active' => true,
        ]);

        $familia = Familia::create([
            'nombre' => 'Informática Test ' . uniqid(),
            'codigo' => 'IFC' . rand(100, 999),
            'is_active' => true,
        ]);

        $cicloDaw = Ciclo::create([
            'familia_id' => $familia->id,
            'nombre' => 'Desarrollo de Aplicaciones Web',
            'codigo' => 'DAW' . rand(100, 999),
            'grado' => 'superior',
            'duracion_anos' => 2,
            'is_active' => true,
        ]);

        $cicloDam = Ciclo::create([
            'familia_id' => $familia->id,
            'nombre' => 'Desarrollo de Aplicaciones Multiplataforma',
            'codigo' => 'DAM' . rand(100, 999),
            'grado' => 'superior',
            'duracion_anos' => 2,
            'is_active' => true,
        ]);

        $lineaDaw = Linea::create([
            'ciclo_id' => $cicloDaw->id,
            'nombre' => 'DAW Mañana',
            'turno' => 'manana',
            'is_active' => true,
        ]);

        $lineaDam = Linea::create([
            'ciclo_id' => $cicloDam->id,
            'nombre' => 'DAM Tarde',
            'turno' => 'tarde',
            'is_active' => true,
        ]);

        $grupo1Daw = Grupo::create([
            'linea_id' => $lineaDaw->id,
            'curso_academico_id' => $curso->id,
            'numero' => 1,
            'nombre' => '1º DAW Mañana Test',
            'is_active' => true,
        ]);

        $grupo2Daw = Grupo::create([
            'linea_id' => $lineaDaw->id,
            'curso_academico_id' => $curso->id,
            'numero' => 2,
            'nombre' => '2º DAW Mañana Test',
            'is_active' => true,
        ]);

        $grupo2Dam = Grupo::create([
            'linea_id' => $lineaDam->id,
            'curso_academico_id' => $curso->id,
            'numero' => 2,
            'nombre' => '2º DAM Tarde Test',
            'is_active' => true,
        ]);

        // Alumno 1: Matriculado en 1º DAW y en 2º DAW (mismo ciclo)
        $userAlumnoMixto = User::factory()->create(['name' => 'Adrián Mixto DAW', 'roles' => [User::ROLE_ALUMNO], 'is_active' => true]);
        $alumnoMixto = Alumno::create(['user_id' => $userAlumnoMixto->id]);
        $alumnoMixto->grupos()->attach([
            $grupo1Daw->id => ['curso_academico_id' => $curso->id],
            $grupo2Daw->id => ['curso_academico_id' => $curso->id],
        ]);

        // Alumno 2: Matriculado sólo en 1º DAW
        $userAlumnoSoloPrimero = User::factory()->create(['name' => 'Beatriz Solo Primero', 'roles' => [User::ROLE_ALUMNO], 'is_active' => true]);
        $alumnoSoloPrimero = Alumno::create(['user_id' => $userAlumnoSoloPrimero->id]);
        $alumnoSoloPrimero->grupos()->attach($grupo1Daw->id, ['curso_academico_id' => $curso->id]);

        // Alumno 3: Matriculado en 1º DAW y en 2º DAM (ciclos diferentes)
        $userAlumnoCiclosDiferentes = User::factory()->create(['name' => 'Carlos Ciclos Dif', 'roles' => [User::ROLE_ALUMNO], 'is_active' => true]);
        $alumnoCiclosDiferentes = Alumno::create(['user_id' => $userAlumnoCiclosDiferentes->id]);
        $alumnoCiclosDiferentes->grupos()->attach([
            $grupo1Daw->id => ['curso_academico_id' => $curso->id],
            $grupo2Dam->id => ['curso_academico_id' => $curso->id],
        ]);

        $empresa = Empresa::create([
            'nombre' => 'Empresa Test ' . uniqid(),
            'cif' => 'B' . rand(10000000, 99999999),
            'email' => 'empresa_' . uniqid() . '@test.com',
            'is_active' => true,
        ]);

        $userProfesor = User::factory()->create([
            'name' => 'Profesor Tutor Test',
            'roles' => [User::ROLE_PROFESOR],
            'is_active' => true,
        ]);
        $profesor = Profesor::create([
            'user_id' => $userProfesor->id,
            'familia_id' => $familia->id,
            'especialidad' => 'Informática',
            'es_tutor' => true,
        ]);
        $grupo1Daw->update(['tutor_id' => $userProfesor->id]);
        $grupo2Daw->update(['tutor_id' => $userProfesor->id]);

        $userAdmin = User::factory()->create(['name' => 'Admin Test', 'roles' => [User::ROLE_ADMIN], 'is_active' => true]);

        return compact(
            'curso', 'familia', 'cicloDaw', 'cicloDam', 'lineaDaw', 'lineaDam',
            'grupo1Daw', 'grupo2Daw', 'grupo2Dam',
            'alumnoMixto', 'userAlumnoMixto',
            'alumnoSoloPrimero', 'userAlumnoSoloPrimero',
            'alumnoCiclosDiferentes', 'userAlumnoCiclosDiferentes',
            'empresa', 'profesor', 'userProfesor', 'userAdmin'
        );
    }

    public function test_metodos_modelo_alumno_identifican_alumnos_en_primero_y_segundo_de_un_ciclo()
    {
        $env = $this->createAcademicEnvironment();

        // Alumno Mixto está en 1º y 2º de DAW
        $this->assertTrue($env['alumnoMixto']->estaEnPrimeroYSegundoDeCiclo());
        $this->assertTrue($env['alumnoMixto']->estaEnPrimeroYSegundoDeCiclo($env['cicloDaw']->id));
        $this->assertFalse($env['alumnoMixto']->estaEnPrimeroYSegundoDeCiclo($env['cicloDam']->id));

        // Sus grupos elegibles para prácticas excluyen el de 1º DAW y sólo incluyen 2º DAW
        $gruposElegibles = $env['alumnoMixto']->gruposElegiblesPracticas();
        $this->assertCount(1, $gruposElegibles);
        $this->assertEquals($env['grupo2Daw']->id, $gruposElegibles->first()->id);

        // Elegibilidad por grupo
        $this->assertFalse($env['alumnoMixto']->esElegibleEnGrupo($env['grupo1Daw']));
        $this->assertTrue($env['alumnoMixto']->esElegibleEnGrupo($env['grupo2Daw']));

        // Alumno Solo Primero no está en 1º y 2º
        $this->assertFalse($env['alumnoSoloPrimero']->estaEnPrimeroYSegundoDeCiclo());
        $this->assertTrue($env['alumnoSoloPrimero']->esElegibleEnGrupo($env['grupo1Daw']));

        // Alumno en ciclos diferentes no está en 1º y 2º del MISMO ciclo
        $this->assertFalse($env['alumnoCiclosDiferentes']->estaEnPrimeroYSegundoDeCiclo($env['cicloDaw']->id));
        $this->assertFalse($env['alumnoCiclosDiferentes']->estaEnPrimeroYSegundoDeCiclo($env['cicloDam']->id));
        $this->assertTrue($env['alumnoCiclosDiferentes']->esElegibleEnGrupo($env['grupo1Daw']));
        $this->assertTrue($env['alumnoCiclosDiferentes']->esElegibleEnGrupo($env['grupo2Dam']));
    }

    public function test_oferta_identifica_si_va_dirigida_solo_a_primero_curso()
    {
        $env = $this->createAcademicEnvironment();

        // Oferta dirigida solo a 1º DAW
        $ofertaPrimero = OfertaPractica::create([
            'empresa_id' => $env['empresa']->id,
            'curso_academico_id' => $env['curso']->id,
            'titulo' => 'Prácticas Dual 1º DAW',
            'especialidad_requerida' => 'Informática',
            'num_alumnos' => 2,
            'estado' => 'activa',
            'is_active' => true,
        ]);
        $ofertaPrimero->grupos()->attach($env['grupo1Daw']->id);

        $this->assertTrue($ofertaPrimero->esSoloParaPrimero());
        $this->assertFalse($env['alumnoMixto']->esElegibleParaOferta($ofertaPrimero));
        $this->assertTrue($env['alumnoSoloPrimero']->esElegibleParaOferta($ofertaPrimero));

        // Oferta dirigida a 1º y 2º DAW
        $ofertaMixta = OfertaPractica::create([
            'empresa_id' => $env['empresa']->id,
            'curso_academico_id' => $env['curso']->id,
            'titulo' => 'Prácticas Dual 1º y 2º DAW',
            'especialidad_requerida' => 'Informática',
            'num_alumnos' => 4,
            'estado' => 'activa',
            'is_active' => true,
        ]);
        $ofertaMixta->grupos()->attach([$env['grupo1Daw']->id, $env['grupo2Daw']->id]);

        $this->assertFalse($ofertaMixta->esSoloParaPrimero());
        $this->assertTrue($env['alumnoMixto']->esElegibleParaOferta($ofertaMixta));
        $this->assertTrue($env['alumnoSoloPrimero']->esElegibleParaOferta($ofertaMixta));
    }

    public function test_formulario_enviar_oferta_excluye_alumnos_mixtos_en_ofertas_solo_de_primero()
    {
        $env = $this->createAcademicEnvironment();

        $ofertaPrimero = OfertaPractica::create([
            'empresa_id' => $env['empresa']->id,
            'curso_academico_id' => $env['curso']->id,
            'titulo' => 'Oferta Exclusiva 1º',
            'especialidad_requerida' => 'Informática',
            'num_alumnos' => 2,
            'estado' => 'activa',
            'is_active' => true,
        ]);
        $ofertaPrimero->grupos()->attach($env['grupo1Daw']->id);

        $response = $this->actingAs($env['userAdmin'])->get(route('ofertas.enviar-form', $ofertaPrimero));
        $response->assertOk();

        // Comprobamos en los datos de la vista que el alumno mixto no figura
        $gruposView = $response->viewData('grupos');
        $alumnosIds = collect($gruposView)->flatMap(fn($g) => collect($g['alumnos'])->pluck('id'))->all();

        $this->assertContains($env['alumnoSoloPrimero']->id, $alumnosIds, 'El alumno de primero debe figurar como elegible');
        $this->assertNotContains($env['alumnoMixto']->id, $alumnosIds, 'El alumno mixto no debe figurar en ofertas dirigidas solo a 1º');
    }

    public function test_formulario_enviar_oferta_incluye_alumnos_mixtos_solo_en_grupo_segundo_cuando_hay_ambos_grupos()
    {
        $env = $this->createAcademicEnvironment();

        $ofertaMixta = OfertaPractica::create([
            'empresa_id' => $env['empresa']->id,
            'curso_academico_id' => $env['curso']->id,
            'titulo' => 'Oferta 1º y 2º',
            'especialidad_requerida' => 'Informática',
            'num_alumnos' => 4,
            'estado' => 'activa',
            'is_active' => true,
        ]);
        $ofertaMixta->grupos()->attach([$env['grupo1Daw']->id, $env['grupo2Daw']->id]);

        $response = $this->actingAs($env['userAdmin'])->get(route('ofertas.enviar-form', $ofertaMixta));
        $response->assertOk();

        // Comprobamos en los datos de la vista que Adrián está en el grupo de 2º y NO en el de 1º
        $gruposView = $response->viewData('grupos');
        $grupo1Data = collect($gruposView)->firstWhere('id', $env['grupo1Daw']->id);
        $grupo2Data = collect($gruposView)->firstWhere('id', $env['grupo2Daw']->id);

        $alumnosGrupo1Ids = collect($grupo1Data['alumnos'])->pluck('id')->all();
        $alumnosGrupo2Ids = collect($grupo2Data['alumnos'])->pluck('id')->all();

        $this->assertNotContains($env['alumnoMixto']->id, $alumnosGrupo1Ids, 'El alumno mixto no debe figurar en el grupo de 1º');
        $this->assertContains($env['alumnoMixto']->id, $alumnosGrupo2Ids, 'El alumno mixto debe figurar en el grupo de 2º');
        $this->assertContains($env['alumnoSoloPrimero']->id, $alumnosGrupo1Ids);
    }

    public function test_alumno_mixto_no_ve_ni_puede_postularse_a_ofertas_dirigidas_solo_a_primero()
    {
        $env = $this->createAcademicEnvironment();

        // Empresa específica para esta oferta para buscarla en el index
        $empresaSolo1 = Empresa::create([
            'nombre' => 'Empresa Solo Primero S.L.',
            'cif' => 'B' . rand(10000000, 99999999),
            'email' => 'soloprimero_' . uniqid() . '@test.com',
            'is_active' => true,
        ]);

        $ofertaPrimero = OfertaPractica::create([
            'empresa_id' => $empresaSolo1->id,
            'curso_academico_id' => $env['curso']->id,
            'titulo' => 'Oferta Solo 1º DAW Secreta',
            'especialidad_requerida' => 'Informática',
            'num_alumnos' => 2,
            'estado' => 'activa',
            'is_active' => true,
        ]);
        $ofertaPrimero->grupos()->attach($env['grupo1Daw']->id);

        // Alumno Mixto consulta el listado de ofertas: no debe ver la de 1º
        $response = $this->actingAs($env['userAlumnoMixto'])->get(route('ofertas.index'));
        $response->assertOk();
        $response->assertDontSee('Empresa Solo Primero S.L.');

        // Alumno Solo Primero sí debe verla
        $responseSolo1 = $this->actingAs($env['userAlumnoSoloPrimero'])->get(route('ofertas.index'));
        $responseSolo1->assertOk();
        $responseSolo1->assertSee('Empresa Solo Primero S.L.');

        // Alumno Mixto intenta acceder al show de la oferta: debe dar 403
        $responseShow = $this->actingAs($env['userAlumnoMixto'])->get(route('ofertas.show', $ofertaPrimero));
        $responseShow->assertStatus(403);

        // Alumno Mixto intenta postularse a la oferta: debe ser rechazado
        $responsePostular = $this->actingAs($env['userAlumnoMixto'])->post(route('ofertas.postularse', $ofertaPrimero));
        $responsePostular->assertSessionHasErrors();
    }

    public function test_seguimiento_practicas_por_grupo_excluye_alumnos_mixtos_de_grupo_de_primero()
    {
        $env = $this->createAcademicEnvironment();

        // Consultamos la vista de prácticas del grupo de 1º DAW
        $response1 = $this->actingAs($env['userAdmin'])->get(route('practicas.grupos.show', $env['grupo1Daw']));
        $response1->assertOk();

        // En 1º DAW sólo debe salir Beatriz, Adrián no debe salir en alumnos sin práctica
        $response1->assertSee('Beatriz Solo Primero');
        $response1->assertDontSee('Adrián Mixto DAW');

        // Consultamos la vista de prácticas del grupo de 2º DAW
        $response2 = $this->actingAs($env['userAdmin'])->get(route('practicas.grupos.show', $env['grupo2Daw']));
        $response2->assertOk();

        // En 2º DAW sí debe salir Adrián Mixto
        $response2->assertSee('Adrián Mixto DAW');
        $response2->assertDontSee('Beatriz Solo Primero');
    }
}
