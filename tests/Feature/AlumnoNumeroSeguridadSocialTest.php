<?php

namespace Tests\Feature;

use App\Models\Alumno;
use App\Models\CursoAcademico;
use App\Models\Grupo;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AlumnoNumeroSeguridadSocialTest extends TestCase
{
    use RefreshDatabase;

    private function createAcademicContext(): array
    {
        $curso = CursoAcademico::factory()->create([
            'nombre' => '2026-2027',
            'fecha_inicio' => '2026-09-15',
            'fecha_fin' => '2027-06-30',
            'is_active' => true,
        ]);

        $grupo1 = Grupo::factory()->create([
            'nombre' => '1º DAW Mañana',
            'numero' => 1,
            'curso_academico_id' => $curso->id,
            'is_active' => true,
        ]);

        $grupo2 = Grupo::factory()->create([
            'nombre' => '2º DAW Mañana',
            'numero' => 2,
            'curso_academico_id' => $curso->id,
            'is_active' => true,
        ]);

        return compact('curso', 'grupo1', 'grupo2');
    }

    private function createStudentUser(string $name = 'Alumno Test', bool $tieneSeguridadSocial = false): array
    {
        $user = User::factory()->create([
            'name' => $name,
            'email' => 'alumno_' . uniqid() . '@test.com',
            'roles' => [User::ROLE_ALUMNO],
            'is_active' => true,
            'registration_status' => User::STATUS_APPROVED,
            'consent_rgpd' => true,
            'consent_rgpd_at' => now(),
        ]);

        $alumno = Alumno::create([
            'user_id' => $user->id,
            'tiene_numero_seguridad_social' => $tieneSeguridadSocial,
        ]);

        return [$user, $alumno];
    }

    private function createAdminUser(): User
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

    public function test_profile_edit_displays_highlighted_check_with_clarification_when_not_marked(): void
    {
        [$user, $alumno] = $this->createStudentUser('Juan Pendiente SS', false);

        $response = $this->actingAs($user)->get(route('profile.edit'));

        $response->assertOk();
        $response->assertSee('Tengo número de la seguridad social');
        $response->assertSee('Confirmo que tengo número de seguridad social. Sin ese número es imposible que haga las prácticas. Marco esto cuando ya lo tengo.');
        $response->assertSee('border-amber-400');
    }

    public function test_profile_edit_displays_unhighlighted_informative_check_without_clarification_when_marked(): void
    {
        [$user, $alumno] = $this->createStudentUser('Ana Con SS', true);

        $response = $this->actingAs($user)->get(route('profile.edit'));

        $response->assertOk();
        $response->assertSee('Tengo número de la seguridad social');
        // Cuando ya está marcado, la aclaración larga se omite
        $response->assertDontSee('Confirmo que tengo número de seguridad social. Sin ese número es imposible que haga las prácticas. Marco esto cuando ya lo tengo.');
    }

    public function test_student_can_mark_seguridad_social_via_profile_update(): void
    {
        [$user, $alumno] = $this->createStudentUser('Carlos Actualiza SS', false);
        $this->assertFalse($alumno->tiene_numero_seguridad_social);

        $response = $this->actingAs($user)->patch(route('profile.update'), [
            'name' => $user->name,
            'email' => $user->email,
            'dni' => '66778899F',
            'tiene_numero_seguridad_social' => '1',
        ]);

        $response->assertRedirect(route('profile.edit'));
        $alumno->refresh();
        $this->assertTrue($alumno->tiene_numero_seguridad_social);
    }

    public function test_student_can_confirm_seguridad_social_via_quick_endpoint(): void
    {
        [$user, $alumno] = $this->createStudentUser('Lucia Quick SS', false);

        $response = $this->actingAs($user)->post(route('profile.seguridad-social'));

        $response->assertRedirect();
        $alumno->refresh();
        $this->assertTrue($alumno->tiene_numero_seguridad_social);
    }

    public function test_dashboard_displays_highlighted_banner_when_seguridad_social_is_pending(): void
    {
        [$user, $alumno] = $this->createStudentUser('Pedro Dashboard SS', false);

        $response = $this->actingAs($user)->get(route('dashboard'));

        $response->assertOk();
        $response->assertSee('Tengo número de la seguridad social');
        $response->assertSee('Confirmo que tengo número de seguridad social. Sin ese número es imposible que haga las prácticas. Marco esto cuando ya lo tengo.');
        $response->assertSee('Confirmar: Ya lo tengo');
    }

    public function test_dashboard_does_not_display_highlighted_banner_when_seguridad_social_is_marked(): void
    {
        [$user, $alumno] = $this->createStudentUser('Elena Ya Con SS', true);

        $response = $this->actingAs($user)->get(route('dashboard'));

        $response->assertOk();
        $response->assertDontSee('Confirmar: Ya lo tengo');
        $response->assertDontSee('Confirmo que tengo número de seguridad social. Sin ese número es imposible que haga las prácticas. Marco esto cuando ya lo tengo.');
    }

    public function test_alumno_show_displays_conditional_seguridad_social_state(): void
    {
        [$userPending, $alumnoPending] = $this->createStudentUser('Alumno Sin SS', false);
        [$userConfirmed, $alumnoConfirmed] = $this->createStudentUser('Alumno Con SS', true);
        $admin = $this->createAdminUser();

        // 1. Vista de alumno pendiente
        $resPending = $this->actingAs($admin)->get(route('alumnos.show', $alumnoPending));
        $resPending->assertOk();
        $resPending->assertSee('Confirmo que tengo número de seguridad social. Sin ese número es imposible que haga las prácticas. Marco esto cuando ya lo tengo.');
        $resPending->assertSee('Pendiente • Número de la Seguridad Social');

        // 2. Vista de alumno confirmado
        $resConfirmed = $this->actingAs($admin)->get(route('alumnos.show', $alumnoConfirmed));
        $resConfirmed->assertOk();
        $resConfirmed->assertSee('Tengo número de la seguridad social');
        $resConfirmed->assertDontSee('Pendiente • Número de la Seguridad Social');
    }

    public function test_admin_can_store_and_update_alumno_with_seguridad_social(): void
    {
        $admin = $this->createAdminUser();
        $ctx = $this->createAcademicContext();

        // Crear alumno con SS marcado
        $storeRes = $this->actingAs($admin)->post(route('alumnos.store'), [
            'name' => 'Nuevo Alumno SS',
            'email' => 'nuevo_ss@test.com',
            'dni' => '77889900G',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'grupos_ids' => [$ctx['grupo1']->id],
            'tiene_numero_seguridad_social' => '1',
        ]);

        $storeRes->assertRedirect(route('alumnos.index'));
        $alumno = Alumno::whereHas('user', fn($q) => $q->where('email', 'nuevo_ss@test.com'))->firstOrFail();
        $this->assertTrue($alumno->tiene_numero_seguridad_social);

        // Actualizar desmarcando SS
        $updateRes = $this->actingAs($admin)->put(route('alumnos.update', $alumno), [
            'name' => 'Nuevo Alumno SS Editado',
            'email' => 'nuevo_ss@test.com',
            'dni' => '77889900G',
            'grupos_ids' => [$ctx['grupo1']->id],
            'tiene_numero_seguridad_social' => '0',
        ]);

        $updateRes->assertRedirect(route('alumnos.show', $alumno));
        $alumno->refresh();
        $this->assertFalse($alumno->tiene_numero_seguridad_social);
    }

    public function test_migration_logic_marks_second_year_students_with_first_year_practices(): void
    {
        $ctx = $this->createAcademicContext();

        // Alumno 1: De 2º curso con prácticas de 1º (debe marcarse)
        [$user1, $alumno1] = $this->createStudentUser('Alumno 2º Con Prácticas 1º', false);
        $alumno1->grupos()->attach($ctx['grupo2']->id, ['curso_academico_id' => $ctx['curso']->id]);
        $alumno1->update([
            'empresa_practicas_primero' => 'Empresa Uno SL',
            'horas_practicas_primero' => 200,
            'sin_practicas_primero' => false,
        ]);

        // Alumno 2: De 2º curso SIN prácticas de 1º (no debe marcarse)
        [$user2, $alumno2] = $this->createStudentUser('Alumno 2º Sin Prácticas 1º', false);
        $alumno2->grupos()->attach($ctx['grupo2']->id, ['curso_academico_id' => $ctx['curso']->id]);
        $alumno2->update([
            'sin_practicas_primero' => true,
            'horas_practicas_primero' => 0,
        ]);

        // Alumno 3: De 1º curso (no debe marcarse)
        [$user3, $alumno3] = $this->createStudentUser('Alumno 1º Curso', false);
        $alumno3->grupos()->attach($ctx['grupo1']->id, ['curso_academico_id' => $ctx['curso']->id]);

        // Ejecutar lógica de actualización de la migración
        $alumnos = Alumno::with(['grupos', 'practicas'])->get();
        foreach ($alumnos as $alumno) {
            if ($alumno->esSegundoCurso() && ($alumno->haRealizadoPracticasPrimero() || $alumno->practicas()->exists())) {
                $alumno->update(['tiene_numero_seguridad_social' => true]);
            }
        }

        $this->assertTrue($alumno1->fresh()->tiene_numero_seguridad_social);
        $this->assertFalse($alumno2->fresh()->tiene_numero_seguridad_social);
        $this->assertFalse($alumno3->fresh()->tiene_numero_seguridad_social);
    }
}
