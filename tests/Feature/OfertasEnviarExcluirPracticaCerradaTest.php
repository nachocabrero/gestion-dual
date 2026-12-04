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

class OfertasEnviarExcluirPracticaCerradaTest extends TestCase
{
    use RefreshDatabase;

    private function createSetup(): array
    {
        $cursoAnterior = CursoAcademico::create([
            'nombre' => '2025/2026',
            'fecha_inicio' => now()->subYears(2)->startOfYear(),
            'fecha_fin' => now()->subYear()->endOfYear(),
            'is_active' => false,
        ]);

        $cursoActual = CursoAcademico::create([
            'nombre' => '2026/2027',
            'fecha_inicio' => now()->startOfYear(),
            'fecha_fin' => now()->endOfYear(),
            'is_active' => true,
        ]);

        $familia = Familia::firstOrCreate(['codigo' => 'IFC'], [
            'nombre' => 'Informática y Comunicaciones',
        ]);

        $ciclo = Ciclo::firstOrCreate(['codigo' => 'DAW'], [
            'nombre' => 'Desarrollo de Aplicaciones Web',
            'familia_id' => $familia->id,
            'grado' => 'superior',
            'duracion_anos' => 2,
        ]);

        $linea = Linea::create([
            'nombre' => 'DAW - Tarde',
            'ciclo_id' => $ciclo->id,
            'turno' => 'tarde',
        ]);

        $grupo = Grupo::create([
            'nombre' => '2º DAW Tarde',
            'numero' => 2,
            'linea_id' => $linea->id,
            'curso_academico_id' => $cursoActual->id,
            'is_active' => true,
        ]);

        $profUser = User::factory()->create([
            'name' => 'Profesor Tutor',
            'roles' => [User::ROLE_PROFESOR],
            'is_active' => true,
            'consent_rgpd' => true,
            'consent_rgpd_at' => now(),
        ]);
        $profesor = Profesor::factory()->create(['user_id' => $profUser->id]);

        $admin = User::factory()->create([
            'name' => 'Admin Dual',
            'roles' => [User::ROLE_ADMIN],
            'is_active' => true,
            'consent_rgpd' => true,
            'consent_rgpd_at' => now(),
        ]);

        $empresa1 = Empresa::factory()->create(['nombre' => 'Empresa Cerrada SL', 'admite_alumnos_curso_actual' => true]);
        $empresa2 = Empresa::factory()->create(['nombre' => 'Empresa Nueva SL', 'admite_alumnos_curso_actual' => true]);

        return compact('cursoAnterior', 'cursoActual', 'grupo', 'profUser', 'profesor', 'admin', 'empresa1', 'empresa2');
    }

    private function createAlumnoEnGrupo(string $name, Grupo $grupo, CursoAcademico $curso): Alumno
    {
        $user = User::factory()->create([
            'name' => $name,
            'roles' => [User::ROLE_ALUMNO],
            'is_active' => true,
            'registration_status' => User::STATUS_APPROVED,
            'consent_rgpd' => true,
            'consent_rgpd_at' => now(),
        ]);

        $alumno = Alumno::factory()->create([
            'user_id' => $user->id,
            'no_hace_practicas_este_ano' => false,
            'repitiendo_modulos_primero' => false,
        ]);

        $alumno->grupos()->attach($grupo->id, ['curso_academico_id' => $curso->id]);

        return $alumno;
    }

    public function test_listado_por_grupos_excluye_alumnos_en_practica_cerrada_directa_o_compartida_del_curso_actual(): void
    {
        $env = $this->createSetup();

        $alumnoDirecto = $this->createAlumnoEnGrupo('Alumno Con Practica Directa', $env['grupo'], $env['cursoActual']);
        $alumnoCompartido = $this->createAlumnoEnGrupo('Alumno Con Practica Compartida', $env['grupo'], $env['cursoActual']);
        $alumnoDisponible = $this->createAlumnoEnGrupo('Alumno Sin Practica Disponible', $env['grupo'], $env['cursoActual']);

        // Oferta 1 ya formalizada y cerrada con práctica compartida (alumnoDirecto como titular y alumnoCompartido en alumno_practica)
        $ofertaCerrada = OfertaPractica::factory()->create([
            'empresa_id' => $env['empresa1']->id,
            'creador_id' => $env['profUser']->id,
            'curso_academico_id' => $env['cursoActual']->id,
            'estado' => 'cerrada',
        ]);

        $practica = Practica::create([
            'alumno_id' => $alumnoDirecto->id,
            'oferta_id' => $ofertaCerrada->id,
            'empresa_id' => $env['empresa1']->id,
            'tutor_docente_id' => $env['profesor']->id,
            'curso_academico_id' => $env['cursoActual']->id,
            'fecha_inicio' => now()->toDateString(),
            'fecha_fin' => now()->addMonths(3)->toDateString(),
            'horas_acumuladas' => 0,
            'convenio_firmado' => false,
        ]);
        $practica->alumnos()->sync([$alumnoDirecto->id, $alumnoCompartido->id]);

        // Oferta 2 abierta para asignar alumnado
        $ofertaNueva = OfertaPractica::factory()->create([
            'empresa_id' => $env['empresa2']->id,
            'creador_id' => $env['profUser']->id,
            'curso_academico_id' => $env['cursoActual']->id,
            'estado' => 'abierta',
        ]);
        $ofertaNueva->grupos()->attach($env['grupo']->id);

        $response = $this->actingAs($env['admin'])->get(route('ofertas.enviar-form', $ofertaNueva));

        $response->assertOk();
        $response->assertSee('Alumno Sin Practica Disponible');
        $response->assertDontSee('Alumno Con Practica Directa');
        $response->assertDontSee('Alumno Con Practica Compartida');

        // Verificar métodos de modelo
        $this->assertTrue($alumnoDirecto->tienePracticaEnCurso($env['cursoActual']->id));
        $this->assertTrue($alumnoCompartido->tienePracticaEnCurso($env['cursoActual']->id));
        $this->assertFalse($alumnoDisponible->tienePracticaEnCurso($env['cursoActual']->id));
    }

