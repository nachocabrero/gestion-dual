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

class FormalizarOfertaAPracticasTest extends TestCase
{
    use RefreshDatabase;

    private function createAcademicStructure(): array
    {
        $curso = CursoAcademico::create([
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
            'nombre' => 'DAW - Mañana',
            'ciclo_id' => $ciclo->id,
            'turno' => 'manana',
        ]);

        $grupo = Grupo::create([
            'nombre' => '2º DAW - Mañana',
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

        $alumno = Alumno::factory()->create([
            'user_id' => $user->id,
            'no_hace_practicas_este_ano' => false,
            'sin_practicas_primero' => false,
            'repitiendo_modulos_primero' => false,
        ]);

        $alumno->grupos()->attach($grupo->id, ['curso_academico_id' => $curso->id]);

        return $alumno;
    }

    public function test_codigo_convenio_generation_matches_required_format(): void
    {
        $struct = $this->createAcademicStructure();
        $empresa = Empresa::factory()->create(['nombre' => 'Innovasur Tecnologias SL']);
        $alumno = $this->createAlumno('Antonio Megías García', $struct['grupo'], $struct['curso']);

        $codigo = Practica::generarCodigoConvenio($struct['grupo'], $empresa, $alumno);

        // Format: {GRUPO}_{EMPRESA}_{ALUMNO}
        // Grupo: 2DAW M
        // Empresa: Innovasur (9 first letters)
        // Alumno: A. Megías
        $this->assertEquals('2DAW M_Innovasur_A. Megías', $codigo);
    }

    public function test_codigo_convenio_with_shorter_company_name_and_single_surname(): void
    {
        $struct = $this->createAcademicStructure();
        $empresa = Empresa::factory()->create(['nombre' => 'Aircury']);
        $alumno = $this->createAlumno('Alejandro Megias Moles', $struct['grupo'], $struct['curso']);

        $codigo = Practica::generarCodigoConvenio($struct['grupo'], $empresa, $alumno);

        $this->assertEquals('2DAW M_Aircury_A. Megias', $codigo);
    }

    public function test_admin_and_coordinador_can_formalizar_oferta_creating_practice_and_closing_offer(): void
    {
        $struct = $this->createAcademicStructure();
        $empresa = Empresa::factory()->create(['nombre' => 'Innovasur SL']);

        $profesor = User::factory()->create(['roles' => [User::ROLE_PROFESOR], 'is_active' => true, 'consent_rgpd' => true]);
        $profModel = Profesor::factory()->create(['user_id' => $profesor->id]);

        $coordinador = User::factory()->create(['roles' => [User::ROLE_COORDINADOR_DUAL], 'is_active' => true, 'consent_rgpd' => true]);

        $alumno1 = $this->createAlumno('Antonio Megías', $struct['grupo'], $struct['curso']);
        $alumno2 = $this->createAlumno('Sara Jiménez Lara', $struct['grupo'], $struct['curso']);

        $oferta = OfertaPractica::create([
            'empresa_id' => $empresa->id,
            'creador_id' => $profesor->id,
            'creador_type' => User::class,
            'especialidad_requerida' => 'Desarrollador Web',
            'num_alumnos' => 1,
            'estado' => 'solicitada',
            'curso_academico_id' => $struct['curso']->id,
        ]);
        $oferta->grupos()->attach($struct['grupo']->id);

        SolicitudPractica::create(['oferta_id' => $oferta->id, 'alumno_id' => $alumno1->id, 'estado' => 'aceptado']);
        SolicitudPractica::create(['oferta_id' => $oferta->id, 'alumno_id' => $alumno2->id, 'estado' => 'aceptado']);

        // Coordinador formaliza la oferta seleccionando a alumno1 con tutor docente
        $response = $this->actingAs($coordinador)->post(route('ofertas.formalizar-practicas', $oferta), [
            'alumno_ids' => [$alumno1->id],
            'tutor_docente_id' => $profModel->id,
            'fecha_inicio' => now()->toDateString(),
            'fecha_fin' => now()->addMonths(3)->toDateString(),
            'horas_acumuladas' => 400,
        ]);

        $response->assertRedirect(route('ofertas.show', $oferta));
        $response->assertSessionHas('success');
        $response->assertSessionHas('codigos_formalizados');

        // Verificar que la oferta quedó cerrada
        $this->assertEquals('cerrada', $oferta->fresh()->estado);

        // Verificar que la práctica se ha creado con su código de convenio
        $practica = Practica::where('alumno_id', $alumno1->id)->where('oferta_id', $oferta->id)->first();
        $this->assertNotNull($practica);
        $this->assertEquals('2DAW M_Innovasur_A. Megías', $practica->codigo_convenio);

        // Verificar solicitudes: alumno1 aceptado, alumno2 no seleccionado
        $this->assertEquals('aceptado', SolicitudPractica::where('oferta_id', $oferta->id)->where('alumno_id', $alumno1->id)->value('estado'));
        $this->assertEquals('rechazado', SolicitudPractica::where('oferta_id', $oferta->id)->where('alumno_id', $alumno2->id)->value('estado'));
    }

    public function test_formalized_students_are_automatically_withdrawn_from_all_other_offers(): void
    {
        $struct = $this->createAcademicStructure();
        $empresa1 = Empresa::factory()->create(['nombre' => 'Empresa Uno']);
        $empresa2 = Empresa::factory()->create(['nombre' => 'Empresa Dos']);

        $admin = User::factory()->create(['roles' => [User::ROLE_ADMIN], 'is_active' => true, 'consent_rgpd' => true]);

        $alumno = $this->createAlumno('Daniel Villegas', $struct['grupo'], $struct['curso']);

        $oferta1 = OfertaPractica::create([
            'empresa_id' => $empresa1->id,
            'creador_id' => $admin->id,
            'creador_type' => User::class,
            'especialidad_requerida' => 'Desarrollador Web',
            'num_alumnos' => 1,
            'estado' => 'solicitada',
        ]);
        $oferta2 = OfertaPractica::create([
            'empresa_id' => $empresa2->id,
            'creador_id' => $admin->id,
            'creador_type' => User::class,
            'especialidad_requerida' => 'Desarrollador Web',
            'num_alumnos' => 1,
            'estado' => 'solicitada',
        ]);

        $solicitud1 = SolicitudPractica::create(['oferta_id' => $oferta1->id, 'alumno_id' => $alumno->id, 'estado' => 'aceptado']);
        $solicitud2 = SolicitudPractica::create(['oferta_id' => $oferta2->id, 'alumno_id' => $alumno->id, 'estado' => 'pendiente']);

        $prof = Profesor::factory()->create();

        // Formalizar oferta 1 con el alumno
        $this->actingAs($admin)->post(route('ofertas.formalizar-practicas', $oferta1), [
            'alumno_ids' => [$alumno->id],
            'tutor_docente_id' => $prof->id,
            'horas_acumuladas' => 400,
        ]);

        // Oferta 1: cerrada, alumno aceptado y con práctica
        $this->assertEquals('cerrada', $oferta1->fresh()->estado);
        $this->assertEquals('aceptado', $solicitud1->fresh()->estado);
        $this->assertDatabaseHas('practicas', [
            'alumno_id' => $alumno->id,
            'oferta_id' => $oferta1->id,
        ]);

        // Oferta 2: el alumno ha sido desasignado automáticamente (su solicitud eliminada)
        $this->assertNull($solicitud2->fresh());
        $this->assertDatabaseMissing('solicitudes_practicas', ['id' => $solicitud2->id]);
        // Y al no tener más candidatos, oferta 2 revierte a estado pendiente
        $this->assertEquals('pendiente', $oferta2->fresh()->estado);
    }

    public function test_ui_renders_formalizar_button_and_copy_buttons(): void
    {
        $struct = $this->createAcademicStructure();
        $empresa = Empresa::factory()->create(['nombre' => 'Innovasur']);
        $admin = User::factory()->create(['roles' => [User::ROLE_ADMIN], 'is_active' => true, 'consent_rgpd' => true]);
        $alumno = $this->createAlumno('Antonio Megías', $struct['grupo'], $struct['curso']);

        $oferta = OfertaPractica::create([
            'empresa_id' => $empresa->id,
            'creador_id' => $admin->id,
            'creador_type' => User::class,
            'especialidad_requerida' => 'Backend Laravel',
            'num_alumnos' => 1,
            'estado' => 'solicitada',
        ]);
        $oferta->grupos()->attach($struct['grupo']->id);
        SolicitudPractica::create(['oferta_id' => $oferta->id, 'alumno_id' => $alumno->id, 'estado' => 'aceptado']);

        // 1. Antes de formalizar: botón "Formalizar prácticas" presente en la vista
        $response = $this->actingAs($admin)->get(route('ofertas.show', $oferta));
        $response->assertOk();
        $response->assertSee('Formalizar prácticas');
        $response->assertSee('modalFormalizarOpen');

        $prof = Profesor::factory()->create();

        // 2. Formalizar
        $this->actingAs($admin)->post(route('ofertas.formalizar-practicas', $oferta), [
            'alumno_ids' => [$alumno->id],
            'tutor_docente_id' => $prof->id,
            'horas_acumuladas' => 400,
        ]);

        // 3. Tras formalizar: se visualiza el código de convenio y el botón de copiar
        $practica = Practica::where('alumno_id', $alumno->id)->first();
        $this->assertNotNull($practica);

        $responseAfter = $this->actingAs($admin)->get(route('ofertas.show', $oferta));
        $responseAfter->assertOk();
        $responseAfter->assertSee($practica->codigo_convenio);
        $responseAfter->assertSee('navigator.clipboard.writeText');

        // 4. En practicas.show también se visualiza con el botón de copiar
        $responsePractica = $this->actingAs($admin)->get(route('practicas.show', $practica));
        $responsePractica->assertOk();
        $responsePractica->assertSee($practica->codigo_convenio);
        $responsePractica->assertSee('Copiar código de convenio');
    }

    public function test_unauthorized_roles_cannot_formalizar_oferta(): void
    {
        $struct = $this->createAcademicStructure();
        $empresa = Empresa::factory()->create(['nombre' => 'Innovasur']);
        $admin = User::factory()->create(['roles' => [User::ROLE_ADMIN], 'is_active' => true, 'consent_rgpd' => true]);
        $alumno = $this->createAlumno('Antonio Megías', $struct['grupo'], $struct['curso']);

        $oferta = OfertaPractica::create([
            'empresa_id' => $empresa->id,
            'creador_id' => $admin->id,
            'creador_type' => User::class,
            'especialidad_requerida' => 'Backend Laravel',
            'num_alumnos' => 1,
            'estado' => 'solicitada',
        ]);
        SolicitudPractica::create(['oferta_id' => $oferta->id, 'alumno_id' => $alumno->id, 'estado' => 'aceptado']);

        // Alumno intenta formalizar -> 403
        $responseAlumno = $this->actingAs($alumno->user)->post(route('ofertas.formalizar-practicas', $oferta), [
            'alumno_ids' => [$alumno->id],
        ]);
        $responseAlumno->assertForbidden();

        // Empresa ajena o empresa usuaria intenta formalizar -> 403
        $empresaUser = User::factory()->create(['roles' => [User::ROLE_EMPRESA], 'empresa_id' => $empresa->id, 'is_active' => true, 'consent_rgpd' => true]);
        $responseEmpresa = $this->actingAs($empresaUser)->post(route('ofertas.formalizar-practicas', $oferta), [
            'alumno_ids' => [$alumno->id],
        ]);
        $responseEmpresa->assertForbidden();
    }

    public function test_cannot_formalize_when_already_closed(): void
    {
        $struct = $this->createAcademicStructure();
        $empresa = Empresa::factory()->create();
        $admin = User::factory()->create(['roles' => [User::ROLE_ADMIN], 'is_active' => true, 'consent_rgpd' => true]);
        $alumno = $this->createAlumno('Antonio Megías', $struct['grupo'], $struct['curso']);

        $oferta = OfertaPractica::create([
            'empresa_id' => $empresa->id,
            'creador_id' => $admin->id,
            'creador_type' => User::class,
            'especialidad_requerida' => 'Backend',
            'num_alumnos' => 1,
            'estado' => 'cerrada',
        ]);
        SolicitudPractica::create(['oferta_id' => $oferta->id, 'alumno_id' => $alumno->id, 'estado' => 'aceptado']);

        $response = $this->actingAs($admin)->post(route('ofertas.formalizar-practicas', $oferta), [
            'alumno_ids' => [$alumno->id],
        ]);

        $response->assertSessionHasErrors('error');
    }

    public function test_student_marked_no_hace_practicas_cannot_be_formalized(): void
    {
        $struct = $this->createAcademicStructure();
        $empresa = Empresa::factory()->create();
        $admin = User::factory()->create(['roles' => [User::ROLE_ADMIN], 'is_active' => true, 'consent_rgpd' => true]);

        $alumno = $this->createAlumno('Antonio Megías', $struct['grupo'], $struct['curso']);
        $alumno->update(['no_hace_practicas_este_ano' => true]);

        $oferta = OfertaPractica::create([
            'empresa_id' => $empresa->id,
            'creador_id' => $admin->id,
            'creador_type' => User::class,
            'especialidad_requerida' => 'Backend',
            'num_alumnos' => 1,
            'estado' => 'solicitada',
        ]);
        SolicitudPractica::create(['oferta_id' => $oferta->id, 'alumno_id' => $alumno->id, 'estado' => 'aceptado']);

        $prof = Profesor::factory()->create();

        $response = $this->actingAs($admin)->post(route('ofertas.formalizar-practicas', $oferta), [
            'alumno_ids' => [$alumno->id],
            'tutor_docente_id' => $prof->id,
        ]);

        $response->assertSessionHasErrors('alumno_ids');
    }

    public function test_formalizar_oferta_hereda_horas_y_fechas_del_calendario_asignado(): void
    {
        $struct = $this->createAcademicStructure();
        $empresa = Empresa::factory()->create(['nombre' => 'Civica SL']);
        $admin = User::factory()->create(['roles' => [User::ROLE_ADMIN], 'is_active' => true, 'consent_rgpd' => true]);
        $prof = Profesor::factory()->create();
        $alumno = $this->createAlumno('Lucía Gómez', $struct['grupo'], $struct['curso']);

        $calendario = \App\Models\CalendarioPractica::create([
            'curso_academico_id' => $struct['curso']->id,
            'nombre' => 'Calendario 2º DAW 400h',
            'fecha_inicio' => '2027-03-10',
            'fecha_fin' => '2027-06-18',
            'horas_diarias' => 8,
            'horas_totales' => 400,
            'is_active' => true,
        ]);

        $oferta = OfertaPractica::create([
            'empresa_id' => $empresa->id,
            'creador_id' => $admin->id,
            'creador_type' => User::class,
            'especialidad_requerida' => 'Fullstack',
            'num_alumnos' => 1,
            'estado' => 'solicitada',
            'curso_academico_id' => $struct['curso']->id,
            'calendario_practica_id' => $calendario->id,
        ]);
        $oferta->grupos()->attach($struct['grupo']->id);
        SolicitudPractica::create(['oferta_id' => $oferta->id, 'alumno_id' => $alumno->id, 'estado' => 'aceptado']);

        // 1. La ficha de la oferta precarga las horas y fechas del calendario en el modal de formalizar
        $this->actingAs($admin)->get(route('ofertas.show', $oferta))
            ->assertOk()
            ->assertSee('value="400"', false)
            ->assertSee('value="2027-03-10"', false)
            ->assertSee('value="2027-06-18"', false);

        // 2. El formulario practicas.create?oferta_id=... también precarga horas y fechas del calendario
        $this->actingAs($admin)->get(route('practicas.create', ['oferta_id' => $oferta->id]))
            ->assertOk()
            ->assertSee("initialHoras: '400'", false)
            ->assertSee('value="2027-03-10"', false)
            ->assertSee('value="2027-06-18"', false);

        // 3. Al formalizar sin enviar horas_acumuladas explícitas, coge horas_totales y fechas del calendario
        $response = $this->actingAs($admin)->post(route('ofertas.formalizar-practicas', $oferta), [
            'alumno_ids' => [$alumno->id],
            'tutor_docente_id' => $prof->id,
        ]);

        $response->assertRedirect(route('ofertas.show', $oferta));
        $practica = Practica::where('oferta_id', $oferta->id)->firstOrFail();
        $this->assertSame(400, $practica->horas_acumuladas);
        $this->assertSame('2027-03-10', $practica->fecha_inicio->format('Y-m-d'));
        $this->assertSame('2027-06-18', $practica->fecha_fin->format('Y-m-d'));
    }

    public function test_formalizar_oferta_sin_calendario_ni_horas_rechaza_0h(): void
    {
        $struct = $this->createAcademicStructure();
        $empresa = Empresa::factory()->create();
        $admin = User::factory()->create(['roles' => [User::ROLE_ADMIN], 'is_active' => true, 'consent_rgpd' => true]);
        $prof = Profesor::factory()->create();
        $alumno = $this->createAlumno('Sin Horas Test', $struct['grupo'], $struct['curso']);

        $oferta = OfertaPractica::create([
            'empresa_id' => $empresa->id,
            'creador_id' => $admin->id,
            'creador_type' => User::class,
            'especialidad_requerida' => 'Backend',
            'num_alumnos' => 1,
            'estado' => 'solicitada',
            'curso_academico_id' => $struct['curso']->id,
        ]);
        SolicitudPractica::create(['oferta_id' => $oferta->id, 'alumno_id' => $alumno->id, 'estado' => 'aceptado']);

        $res = $this->actingAs($admin)->post(route('ofertas.formalizar-practicas', $oferta), [
            'alumno_ids' => [$alumno->id],
            'tutor_docente_id' => $prof->id,
        ]);
        $res->assertSessionHasErrors('horas_acumuladas');
        $this->assertDatabaseMissing('practicas', ['oferta_id' => $oferta->id]);
    }
}
