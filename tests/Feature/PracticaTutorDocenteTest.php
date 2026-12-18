<?php

namespace Tests\Feature;

use App\Models\Alumno;
use App\Models\CursoAcademico;
use App\Models\Empresa;
use App\Models\Grupo;
use App\Models\OfertaPractica;
use App\Models\Practica;
use App\Models\Profesor;
use App\Models\SolicitudPractica;
use App\Models\TutorLaboral;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PracticaTutorDocenteTest extends TestCase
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

    private function createCoordinador(): User
    {
        return User::factory()->create([
            'name' => 'Coord User',
            'email' => 'coord_' . uniqid() . '@test.com',
            'roles' => [User::ROLE_COORDINADOR_DUAL],
            'is_active' => true,
            'consent_rgpd' => true,
            'consent_rgpd_at' => now(),
        ]);
    }

    private function createProfesor(string $name = 'Profesor Docente', bool $isActive = true): Profesor
    {
        $user = User::factory()->create([
            'name' => $name,
            'email' => 'prof_' . uniqid() . '@test.com',
            'roles' => [User::ROLE_PROFESOR],
            'is_active' => $isActive,
            'consent_rgpd' => true,
            'consent_rgpd_at' => now(),
        ]);

        return Profesor::factory()->create([
            'user_id' => $user->id,
        ]);
    }

    private function createAlumno(string $name = 'Alumno Test'): Alumno
    {
        $user = User::factory()->create([
            'name' => $name,
            'email' => 'alumno_' . uniqid() . '@test.com',
            'roles' => [User::ROLE_ALUMNO],
            'is_active' => true,
            'consent_rgpd' => true,
            'consent_rgpd_at' => now(),
        ]);

        return Alumno::factory()->create(['user_id' => $user->id]);
    }

    public function test_practica_create_view_renders_tutor_docente_select(): void
    {
        $admin = $this->createAdmin();
        $profActivo = $this->createProfesor('Profesor Activo', true);
        $profInactivo = $this->createProfesor('Profesor Inactivo', false);

        $response = $this->actingAs($admin)->get(route('practicas.create'));

        $response->assertOk();
        $response->assertSee('Tutor Docente (Profesor)');
        $response->assertSee($profActivo->user->name);
        $response->assertDontSee($profInactivo->user->name);
    }

    public function test_cannot_store_practica_without_tutor_docente(): void
    {
        $countBefore = Practica::count();
        $admin = $this->createAdmin();
        $alumno = $this->createAlumno();
        $empresa = Empresa::factory()->create();
        $curso = CursoAcademico::factory()->create();

        $response = $this->actingAs($admin)->post(route('practicas.store'), [
            'alumno_id' => $alumno->id,
            'empresa_id' => $empresa->id,
            'curso_academico_id' => $curso->id,
            'fecha_inicio' => now()->toDateString(),
            'fecha_fin' => now()->addMonths(3)->toDateString(),
            'horas_acumuladas' => 100,
            'convenio_firmado' => true,
        ]);

        $response->assertSessionHasErrors('tutor_docente_id');
        $this->assertDatabaseCount('practicas', $countBefore);
    }

    public function test_can_store_practica_with_valid_tutor_docente(): void
    {
        $admin = $this->createAdmin();
        $alumno = $this->createAlumno();
        $empresa = Empresa::factory()->create();
        $curso = CursoAcademico::factory()->create();
        $profesor = $this->createProfesor();

        $response = $this->actingAs($admin)->post(route('practicas.store'), [
            'alumno_id' => $alumno->id,
            'empresa_id' => $empresa->id,
            'tutor_docente_id' => $profesor->id,
            'curso_academico_id' => $curso->id,
            'fecha_inicio' => now()->toDateString(),
            'fecha_fin' => now()->addMonths(3)->toDateString(),
            'horas_acumuladas' => 100,
            'convenio_firmado' => true,
        ]);

        $response->assertRedirect(route('practicas.index'));
        $this->assertDatabaseHas('practicas', [
            'alumno_id' => $alumno->id,
            'empresa_id' => $empresa->id,
            'tutor_docente_id' => $profesor->id,
        ]);
    }

    public function test_cannot_update_practica_without_tutor_docente(): void
    {
        $admin = $this->createAdmin();
        $profesor = $this->createProfesor();
        $practica = Practica::factory()->create([
            'tutor_docente_id' => $profesor->id,
            'convenio_firmado' => false,
        ]);

        $response = $this->actingAs($admin)->put(route('practicas.update', $practica), [
            'alumno_id' => $practica->alumno_id,
            'empresa_id' => $practica->empresa_id,
            'curso_academico_id' => $practica->curso_academico_id,
            'fecha_inicio' => $practica->fecha_inicio->toDateString(),
            'fecha_fin' => $practica->fecha_fin?->toDateString() ?? now()->addMonth()->toDateString(),
            'horas_acumuladas' => 200,
            'convenio_firmado' => true,
            // tutor_docente_id omitido
        ]);

        $response->assertSessionHasErrors('tutor_docente_id');
    }

    public function test_oferta_show_modal_renders_tutor_docente_selector(): void
    {
        $coordinador = $this->createCoordinador();
        $profesor = $this->createProfesor('Profesor Asignable');
        $empresa = Empresa::factory()->create();
        $oferta = OfertaPractica::factory()->create([
            'empresa_id' => $empresa->id,
            'estado' => 'solicitada',
            'num_alumnos' => 2,
        ]);

        $response = $this->actingAs($coordinador)->get(route('ofertas.show', $oferta));

        $response->assertOk();
        $response->assertSee('Tutor docente asignado');
        $response->assertSee($profesor->user->name);
    }

    public function test_cannot_formalizar_oferta_without_tutor_docente(): void
    {
        $coordinador = $this->createCoordinador();
        $empresa = Empresa::factory()->create();
        $curso = CursoAcademico::factory()->create(['is_active' => true]);
        $oferta = OfertaPractica::factory()->create([
            'empresa_id' => $empresa->id,
            'estado' => 'solicitada',
            'num_alumnos' => 1,
            'curso_academico_id' => $curso->id,
        ]);
        $alumno = $this->createAlumno();
        SolicitudPractica::factory()->create([
            'oferta_id' => $oferta->id,
            'alumno_id' => $alumno->id,
            'estado' => 'aceptado',
        ]);

        $countBefore = Practica::count();
        $response = $this->actingAs($coordinador)->post(route('ofertas.formalizar-practicas', $oferta), [
            'alumno_ids' => [$alumno->id],
            // tutor_docente_id omitido
        ]);

        $response->assertSessionHasErrors('tutor_docente_id');
        $this->assertDatabaseCount('practicas', $countBefore);
        $this->assertSame('solicitada', $oferta->fresh()->estado);
    }

    public function test_formalizar_oferta_with_tutor_docente_assigns_it_to_practica(): void
    {
        $coordinador = $this->createCoordinador();
        $profesor = $this->createProfesor('Tutor Responsable');
        $empresa = Empresa::factory()->create();
        $curso = CursoAcademico::factory()->create(['is_active' => true]);
        $oferta = OfertaPractica::factory()->create([
            'empresa_id' => $empresa->id,
            'estado' => 'solicitada',
            'num_alumnos' => 1,
            'curso_academico_id' => $curso->id,
        ]);
        $alumno = $this->createAlumno();
        SolicitudPractica::factory()->create([
            'oferta_id' => $oferta->id,
            'alumno_id' => $alumno->id,
            'estado' => 'aceptado',
        ]);

        $response = $this->actingAs($coordinador)->post(route('ofertas.formalizar-practicas', $oferta), [
            'alumno_ids' => [$alumno->id],
            'tutor_docente_id' => $profesor->id,
            'horas_acumuladas' => 400,
        ]);

        $response->assertRedirect(route('ofertas.show', $oferta));
        $this->assertDatabaseHas('practicas', [
            'oferta_id' => $oferta->id,
            'alumno_id' => $alumno->id,
            'tutor_docente_id' => $profesor->id,
        ]);
        $this->assertSame('cerrada', $oferta->fresh()->estado);
    }

    public function test_practica_show_displays_tutor_docente_details(): void
    {
        $admin = $this->createAdmin();
        $profesor = $this->createProfesor('Ignacio Cabrero Tutor');
        $practica = Practica::factory()->create([
            'tutor_docente_id' => $profesor->id,
            'convenio_firmado' => false,
        ]);

        $response = $this->actingAs($admin)->get(route('practicas.show', $practica));

        $response->assertOk();
        $response->assertSee('Tutoría Docente del Centro');
        $response->assertSee('Ignacio Cabrero Tutor');
        $response->assertSee($profesor->user->email);
    }
}