    public function test_alumnos_con_practica_en_curso_anterior_o_en_oferta_abierta_siguen_apareciendo(): void
    {
        $env = $this->createSetup();

        $alumnoCursoAnterior = $this->createAlumnoEnGrupo('Alumno Practica Curso Pasado', $env['grupo'], $env['cursoActual']);
        $alumnoSoloCandidato = $this->createAlumnoEnGrupo('Alumno Solo Candidato Oferta', $env['grupo'], $env['cursoActual']);

        // Práctica perteneciente al curso anterior (2025/2026)
        $practicaPasada = Practica::create([
            'alumno_id' => $alumnoCursoAnterior->id,
            'empresa_id' => $env['empresa1']->id,
            'tutor_docente_id' => $env['profesor']->id,
            'curso_academico_id' => $env['cursoAnterior']->id,
            'fecha_inicio' => now()->subYear()->toDateString(),
            'fecha_fin' => now()->subMonths(9)->toDateString(),
            'horas_acumuladas' => 300,
            'convenio_firmado' => true,
        ]);
        $practicaPasada->alumnos()->sync([$alumnoCursoAnterior->id]);

        // Oferta solicitada (no cerrada / no formalizada aún) donde participa alumnoSoloCandidato
        $otraOfertaAbierta = OfertaPractica::factory()->create([
            'empresa_id' => $env['empresa1']->id,
            'creador_id' => $env['profUser']->id,
            'curso_academico_id' => $env['cursoActual']->id,
            'estado' => 'solicitada',
        ]);
        SolicitudPractica::create([
            'oferta_id' => $otraOfertaAbierta->id,
            'alumno_id' => $alumnoSoloCandidato->id,
            'estado' => 'aceptado',
        ]);

        // Oferta destino en el curso actual
        $ofertaDestino = OfertaPractica::factory()->create([
            'empresa_id' => $env['empresa2']->id,
            'creador_id' => $env['profUser']->id,
            'curso_academico_id' => $env['cursoActual']->id,
            'estado' => 'abierta',
        ]);
        $ofertaDestino->grupos()->attach($env['grupo']->id);

        $response = $this->actingAs($env['admin'])->get(route('ofertas.enviar-form', $ofertaDestino));

        $response->assertOk();
        $response->assertSee('Alumno Practica Curso Pasado');
        $response->assertSee('Alumno Solo Candidato Oferta');
    }

    public function test_enviar_a_alumnos_rechaza_asignar_alumno_que_ya_tiene_practica_cerrada_en_curso_actual(): void
    {
        $env = $this->createSetup();

        $alumnoConPractica = $this->createAlumnoEnGrupo('Alumno Ya Colocado', $env['grupo'], $env['cursoActual']);
        $alumnoLibre = $this->createAlumnoEnGrupo('Alumno Libre Elegible', $env['grupo'], $env['cursoActual']);

        $practica = Practica::create([
            'alumno_id' => $alumnoConPractica->id,
            'empresa_id' => $env['empresa1']->id,
            'tutor_docente_id' => $env['profesor']->id,
            'curso_academico_id' => $env['cursoActual']->id,
            'fecha_inicio' => now()->toDateString(),
            'fecha_fin' => now()->addMonths(3)->toDateString(),
            'horas_acumuladas' => 0,
            'convenio_firmado' => false,
        ]);
        $practica->alumnos()->sync([$alumnoConPractica->id]);

        $ofertaNueva = OfertaPractica::factory()->create([
            'empresa_id' => $env['empresa2']->id,
            'creador_id' => $env['profUser']->id,
            'curso_academico_id' => $env['cursoActual']->id,
            'estado' => 'abierta',
        ]);
        $ofertaNueva->grupos()->attach($env['grupo']->id);

        // Intento de asignar solo al alumno que ya tiene práctica en curso
        $resSoloOcupado = $this->actingAs($env['admin'])->post(route('ofertas.enviar', $ofertaNueva), [
            'alumno_ids' => [$alumnoConPractica->id],
        ]);
        $resSoloOcupado->assertSessionHasErrors('alumno_ids');
        $this->assertDatabaseMissing('solicitudes_practicas', [
            'oferta_id' => $ofertaNueva->id,
            'alumno_id' => $alumnoConPractica->id,
        ]);

        // Intento mixto: solo debe asignarse el alumno libre
        $resMixto = $this->actingAs($env['admin'])->post(route('ofertas.enviar', $ofertaNueva), [
            'alumno_ids' => [$alumnoConPractica->id, $alumnoLibre->id],
        ]);
        $resMixto->assertRedirect();
        $this->assertDatabaseHas('solicitudes_practicas', [
            'oferta_id' => $ofertaNueva->id,
            'alumno_id' => $alumnoLibre->id,
            'estado' => 'aceptado',
        ]);
        $this->assertDatabaseMissing('solicitudes_practicas', [
            'oferta_id' => $ofertaNueva->id,
            'alumno_id' => $alumnoConPractica->id,
        ]);
    }
}
