<?php

namespace Tests\Feature;

use App\Models\Alumno;
use App\Models\CursoAcademico;
use App\Models\Empresa;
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

    private function createStudentUser(string $name = 'Alumno Test', ?string $numeroSeguridadSocial = null): array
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
            'dni' => strtoupper(substr(uniqid(), -8)) . 'Z',
            'numero_seguridad_social' => $numeroSeguridadSocial,
            'tiene_numero_seguridad_social' => ! empty($numeroSeguridadSocial),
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

    public function test_registro_no_exige_numero_seguridad_social_pero_lo_guarda_si_se_introduce(): void
    {
        $ctx = $this->createAcademicContext();

        // 1. Registro sin número SS: válido (no obligatorio en el registro)
        $resSin = $this->post(route('register'), [
            'name' => 'Alumna Sin SS Registro',
            'email' => 'sin_ss_reg@test.es',
            'dni' => '11223344L',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'alumno',
            'grupos' => [$ctx['grupo2']->id],
            'consent_rgpd' => '1',
            'privacy_policy' => '1',
        ]);
        $resSin->assertSessionHasNoErrors();
        $resSin->assertRedirect(route('login'));

        $alumnoSin = Alumno::whereHas('user', fn($q) => $q->where('email', 'sin_ss_reg@test.es'))->firstOrFail();
        $this->assertNull($alumnoSin->numero_seguridad_social);
        $this->assertFalse($alumnoSin->tiene_numero_seguridad_social);
        $this->assertTrue($alumnoSin->faltaNumeroSeguridadSocial());

        // 2. Registro con número SS opcional: se normaliza y guarda
        $resCon = $this->post(route('register'), [
            'name' => 'Alumno Con SS Registro',
            'email' => 'con_ss_reg@test.es',
            'dni' => '22334455M',
            'numero_seguridad_social' => ' 18 12345678 90 ',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'alumno',
            'grupos' => [$ctx['grupo2']->id],
            'consent_rgpd' => '1',
            'privacy_policy' => '1',
        ]);
        $resCon->assertSessionHasNoErrors();
        $resCon->assertRedirect(route('login'));

        $alumnoCon = Alumno::whereHas('user', fn($q) => $q->where('email', 'con_ss_reg@test.es'))->firstOrFail();
        $this->assertSame('181234567890', $alumnoCon->numero_seguridad_social);
        $this->assertTrue($alumnoCon->tiene_numero_seguridad_social);
        $this->assertFalse($alumnoCon->faltaNumeroSeguridadSocial());
    }

    public function test_profile_edit_resalta_obligatoriedad_cuando_falta_y_muestra_confirmacion_cuando_existe(): void
    {
        [$userPendiente, $alumnoPendiente] = $this->createStudentUser('Juan Pendiente SS', null);
        // Incluso si tenía el antiguo check booleano sin número escrito, debe seguir recordándoselo
        $alumnoPendiente->update(['tiene_numero_seguridad_social' => true]);

        $response = $this->actingAs($userPendiente)->get(route('profile.edit'));

        $response->assertOk();
        $response->assertSee('Número de la Seguridad Social (NUSS / NAF)');
        $response->assertSee('Obligatorio rellenar cuanto antes');
        $response->assertSee('Es obligatorio rellenar tu número de afiliación a la Seguridad Social cuanto antes.');
        $response->assertSee('border-amber-400');

        [$userCon, $alumnoCon] = $this->createStudentUser('Ana Con SS', '181234567890');
        $resCon = $this->actingAs($userCon)->get(route('profile.edit'));

        $resCon->assertOk();
        $resCon->assertSee('181234567890');
        $resCon->assertSee('Número de la Seguridad Social registrado');
        $resCon->assertDontSee('Obligatorio rellenar cuanto antes');
    }

    public function test_student_can_save_and_clear_numero_seguridad_social_via_profile_update(): void
    {
        [$user, $alumno] = $this->createStudentUser('Carlos Actualiza SS', null);
        $this->assertNull($alumno->numero_seguridad_social);

        // Formato inválido rechazado
        $badRes = $this->actingAs($user)->patch(route('profile.update'), [
            'name' => $user->name,
            'email' => $user->email,
            'dni' => $alumno->dni,
            'numero_seguridad_social' => '12',
        ]);
        $badRes->assertSessionHasErrors('numero_seguridad_social');

        // Número válido normalizado y guardado
        $response = $this->actingAs($user)->patch(route('profile.update'), [
            'name' => $user->name,
            'email' => $user->email,
            'dni' => $alumno->dni,
            'numero_seguridad_social' => ' 28 98765432 10 ',
        ]);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect(route('profile.edit'));
        $alumno->refresh();
        $this->assertSame('289876543210', $alumno->numero_seguridad_social);
        $this->assertTrue($alumno->tiene_numero_seguridad_social);
    }

    public function test_quick_endpoint_requiere_texto_valido_y_guarda_numero_seguridad_social(): void
    {
        [$user, $alumno] = $this->createStudentUser('Lucia Quick SS', null);

        $failRes = $this->actingAs($user)->post(route('profile.seguridad-social'), [
            'numero_seguridad_social' => '',
        ]);
        $failRes->assertSessionHasErrors('numero_seguridad_social');

        $response = $this->actingAs($user)->post(route('profile.seguridad-social'), [
            'numero_seguridad_social' => '18/55667788/99',
        ]);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect();
        $alumno->refresh();
        $this->assertSame('18/55667788/99', $alumno->numero_seguridad_social);
        $this->assertTrue($alumno->tiene_numero_seguridad_social);
    }

    public function test_recordatorio_insistente_en_dashboard_y_navegacion_hasta_que_rellena_numero(): void
    {
        [$user, $alumno] = $this->createStudentUser('Pedro Dashboard SS', null);

        // En dashboard: tarjeta insistente con formulario de guardado
        $dashRes = $this->actingAs($user)->get(route('dashboard'));
        $dashRes->assertOk();
        $dashRes->assertSee('Introduce tu Número de la Seguridad Social');
        $dashRes->assertSee('Obligatorio rellenar cuanto antes');
        $dashRes->assertSee('Guardar número');

        // En otras secciones (ofertas, notificaciones): barra persistente global en layout
        $ofertasRes = $this->actingAs($user)->get(route('ofertas.index'));
        $ofertasRes->assertOk();
        $ofertasRes->assertSee('Recordatorio obligatorio: aún no has introducido tu Número de la Seguridad Social.');
        $ofertasRes->assertSee('Rellenar ahora');

        // Tras rellenar el número, desaparecen ambos recordatorios
        $alumno->update(['numero_seguridad_social' => '180011223344']);
        $user->unsetRelation('alumno');

        $dashOk = $this->actingAs($user)->get(route('dashboard'));
        $dashOk->assertOk();
        $dashOk->assertDontSee('Introduce tu Número de la Seguridad Social');

        $ofertasOk = $this->actingAs($user)->get(route('ofertas.index'));
        $ofertasOk->assertOk();
        $ofertasOk->assertDontSee('Recordatorio obligatorio: aún no has introducido tu Número de la Seguridad Social.');
    }

    public function test_admin_crud_y_alumnos_show_gestionan_numero_seguridad_social_como_texto(): void
    {
        $admin = $this->createAdminUser();
        $ctx = $this->createAcademicContext();

        // Crear alumno con número SS
        $storeRes = $this->actingAs($admin)->post(route('alumnos.store'), [
            'name' => 'Nuevo Alumno SS',
            'email' => 'nuevo_ss@test.com',
            'dni' => '77889900G',
            'numero_seguridad_social' => '41 00112233 44',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'grupos_ids' => [$ctx['grupo1']->id],
        ]);

        $storeRes->assertRedirect(route('alumnos.index'));
        $alumno = Alumno::whereHas('user', fn($q) => $q->where('email', 'nuevo_ss@test.com'))->firstOrFail();
        $this->assertSame('410011223344', $alumno->numero_seguridad_social);
        $this->assertTrue($alumno->tiene_numero_seguridad_social);

        // Vista detalle muestra el número cuando existe
        $showRes = $this->actingAs($admin)->get(route('alumnos.show', $alumno));
        $showRes->assertOk();
        $showRes->assertSee('410011223344');
        $showRes->assertDontSee('Pendiente • Número de la Seguridad Social');

        // Actualizar vaciando el número vuelve a marcar pendiente
        $updateRes = $this->actingAs($admin)->put(route('alumnos.update', $alumno), [
            'name' => 'Nuevo Alumno SS Editado',
            'email' => 'nuevo_ss@test.com',
            'dni' => '77889900G',
            'numero_seguridad_social' => '',
            'grupos_ids' => [$ctx['grupo1']->id],
        ]);

        $updateRes->assertRedirect(route('alumnos.show', $alumno));
        $alumno->refresh();
        $this->assertNull($alumno->numero_seguridad_social);
        $this->assertFalse($alumno->tiene_numero_seguridad_social);

        $showPending = $this->actingAs($admin)->get(route('alumnos.show', $alumno));
        $showPending->assertOk();
        $showPending->assertSee('Pendiente • Número de la Seguridad Social');
        $showPending->assertSee('Guardar número');
    }

    public function test_numero_seguridad_social_oculto_en_json_y_restringido_frente_a_terceros(): void
    {
        [$studentUser, $alumno] = $this->createStudentUser('Alumno Privado SS', '281122334455');
        [$otherStudentUser] = $this->createStudentUser('Otro Alumno SS', null);
        $empresa = Empresa::factory()->create(['is_active' => true]);
        $empresaUser = User::factory()->create([
            'roles' => [User::ROLE_EMPRESA],
            'empresa_id' => $empresa->id,
            'is_active' => true,
            'consent_rgpd' => true,
            'consent_rgpd_at' => now(),
        ]);
        $admin = $this->createAdminUser();

        $this->assertArrayNotHasKey('numero_seguridad_social', $alumno->toArray());
        $this->assertTrue($alumno->puedeVerNumeroSeguridadSocial($studentUser));
        $this->assertTrue($alumno->puedeVerNumeroSeguridadSocial($admin));
        $this->assertFalse($alumno->puedeVerNumeroSeguridadSocial($otherStudentUser));
        $this->assertFalse($alumno->puedeVerNumeroSeguridadSocial($empresaUser));
        $this->assertFalse($alumno->puedeVerNumeroSeguridadSocial(null));
    }
}
