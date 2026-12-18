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

class PracticasMultiplesAlumnosTest extends TestCase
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

    public function test_crear_practica_desde_cero_con_multiples_alumnos_crea_una_sola_practica_con_varios(): void
    {
        $struct = $this->createAcademicStructure();
        $empresa = Empresa::factory()->create(['nombre' => 'Innovasur SL']);
        $admin = User::factory()->create(['roles' => [User::ROLE_ADMIN], 'is_active' => true, 'consent_rgpd' => true]);

        $profUser = User::factory()->create(['roles' => [User::ROLE_PROFESOR], 'is_active' => true, 'consent_rgpd' => true]);
        $profesor = Profesor::factory()->create(['user_id' => $profUser->id]);

        $alumno1 = $this->createAlumno('Antonio Megías', $struct['grupo'], $struct['curso']);
        $alumno2 = $this->createAlumno('Sara Jiménez', $struct['grupo'], $struct['curso']);
        $alumno3 = $this->createAlumno('Carlos Moreno', $struct['grupo'], $struct['curso']);

        $countAntes = Practica::count();

        $response = $this->actingAs($admin)->post(route('practicas.store'), [
            'alumno_ids' => [$alumno1->id, $alumno2->id, $alumno3->id],
            'empresa_id' => $empresa->id,
            'tutor_docente_id' => $profesor->id,
            'curso_academico_id' => $struct['curso']->id,
            'fecha_inicio' => now()->toDateString(),
            'fecha_fin' => now()->addMonths(3)->toDateString(),
            'horas_acumuladas' => 380,
            'convenio_firmado' => true,
        ]);

        $response->assertRedirect(route('practicas.index'));
        $this->assertEquals($countAntes + 1, Practica::count());

        $practica = Practica::latest('id')->first();
        $this->assertEquals('2DAW M_Innovasur_Varios', $practica->codigo_convenio);
        $this->assertCount(3, $practica->alumnos);
        $this->assertTrue($practica->alumnos->contains('id', $alumno1->id));
        $this->assertTrue($practica->alumnos->contains('id', $alumno2->id));
        $this->assertTrue($practica->alumnos->contains('id', $alumno3->id));
    }

    public function test_crear_practica_desde_cero_con_un_solo_alumno_genera_codigo_con_nombre_del_alumno(): void
    {
        $struct = $this->createAcademicStructure();
        $empresa = Empresa::factory()->create(['nombre' => 'Innovasur SL']);
        $admin = User::factory()->create(['roles' => [User::ROLE_ADMIN], 'is_active' => true, 'consent_rgpd' => true]);

        $profUser = User::factory()->create(['roles' => [User::ROLE_PROFESOR], 'is_active' => true, 'consent_rgpd' => true]);
        $profesor = Profesor::factory()->create(['user_id' => $profUser->id]);

        $alumno1 = $this->createAlumno('Antonio Megías', $struct['grupo'], $struct['curso']);

        $countAntes = Practica::count();

        $response = $this->actingAs($admin)->post(route('practicas.store'), [
            'alumno_ids' => [$alumno1->id],
            'empresa_id' => $empresa->id,
            'tutor_docente_id' => $profesor->id,
            'curso_academico_id' => $struct['curso']->id,
            'fecha_inicio' => now()->toDateString(),
            'fecha_fin' => now()->addMonths(3)->toDateString(),
            'horas_acumuladas' => 380,
            'convenio_firmado' => false,
        ]);

        $response->assertRedirect(route('practicas.index'));
        $this->assertEquals($countAntes + 1, Practica::count());

        $practica = Practica::latest('id')->first();
        $this->assertEquals('2DAW M_Innovasur_A. Megías', $practica->codigo_convenio);
        $this->assertCount(1, $practica->alumnos);
        $this->assertEquals($alumno1->id, $practica->alumnos->first()->id);
    }

    public function test_formalizar_oferta_con_multiples_alumnos_crea_una_sola_practica_con_varios(): void
    {
        $struct = $this->createAcademicStructure();
        $empresa = Empresa::factory()->create(['nombre' => 'Cívica Software']);
        $admin = User::factory()->create(['roles' => [User::ROLE_ADMIN], 'is_active' => true, 'consent_rgpd' => true]);

        $profUser = User::factory()->create(['roles' => [User::ROLE_PROFESOR], 'is_active' => true, 'consent_rgpd' => true]);
        $profesor = Profesor::factory()->create(['user_id' => $profUser->id]);

        $alumno1 = $this->createAlumno('Alba López', $struct['grupo'], $struct['curso']);
        $alumno2 = $this->createAlumno('Bruno García', $struct['grupo'], $struct['curso']);
        $alumno3 = $this->createAlumno('Clara Martín', $struct['grupo'], $struct['curso']);
        $alumno4 = $this->createAlumno('David Ruiz', $struct['grupo'], $struct['curso']);

        $oferta = OfertaPractica::create([
            'empresa_id' => $empresa->id,
            'creador_id' => $admin->id,
            'creador_type' => User::class,
            'especialidad_requerida' => 'Desarrollo Fullstack',
            'num_alumnos' => 4,
            'estado' => 'solicitada',
            'curso_academico_id' => $struct['curso']->id,
        ]);
        $oferta->grupos()->attach($struct['grupo']->id);

        SolicitudPractica::create(['oferta_id' => $oferta->id, 'alumno_id' => $alumno1->id, 'estado' => 'aceptado']);
        SolicitudPractica::create(['oferta_id' => $oferta->id, 'alumno_id' => $alumno2->id, 'estado' => 'aceptado']);
        SolicitudPractica::create(['oferta_id' => $oferta->id, 'alumno_id' => $alumno3->id, 'estado' => 'aceptado']);
        SolicitudPractica::create(['oferta_id' => $oferta->id, 'alumno_id' => $alumno4->id, 'estado' => 'aceptado']);

        // Formalizar oferta seleccionando los 4 alumnos
        $response = $this->actingAs($admin)->post(route('ofertas.formalizar-practicas', $oferta), [
            'alumno_ids' => [$alumno1->id, $alumno2->id, $alumno3->id, $alumno4->id],
            'tutor_docente_id' => $profesor->id,
            'fecha_inicio' => now()->toDateString(),
            'fecha_fin' => now()->addMonths(3)->toDateString(),
            'horas_acumuladas' => 400,
        ]);

        $response->assertRedirect(route('ofertas.show', $oferta));
        $this->assertEquals('cerrada', $oferta->fresh()->estado);

        // Se debe haber creado EXACTAMENTE 1 práctica para todos ellos
        $this->assertEquals(1, Practica::where('oferta_id', $oferta->id)->count());

        $practica = Practica::where('oferta_id', $oferta->id)->first();
        // Empresa 'Cívica Software' -> primeros 9 caracteres: 'Cívica So'
        $this->assertEquals('2DAW M_Cívica So_Varios', $practica->codigo_convenio);
        $this->assertCount(4, $practica->alumnos);
        $this->assertEquals(
            collect([$alumno1->id, $alumno2->id, $alumno3->id, $alumno4->id])->sort()->values()->all(),
            $practica->alumnos->pluck('id')->sort()->values()->all()
        );
    }

    public function test_todos_los_alumnos_de_una_practica_compartida_pueden_verla_y_acceder_a_ella(): void
    {
        $struct = $this->createAcademicStructure();
        $empresa = Empresa::factory()->create(['nombre' => 'Tech Granat']);
        $admin = User::factory()->create(['roles' => [User::ROLE_ADMIN], 'is_active' => true, 'consent_rgpd' => true]);

        $profUser = User::factory()->create(['roles' => [User::ROLE_PROFESOR], 'is_active' => true, 'consent_rgpd' => true]);
        $profesor = Profesor::factory()->create(['user_id' => $profUser->id]);

        $alumno1 = $this->createAlumno('Alumno Uno', $struct['grupo'], $struct['curso']);
        $alumno2 = $this->createAlumno('Alumno Dos', $struct['grupo'], $struct['curso']);
        $alumnoAjeno = $this->createAlumno('Alumno Ajeno', $struct['grupo'], $struct['curso']);

        $practica = Practica::create([
            'alumno_id' => $alumno1->id,
            'empresa_id' => $empresa->id,
            'tutor_docente_id' => $profesor->id,
            'curso_academico_id' => $struct['curso']->id,
            'fecha_inicio' => now()->toDateString(),
            'fecha_fin' => now()->addMonths(3)->toDateString(),
            'horas_acumuladas' => 200,
            'convenio_firmado' => true,
        ]);
        $practica->alumnos()->sync([$alumno1->id, $alumno2->id]);
        $practica->update(['codigo_convenio' => Practica::generarCodigoConvenioParaPractica($practica)]);

        // Alumno 1 puede ver la práctica
        $response1 = $this->actingAs($alumno1->user)->get(route('practicas.show', $practica));
        $response1->assertOk();
        $response1->assertSee($practica->codigo_convenio);

        // Alumno 2 (asociado en alumno_practica) también puede ver la práctica
        $response2 = $this->actingAs($alumno2->user)->get(route('practicas.show', $practica));
        $response2->assertOk();
        $response2->assertSee($practica->codigo_convenio);

        // Alumno 2 ve la práctica en mis-practicas
        $responseMisPracticas = $this->actingAs($alumno2->user)->get(route('practicas.mis-practicas'));
        $responseMisPracticas->assertOk();
        $responseMisPracticas->assertSee($empresa->nombre);

        // Alumno ajeno NO puede ver la práctica (403)
        $responseAjeno = $this->actingAs($alumnoAjeno->user)->get(route('practicas.show', $practica));
        $responseAjeno->assertForbidden();
    }

    public function test_actualizar_practica_sincroniza_alumnos_y_actualiza_codigo_convenio(): void
    {
        $struct = $this->createAcademicStructure();
        $empresa = Empresa::factory()->create(['nombre' => 'SoftLab']);
        $admin = User::factory()->create(['roles' => [User::ROLE_ADMIN], 'is_active' => true, 'consent_rgpd' => true]);

        $profUser = User::factory()->create(['roles' => [User::ROLE_PROFESOR], 'is_active' => true, 'consent_rgpd' => true]);
        $profesor = Profesor::factory()->create(['user_id' => $profUser->id]);

        $alumno1 = $this->createAlumno('Ana Torres', $struct['grupo'], $struct['curso']);
        $alumno2 = $this->createAlumno('Luis Cano', $struct['grupo'], $struct['curso']);

        // Práctica creada inicialmente para alumno 1 (convenio aún no firmado para permitir edición)
        $practica = Practica::create([
            'alumno_id' => $alumno1->id,
            'empresa_id' => $empresa->id,
            'tutor_docente_id' => $profesor->id,
            'curso_academico_id' => $struct['curso']->id,
            'fecha_inicio' => now()->toDateString(),
            'fecha_fin' => now()->addMonths(3)->toDateString(),
            'horas_acumuladas' => 150,
            'convenio_firmado' => false,
        ]);
        $practica->alumnos()->sync([$alumno1->id]);
        $this->assertEquals('2DAW M_SoftLab_A. Torres', $practica->codigo_convenio);

        // Actualizar añadiendo alumno 2
        $response = $this->actingAs($admin)->put(route('practicas.update', $practica), [
            'alumno_ids' => [$alumno1->id, $alumno2->id],
            'empresa_id' => $empresa->id,
            'tutor_docente_id' => $profesor->id,
            'curso_academico_id' => $struct['curso']->id,
            'fecha_inicio' => now()->toDateString(),
            'fecha_fin' => now()->addMonths(3)->toDateString(),
            'horas_acumuladas' => 200,
            'convenio_firmado' => false,
        ]);

        $response->assertRedirect();
        $practica->refresh();
        $this->assertCount(2, $practica->alumnos);
        $this->assertEquals('2DAW M_SoftLab_Varios', $practica->codigo_convenio);

        // Actualizar dejando solo a alumno 2
        $this->actingAs($admin)->put(route('practicas.update', $practica), [
            'alumno_ids' => [$alumno2->id],
            'empresa_id' => $empresa->id,
            'tutor_docente_id' => $profesor->id,
            'curso_academico_id' => $struct['curso']->id,
            'fecha_inicio' => now()->toDateString(),
            'fecha_fin' => now()->addMonths(3)->toDateString(),
            'horas_acumuladas' => 200,
            'convenio_firmado' => false,
        ]);

        $practica->refresh();
        $this->assertCount(1, $practica->alumnos);
        $this->assertEquals('2DAW M_SoftLab_L. Cano', $practica->codigo_convenio);
    }

    public function test_vistas_index_y_show_muestran_varios_alumnos(): void
    {
        $struct = $this->createAcademicStructure();
        $empresa = Empresa::factory()->create(['nombre' => 'GlobalTech']);
        $admin = User::factory()->create(['roles' => [User::ROLE_ADMIN], 'is_active' => true, 'consent_rgpd' => true]);

        $profUser = User::factory()->create(['roles' => [User::ROLE_PROFESOR], 'is_active' => true, 'consent_rgpd' => true]);
        $profesor = Profesor::factory()->create(['user_id' => $profUser->id]);

        $alumno1 = $this->createAlumno('Elena Romero', $struct['grupo'], $struct['curso']);
        $alumno2 = $this->createAlumno('Javier Castro', $struct['grupo'], $struct['curso']);

        $practica = Practica::create([
            'alumno_id' => $alumno1->id,
            'empresa_id' => $empresa->id,
            'tutor_docente_id' => $profesor->id,
            'curso_academico_id' => $struct['curso']->id,
            'fecha_inicio' => now()->toDateString(),
            'fecha_fin' => now()->addMonths(3)->toDateString(),
            'horas_acumuladas' => 300,
            'convenio_firmado' => true,
        ]);
        $practica->alumnos()->sync([$alumno1->id, $alumno2->id]);
        $practica->update(['codigo_convenio' => Practica::generarCodigoConvenioParaPractica($practica)]);

        // Verificar index
        $responseIndex = $this->actingAs($admin)->get(route('practicas.index'));
        $responseIndex->assertOk();
        $responseIndex->assertSee('Varios alumnos (2)');

        // Verificar show
        $responseShow = $this->actingAs($admin)->get(route('practicas.show', $practica));
        $responseShow->assertOk();
        $responseShow->assertSee('Alumnos asignados (2)');
        $responseShow->assertSee('Elena Romero');
        $responseShow->assertSee('Javier Castro');
        $responseShow->assertSee('2DAW M_GlobalTec_Varios');
    }
}
