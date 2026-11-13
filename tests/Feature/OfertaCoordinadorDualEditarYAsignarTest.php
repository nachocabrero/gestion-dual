<?php

namespace Tests\Feature;

use App\Models\Alumno;
use App\Models\CursoAcademico;
use App\Models\Empresa;
use App\Models\Grupo;
use App\Models\OfertaPractica;
use App\Models\Profesor;
use App\Models\SolicitudPractica;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OfertaCoordinadorDualEditarYAsignarTest extends TestCase
{
    use RefreshDatabase;

    private function createCoordinadorDual(): User
    {
        $user = User::factory()->create([
            'name' => 'Coordinador Dual Test',
            'roles' => [User::ROLE_COORDINADOR_DUAL],
            'is_active' => true,
            'registration_status' => User::STATUS_APPROVED,
            'consent_rgpd' => true,
            'consent_rgpd_at' => now(),
        ]);

        return $user;
    }

    private function createProfesor(string $name = 'Profesor Creador'): User
    {
        $user = User::factory()->create([
            'name' => $name,
            'roles' => [User::ROLE_PROFESOR],
            'is_active' => true,
            'registration_status' => User::STATUS_APPROVED,
            'consent_rgpd' => true,
            'consent_rgpd_at' => now(),
        ]);

        Profesor::factory()->create(['user_id' => $user->id]);

        return $user;
    }

    private function createEmpresaUser(): array
    {
        $empresa = Empresa::factory()->create([
            'nombre' => 'Innovaciones Granadinas SL',
            'is_active' => true,
            'admite_alumnos_curso_actual' => true,
        ]);

        $user = User::factory()->create([
            'name' => 'Tutor Empresa',
            'roles' => [User::ROLE_EMPRESA],
            'empresa_id' => $empresa->id,
            'is_active' => true,
            'registration_status' => User::STATUS_APPROVED,
            'consent_rgpd' => true,
            'consent_rgpd_at' => now(),
        ]);

        return [$user, $empresa];
    }

    private function createGrupoWithAlumno(): array
    {
        $curso = CursoAcademico::create([
            'nombre' => '2026-2027',
            'is_active' => true,
            'fecha_inicio' => '2026-09-15',
            'fecha_fin' => '2027-06-30',
        ]);

        $grupo = Grupo::factory()->create([
            'curso_academico_id' => $curso->id,
            'is_active' => true,
        ]);

        $alumnoUser = User::factory()->create([
            'name' => 'Alumno Candidato',
            'email' => 'candidato_' . uniqid() . '@test.com',
            'roles' => [User::ROLE_ALUMNO],
            'is_active' => true,
            'registration_status' => User::STATUS_APPROVED,
            'consent_rgpd' => true,
            'consent_rgpd_at' => now(),
        ]);

        $alumno = Alumno::factory()->create([
            'user_id' => $alumnoUser->id,
            'no_hace_practicas_este_ano' => false,
            'repitiendo_modulos_primero' => false,
        ]);

        $alumno->grupos()->attach($grupo->id, ['curso_academico_id' => $curso->id]);

        return [$grupo, $alumno];
    }

    /**
     * Coordinador dual puede acceder a editar y actualizar una oferta creada por un profesor.
     */
    public function test_coordinador_dual_can_edit_and_update_oferta_created_by_profesor(): void
    {
        $profesor = $this->createProfesor();
        $coordinador = $this->createCoordinadorDual();
        [$empresaUser, $empresa] = $this->createEmpresaUser();

        $oferta = OfertaPractica::factory()->create([
            'empresa_id' => $empresa->id,
            'creador_id' => $profesor->id,
            'creador_type' => User::class,
            'especialidad_requerida' => 'Desarrollador Web Inicial',
            'num_alumnos' => 2,
            'estado' => 'abierta',
        ]);

        // 1. Acceso a formulario de edición
        $editResponse = $this->actingAs($coordinador)->get(route('ofertas.edit', $oferta));
        $editResponse->assertOk();
        $editResponse->assertSee('Desarrollador Web Inicial');

        // 2. Envío de actualización de oferta
        $updateResponse = $this->actingAs($coordinador)->put(route('ofertas.update', $oferta), [
            'empresa_id' => $empresa->id,
            'especialidad_requerida' => 'Desarrollador Web Modificado por Coordinador',
            'num_alumnos' => 4,
            'estado' => 'abierta',
            'descripcion' => 'Actualizado por Coordinación Dual',
        ]);

        $updateResponse->assertRedirect(route('ofertas.show', $oferta));
        $updateResponse->assertSessionHas('success');

        $this->assertDatabaseHas('ofertas_practicas', [
            'id' => $oferta->id,
            'especialidad_requerida' => 'Desarrollador Web Modificado por Coordinador',
            'num_alumnos' => 4,
            'descripcion' => 'Actualizado por Coordinación Dual',
        ]);
    }

    /**
     * Coordinador dual puede acceder a editar y actualizar una oferta creada por una empresa.
     */
    public function test_coordinador_dual_can_edit_and_update_oferta_created_by_empresa(): void
    {
        [$empresaUser, $empresa] = $this->createEmpresaUser();
        $coordinador = $this->createCoordinadorDual();

        $oferta = OfertaPractica::factory()->create([
            'empresa_id' => $empresa->id,
            'creador_id' => $empresaUser->id,
            'creador_type' => User::ROLE_EMPRESA,
            'especialidad_requerida' => 'Soporte Microinformático',
            'num_alumnos' => 1,
            'estado' => 'pendiente',
        ]);

        $editResponse = $this->actingAs($coordinador)->get(route('ofertas.edit', $oferta));
        $editResponse->assertOk();

        $updateResponse = $this->actingAs($coordinador)->put(route('ofertas.update', $oferta), [
            'empresa_id' => $empresa->id,
            'especialidad_requerida' => 'Soporte Microinformático Ampliado',
            'num_alumnos' => 3,
            'estado' => 'abierta',
        ]);

        $updateResponse->assertRedirect(route('ofertas.show', $oferta));
        $updateResponse->assertSessionHas('success');

        $this->assertDatabaseHas('ofertas_practicas', [
            'id' => $oferta->id,
            'especialidad_requerida' => 'Soporte Microinformático Ampliado',
            'num_alumnos' => 3,
            'estado' => 'abierta',
        ]);
    }

    /**
     * Coordinador dual puede acceder a asignar y enviar alumnos a una oferta creada por un profesor.
     */
    public function test_coordinador_dual_can_assign_alumnos_to_oferta_created_by_profesor(): void
    {
        $profesor = $this->createProfesor();
        $coordinador = $this->createCoordinadorDual();
        [$empresaUser, $empresa] = $this->createEmpresaUser();
        [$grupo, $alumno] = $this->createGrupoWithAlumno();

        $oferta = OfertaPractica::factory()->create([
            'empresa_id' => $empresa->id,
            'creador_id' => $profesor->id,
            'creador_type' => User::class,
            'estado' => 'abierta',
        ]);
        $oferta->grupos()->attach($grupo->id);

        // 1. Acceso al formulario de asignación
        $formResponse = $this->actingAs($coordinador)->get(route('ofertas.enviar-form', $oferta));
        $formResponse->assertOk();
        $formResponse->assertSee($alumno->user->name);

        // 2. Asignación del alumno por el coordinador dual
        $assignResponse = $this->actingAs($coordinador)->post(route('ofertas.enviar', $oferta), [
            'alumno_ids' => [$alumno->id],
        ]);

        $assignResponse->assertRedirect(route('ofertas.show', $oferta));
        $assignResponse->assertSessionHas('success');

        $this->assertDatabaseHas('solicitudes_practicas', [
            'oferta_id' => $oferta->id,
            'alumno_id' => $alumno->id,
            'estado' => 'aceptado',
        ]);
    }

    /**
     * Coordinador dual puede acceder a asignar y enviar alumnos a una oferta creada por una empresa.
     */
    public function test_coordinador_dual_can_assign_alumnos_to_oferta_created_by_empresa(): void
    {
        [$empresaUser, $empresa] = $this->createEmpresaUser();
        $coordinador = $this->createCoordinadorDual();
        [$grupo, $alumno] = $this->createGrupoWithAlumno();

        $oferta = OfertaPractica::factory()->create([
            'empresa_id' => $empresa->id,
            'creador_id' => $empresaUser->id,
            'creador_type' => User::ROLE_EMPRESA,
            'estado' => 'abierta',
        ]);
        $oferta->grupos()->attach($grupo->id);

        $formResponse = $this->actingAs($coordinador)->get(route('ofertas.enviar-form', $oferta));
        $formResponse->assertOk();

        $assignResponse = $this->actingAs($coordinador)->post(route('ofertas.enviar', $oferta), [
            'alumno_ids' => [$alumno->id],
        ]);

        $assignResponse->assertRedirect(route('ofertas.show', $oferta));

        $this->assertDatabaseHas('solicitudes_practicas', [
            'oferta_id' => $oferta->id,
            'alumno_id' => $alumno->id,
            'estado' => 'aceptado',
        ]);
    }

    /**
     * En la vista de detalle de la oferta (ofertas.show), el Coordinador Dual ve ambos botones de acción.
     */
    public function test_coordinador_dual_sees_edit_and_assign_buttons_in_ofertas_show(): void
    {
        $profesor = $this->createProfesor();
        $coordinador = $this->createCoordinadorDual();
        [$empresaUser, $empresa] = $this->createEmpresaUser();
        [$grupo, $alumno] = $this->createGrupoWithAlumno();

        $oferta = OfertaPractica::factory()->create([
            'empresa_id' => $empresa->id,
            'creador_id' => $profesor->id,
            'creador_type' => User::class,
            'estado' => 'abierta',
        ]);
        $oferta->grupos()->attach($grupo->id);

        $response = $this->actingAs($coordinador)->get(route('ofertas.show', $oferta));

        $response->assertOk();
        $response->assertSee('Editar oferta');
        $response->assertSee('Asignar alumnos');
    }

    /**
     * Un profesor que NO es el creador ni es coordinador/admin no puede editar la oferta.
     */
    public function test_profesor_who_is_not_creator_cannot_edit_oferta(): void
    {
        $profesorCreador = $this->createProfesor('Profesor Creador');
        $profesorAjeno = $this->createProfesor('Profesor Ajeno');
        [$empresaUser, $empresa] = $this->createEmpresaUser();

        $oferta = OfertaPractica::factory()->create([
            'empresa_id' => $empresa->id,
            'creador_id' => $profesorCreador->id,
            'creador_type' => User::class,
            'estado' => 'abierta',
        ]);

        $editResponse = $this->actingAs($profesorAjeno)->get(route('ofertas.edit', $oferta));
        $editResponse->assertForbidden();

        $updateResponse = $this->actingAs($profesorAjeno)->put(route('ofertas.update', $oferta), [
            'empresa_id' => $empresa->id,
            'especialidad_requerida' => 'Intento No Autorizado',
            'num_alumnos' => 5,
            'estado' => 'abierta',
        ]);
        $updateResponse->assertForbidden();

        // En ofertas.show no debe ver el botón de editar
        $showResponse = $this->actingAs($profesorAjeno)->get(route('ofertas.show', $oferta));
        $showResponse->assertDontSee('Editar oferta');
    }

    /**
     * Coordinador dual puede eliminar una oferta creada por un tercero.
     */
    public function test_coordinador_dual_can_delete_oferta_created_by_third_party(): void
    {
        $profesor = $this->createProfesor();
        $coordinador = $this->createCoordinadorDual();
        [$empresaUser, $empresa] = $this->createEmpresaUser();

        $oferta = OfertaPractica::factory()->create([
            'empresa_id' => $empresa->id,
            'creador_id' => $profesor->id,
            'creador_type' => User::class,
        ]);

        $deleteResponse = $this->actingAs($coordinador)->delete(route('ofertas.destroy', $oferta));

        $deleteResponse->assertRedirect(route('ofertas.index'));
        $deleteResponse->assertSessionHas('success');

        $this->assertDatabaseMissing('ofertas_practicas', ['id' => $oferta->id]);
    }
}
