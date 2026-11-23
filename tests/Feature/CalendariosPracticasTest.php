<?php

namespace Tests\Feature;

use App\Models\CalendarioPractica;
use App\Models\CursoAcademico;
use App\Models\Empresa;
use App\Models\OfertaPractica;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CalendariosPracticasTest extends TestCase
{
    use RefreshDatabase;

    private function createAcademicCourse(bool $active = true): CursoAcademico
    {
        return CursoAcademico::create([
            'nombre' => '2026/2027',
            'fecha_inicio' => '2026-09-15',
            'fecha_fin' => '2027-06-22',
            'is_active' => $active,
        ]);
    }

    private function createAdminUser(): User
    {
        return User::factory()->create([
            'roles' => [User::ROLE_ADMIN],
            'is_active' => true,
            'registration_status' => User::STATUS_APPROVED,
            'consent_rgpd' => true,
            'consent_rgpd_at' => now(),
        ]);
    }

    private function createCoordinadorUser(): User
    {
        return User::factory()->create([
            'roles' => [User::ROLE_COORDINADOR_DUAL],
            'is_active' => true,
            'registration_status' => User::STATUS_APPROVED,
            'consent_rgpd' => true,
            'consent_rgpd_at' => now(),
        ]);
    }

    private function createAlumnoUser(): User
    {
        return User::factory()->create([
            'roles' => [User::ROLE_ALUMNO],
            'is_active' => true,
            'registration_status' => User::STATUS_APPROVED,
            'consent_rgpd' => true,
            'consent_rgpd_at' => now(),
        ]);
    }

    public function test_coordinador_and_admin_can_view_calendarios_index(): void
    {
        $curso = $this->createAcademicCourse();
        $admin = $this->createAdminUser();
        $coordinador = $this->createCoordinadorUser();

        $calendario = CalendarioPractica::factory()->create([
            'curso_academico_id' => $curso->id,
            'nombre' => 'Turno Mañana Ordinario 2026/2027',
            'horas_diarias' => 7.00,
            'horas_totales' => 380,
        ]);

        $responseAdmin = $this->actingAs($admin)->get(route('calendarios-practicas.index'));
        $responseAdmin->assertOk();
        $responseAdmin->assertSee('Turno Mañana Ordinario 2026/2027');
        $responseAdmin->assertSee('380');

        $responseCoord = $this->actingAs($coordinador)->get(route('calendarios-practicas.index'));
        $responseCoord->assertOk();
        $responseCoord->assertSee('Turno Mañana Ordinario 2026/2027');
    }

    public function test_non_authorized_user_cannot_access_calendarios(): void
    {
        $this->createAcademicCourse();
        $alumno = $this->createAlumnoUser();

        $response = $this->actingAs($alumno)->get(route('calendarios-practicas.index'));
        $response->assertForbidden();

        $responseCreate = $this->actingAs($alumno)->get(route('calendarios-practicas.create'));
        $responseCreate->assertForbidden();
    }

    public function test_admin_can_create_calendario_practica(): void
    {
        $curso = $this->createAcademicCourse();
        $admin = $this->createAdminUser();

        $data = [
            'curso_academico_id' => $curso->id,
            'nombre' => 'Calendario FCT Marzo 2027',
            'fecha_inicio' => '2027-03-15',
            'fecha_fin' => '2027-06-15',
            'horas_diarias' => '7.0',
            'horas_totales' => 370,
            'descripcion' => 'Calendario para alumnado de 2º curso en periodo ordinario de FCT.',
            'is_active' => '1',
        ];

        $response = $this->actingAs($admin)->post(route('calendarios-practicas.store'), $data);
        $response->assertRedirect(route('calendarios-practicas.index', ['curso_academico_id' => $curso->id]));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('calendarios_practicas', [
            'curso_academico_id' => $curso->id,
            'nombre' => 'Calendario FCT Marzo 2027',
            'horas_totales' => 370,
            'horas_diarias' => 7.00,
            'is_active' => true,
        ]);
    }

    public function test_validation_fails_if_required_fields_missing_or_end_before_start(): void
    {
        $curso = $this->createAcademicCourse();
        $admin = $this->createAdminUser();

        $response = $this->actingAs($admin)->post(route('calendarios-practicas.store'), [
            'curso_academico_id' => $curso->id,
            'nombre' => '',
            'fecha_inicio' => '2027-06-15',
            'fecha_fin' => '2027-03-15', // Anterior a fecha_inicio
            'horas_diarias' => '',
            'horas_totales' => '',
        ]);

        $response->assertSessionHasErrors(['nombre', 'fecha_fin', 'horas_diarias', 'horas_totales']);
    }

    public function test_admin_can_update_calendario(): void
    {
        $curso = $this->createAcademicCourse();
        $admin = $this->createAdminUser();

        $calendario = CalendarioPractica::factory()->create([
            'curso_academico_id' => $curso->id,
            'nombre' => 'Calendario Original',
            'horas_totales' => 350,
        ]);

        $response = $this->actingAs($admin)->put(route('calendarios-practicas.update', $calendario), [
            'curso_academico_id' => $curso->id,
            'nombre' => 'Calendario Actualizado',
            'fecha_inicio' => '2027-03-20',
            'fecha_fin' => '2027-06-20',
            'horas_diarias' => 8.0,
            'horas_totales' => 400,
            'is_active' => '1',
        ]);

        $response->assertRedirect(route('calendarios-practicas.index', ['curso_academico_id' => $curso->id]));
        $this->assertDatabaseHas('calendarios_practicas', [
            'id' => $calendario->id,
            'nombre' => 'Calendario Actualizado',
            'horas_totales' => 400,
        ]);
    }

    public function test_admin_can_delete_calendario_when_not_in_use(): void
    {
        $curso = $this->createAcademicCourse();
        $admin = $this->createAdminUser();

        $calendario = CalendarioPractica::factory()->create([
            'curso_academico_id' => $curso->id,
        ]);

        $response = $this->actingAs($admin)->delete(route('calendarios-practicas.destroy', $calendario));
        $response->assertRedirect(route('calendarios-practicas.index', ['curso_academico_id' => $curso->id]));
        $this->assertDatabaseMissing('calendarios_practicas', ['id' => $calendario->id]);
    }

    public function test_cannot_delete_calendario_if_assigned_to_offers(): void
    {
        $curso = $this->createAcademicCourse();
        $admin = $this->createAdminUser();
        $empresa = Empresa::factory()->create();

        $calendario = CalendarioPractica::factory()->create(['curso_academico_id' => $curso->id]);

        OfertaPractica::create([
            'empresa_id' => $empresa->id,
            'creador_id' => $admin->id,
            'creador_type' => User::class,
            'especialidad_requerida' => 'Informática',
            'num_alumnos' => 2,
            'estado' => 'solicitada',
            'curso_academico_id' => $curso->id,
            'calendario_practica_id' => $calendario->id,
        ]);

        $response = $this->actingAs($admin)->delete(route('calendarios-practicas.destroy', $calendario));
        $response->assertSessionHas('error');
        $this->assertDatabaseHas('calendarios_practicas', ['id' => $calendario->id]);
    }

    public function test_creating_offer_with_calendario_persists_association_and_shows_estimated_calendar(): void
    {
        $curso = $this->createAcademicCourse();
        $admin = $this->createAdminUser();
        $empresa = Empresa::factory()->create();

        $calendario = CalendarioPractica::factory()->create([
            'curso_academico_id' => $curso->id,
            'nombre' => 'Calendario Dual Primavera 2027',
            'fecha_inicio' => '2027-03-01',
            'fecha_fin' => '2027-06-30',
            'horas_diarias' => 7.00,
            'horas_totales' => 420,
        ]);

        $response = $this->actingAs($admin)->post(route('ofertas.store'), [
            'empresa_id' => $empresa->id,
            'especialidad_requerida' => 'Desarrollo de Software',
            'num_alumnos' => 2,
            'calendario_practica_id' => $calendario->id,
            'curso_academico_id' => $curso->id,
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('ofertas_practicas', [
            'empresa_id' => $empresa->id,
            'calendario_practica_id' => $calendario->id,
            'curso_academico_id' => $curso->id,
        ]);

        $oferta = OfertaPractica::where('calendario_practica_id', $calendario->id)->first();

        // Check show view contains estimated calendar information and notice
        $showResponse = $this->actingAs($admin)->get(route('ofertas.show', $oferta));
        $showResponse->assertOk();
        $showResponse->assertSee('Calendario estimado de prácticas');
        $showResponse->assertSee('Calendario Dual Primavera 2027');
        $showResponse->assertSee('01/03/2027');
        $showResponse->assertSee('30/06/2027');
        $showResponse->assertSee('7');
        $showResponse->assertSee('420 horas');
        $showResponse->assertSee('Puede sufrir cambios o adaptarse al formalizar las prácticas');

        // Check shared view contains estimated calendar information and notice
        $sharedResponse = $this->get(route('ofertas.compartida', $oferta->token));
        $sharedResponse->assertOk();
        $sharedResponse->assertSee('Calendario estimado de prácticas');
        $sharedResponse->assertSee('Calendario Dual Primavera 2027');
        $sharedResponse->assertSee('01/03/2027');
        $sharedResponse->assertSee('30/06/2027');
        $sharedResponse->assertSee('Fechas y horario orientativos sujetos a formalización');
    }
}
