<?php

namespace Tests\Feature;

use App\Models\Alumno;
use App\Models\Ciclo;
use App\Models\CursoAcademico;
use App\Models\Empresa;
use App\Models\Familia;
use App\Models\Grupo;
use App\Models\Linea;
use App\Models\Notificacion;
use App\Models\OfertaPractica;
use App\Models\Practica;
use App\Models\Profesor;
use App\Models\SolicitudPractica;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class OfertaCerradaDesasignarCandidatosTest extends TestCase
{
    use RefreshDatabase;

    private function createAcademicSetup(): array
    {
        $curso = CursoAcademico::active()->orderBy('fecha_inicio', 'desc')->first()
            ?? CursoAcademico::create([
                'nombre' => '2026-2027',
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

        $profUser = User::factory()->create([
            'name' => 'Tutor DAW',
            'roles' => [User::ROLE_PROFESOR],
            'is_active' => true,
            'consent_rgpd' => true,
            'consent_rgpd_at' => now(),
        ]);
        $profesor = Profesor::factory()->create(['user_id' => $profUser->id]);

        $grupo = Grupo::create([
            'nombre' => '2º DAW Tarde',
            'numero' => 2,
            'linea_id' => $linea->id,
            'curso_academico_id' => $curso->id,
            'tutor_id' => $profUser->id,
            'is_active' => true,
        ]);

        $admin = User::factory()->create([
            'name' => 'Admin Centro',
            'roles' => [User::ROLE_ADMIN],
            'is_active' => true,
            'consent_rgpd' => true,
            'consent_rgpd_at' => now(),
        ]);

        $empresa = Empresa::factory()->create([
            'nombre' => 'EMPETEL TEST SL',
            'admite_alumnos_curso_actual' => true,
            'is_active' => true,
        ]);

        return compact('curso', 'grupo', 'profUser', 'profesor', 'admin', 'empresa');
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
            'repitiendo_modulos_primero' => false,
        ]);

        $alumno->grupos()->attach($grupo->id, ['curso_academico_id' => $curso->id]);

        return $alumno;
    }

    public function test_cerrar_oferta_desde_crear_practica_saca_candidatos_no_asignados_y_no_salen_como_opciones(): void
    {
        Mail::fake();
        $env = $this->createAcademicSetup();

        $alumnoElegido = $this->createAlumno('Álvaro Melero', $env['grupo'], $env['curso']);
        $alumnoNoElegido1 = $this->createAlumno('Óscar Martínez', $env['grupo'], $env['curso']);
        $alumnoNoElegido2 = $this->createAlumno('Mohamed Aidani', $env['grupo'], $env['curso']);

        // Oferta de 1 plaza con 3 candidatos preseleccionados ('aceptado')
        $oferta = OfertaPractica::factory()->create([
            'empresa_id' => $env['empresa']->id,
            'creador_id' => $env['profUser']->id,
            'curso_academico_id' => $env['curso']->id,
            'especialidad_requerida' => 'DAW, SMR',
            'num_alumnos' => 1,
            'estado' => 'solicitada',
        ]);
        $oferta->grupos()->attach($env['grupo']->id);

        SolicitudPractica::create(['oferta_id' => $oferta->id, 'alumno_id' => $alumnoElegido->id, 'estado' => 'aceptado']);
        SolicitudPractica::create(['oferta_id' => $oferta->id, 'alumno_id' => $alumnoNoElegido1->id, 'estado' => 'aceptado']);
        SolicitudPractica::create(['oferta_id' => $oferta->id, 'alumno_id' => $alumnoNoElegido2->id, 'estado' => 'aceptado']);

        // Crear práctica directamente para alumnoElegido vinculada a la oferta -> cierra la oferta (1 >= 1)
        $resStore = $this->actingAs($env['profUser'])->post(route('practicas.store'), [
            'alumno_id' => $alumnoElegido->id,
            'empresa_id' => $env['empresa']->id,
            'oferta_id' => $oferta->id,
            'tutor_docente_id' => $env['profesor']->id,
            'curso_academico_id' => $env['curso']->id,
            'fecha_inicio' => now()->toDateString(),
            'fecha_fin' => now()->addMonths(3)->toDateString(),
            'horas_acumuladas' => 147,
            'convenio_firmado' => false,
        ]);
        $resStore->assertSessionHasNoErrors();

        $this->assertEquals('cerrada', $oferta->fresh()->estado);

        // El elegido mantiene solicitud 'aceptado'; los no elegidos pasan a 'rechazado' (salen de la oferta)
        $this->assertEquals('aceptado', SolicitudPractica::where('oferta_id', $oferta->id)->where('alumno_id', $alumnoElegido->id)->value('estado'));
        $this->assertEquals('rechazado', SolicitudPractica::where('oferta_id', $oferta->id)->where('alumno_id', $alumnoNoElegido1->id)->value('estado'));
        $this->assertEquals('rechazado', SolicitudPractica::where('oferta_id', $oferta->id)->where('alumno_id', $alumnoNoElegido2->id)->value('estado'));

        // En el detalle de la oferta ya no aparecen los no asignados
        $resOfertaShow = $this->actingAs($env['profUser'])->get(route('ofertas.show', $oferta));
        $resOfertaShow->assertOk();
        $resOfertaShow->assertSee('Álvaro Melero');
        $resOfertaShow->assertDontSee('Óscar Martínez');
        $resOfertaShow->assertDontSee('Mohamed Aidani');

        // En prácticas por grupo, los no asignados están sin práctica y la empresa cerrada NO sale como opción para ellos
        $resGrupo = $this->actingAs($env['profUser'])->get(route('practicas.grupos.show', $env['grupo']));
        $resGrupo->assertOk();
        $alumnosSinPractica = collect($resGrupo->viewData('alumnosSinPractica'));
        $item1 = $alumnosSinPractica->firstWhere('nombre', 'Óscar Martínez');
        $this->assertNotNull($item1);
        $this->assertFalse($item1['tiene_oferta_aceptada']);
        $this->assertCount(0, $item1['ofertas_aceptadas']);

        // En modelo Alumno tampoco figura como propuesta activa
        $this->assertNull($alumnoNoElegido1->fresh()->propuesta_practica);
        $this->assertNull($alumnoNoElegido1->fresh()->empresa_segundo);
    }

    public function test_practica_store_en_oferta_con_varias_plazas_no_cierra_prematuramente_hasta_cubrir_plazas_con_practica(): void
    {
        Mail::fake();
        $env = $this->createAcademicSetup();

        $al1 = $this->createAlumno('Alumno Plaza 1', $env['grupo'], $env['curso']);
        $al2 = $this->createAlumno('Alumno Plaza 2', $env['grupo'], $env['curso']);
        $al3 = $this->createAlumno('Alumno Reserva 3', $env['grupo'], $env['curso']);

        // Oferta con 2 plazas y 3 candidatos aceptados
        $oferta = OfertaPractica::factory()->create([
            'empresa_id' => $env['empresa']->id,
            'creador_id' => $env['profUser']->id,
            'curso_academico_id' => $env['curso']->id,
            'num_alumnos' => 2,
            'estado' => 'solicitada',
        ]);

        SolicitudPractica::create(['oferta_id' => $oferta->id, 'alumno_id' => $al1->id, 'estado' => 'aceptado']);
        SolicitudPractica::create(['oferta_id' => $oferta->id, 'alumno_id' => $al2->id, 'estado' => 'aceptado']);
        SolicitudPractica::create(['oferta_id' => $oferta->id, 'alumno_id' => $al3->id, 'estado' => 'aceptado']);

        // Crear práctica solo para el 1er alumno (1 de 2 plazas formalizadas)
        $this->actingAs($env['profUser'])->post(route('practicas.store'), [
            'alumno_id' => $al1->id,
            'empresa_id' => $env['empresa']->id,
            'oferta_id' => $oferta->id,
            'tutor_docente_id' => $env['profesor']->id,
            'curso_academico_id' => $env['curso']->id,
            'fecha_inicio' => now()->toDateString(),
            'fecha_fin' => now()->addMonths(3)->toDateString(),
            'horas_acumuladas' => 100,
        ]);

        // La oferta NO se cierra todavía porque falta cubrir la 2ª plaza con práctica real
        $this->assertEquals('solicitada', $oferta->fresh()->estado);
        $this->assertEquals('aceptado', SolicitudPractica::where('oferta_id', $oferta->id)->where('alumno_id', $al2->id)->value('estado'));
        $this->assertEquals('aceptado', SolicitudPractica::where('oferta_id', $oferta->id)->where('alumno_id', $al3->id)->value('estado'));

        // Crear práctica para el 2º alumno (2 de 2 plazas formalizadas -> se cierra y sale al3)
        $this->actingAs($env['profUser'])->post(route('practicas.store'), [
            'alumno_id' => $al2->id,
            'empresa_id' => $env['empresa']->id,
            'oferta_id' => $oferta->id,
            'tutor_docente_id' => $env['profesor']->id,
            'curso_academico_id' => $env['curso']->id,
            'fecha_inicio' => now()->toDateString(),
            'fecha_fin' => now()->addMonths(3)->toDateString(),
            'horas_acumuladas' => 100,
        ]);

        $this->assertEquals('cerrada', $oferta->fresh()->estado);
        $this->assertEquals('aceptado', SolicitudPractica::where('oferta_id', $oferta->id)->where('alumno_id', $al1->id)->value('estado'));
        $this->assertEquals('aceptado', SolicitudPractica::where('oferta_id', $oferta->id)->where('alumno_id', $al2->id)->value('estado'));
        $this->assertEquals('rechazado', SolicitudPractica::where('oferta_id', $oferta->id)->where('alumno_id', $al3->id)->value('estado'));
    }

    public function test_cerrar_oferta_manualmente_notifica_y_saca_candidatos_no_asignados_como_opciones(): void
    {
        Mail::fake();
        $env = $this->createAcademicSetup();

        $alumnoPendiente = $this->createAlumno('Candidato Pendiente', $env['grupo'], $env['curso']);
        $alumnoAceptado = $this->createAlumno('Candidato Preseleccionado', $env['grupo'], $env['curso']);

        $oferta = OfertaPractica::factory()->create([
            'empresa_id' => $env['empresa']->id,
            'creador_id' => $env['profUser']->id,
            'curso_academico_id' => $env['curso']->id,
            'num_alumnos' => 2,
            'estado' => 'solicitada',
        ]);
        $oferta->grupos()->attach($env['grupo']->id);

        SolicitudPractica::create(['oferta_id' => $oferta->id, 'alumno_id' => $alumnoPendiente->id, 'estado' => 'pendiente']);
        SolicitudPractica::create(['oferta_id' => $oferta->id, 'alumno_id' => $alumnoAceptado->id, 'estado' => 'aceptado']);

        // Editar oferta manualmente a estado cerrada
        $resUpdate = $this->actingAs($env['profUser'])->put(route('ofertas.update', $oferta), [
            'empresa_id' => $env['empresa']->id,
            'especialidad_requerida' => $oferta->especialidad_requerida,
            'num_alumnos' => 2,
            'estado' => 'cerrada',
        ]);
        $resUpdate->assertRedirect();

        // Reciben la notificación de oferta_cerrada ANTES de ser retirados
        $this->assertEquals(1, Notificacion::where('usuario_id', $alumnoPendiente->user_id)->where('tipo', 'oferta_cerrada')->count());
        $this->assertEquals(1, Notificacion::where('usuario_id', $alumnoAceptado->user_id)->where('tipo', 'oferta_cerrada')->count());

        // Y ambos salen de la oferta ('rechazado'), no figurando como opciones en prácticas por grupo ni dashboard
        $this->assertEquals('rechazado', SolicitudPractica::where('oferta_id', $oferta->id)->where('alumno_id', $alumnoPendiente->id)->value('estado'));
        $this->assertEquals('rechazado', SolicitudPractica::where('oferta_id', $oferta->id)->where('alumno_id', $alumnoAceptado->id)->value('estado'));

        $resGrupo = $this->actingAs($env['profUser'])->get(route('practicas.grupos.show', $env['grupo']));
        $resGrupo->assertOk();
        foreach ($resGrupo->viewData('alumnosSinPractica') as $item) {
            $this->assertFalse($item['tiene_oferta_aceptada']);
            $this->assertCount(0, $item['ofertas_aceptadas']);
        }
    }
}
