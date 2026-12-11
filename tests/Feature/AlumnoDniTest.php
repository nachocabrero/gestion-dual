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
use Illuminate\Support\Str;
use Tests\TestCase;

class AlumnoDniTest extends TestCase
{
    use RefreshDatabase;

    private function createAcademicContext(): array
    {
        $curso = CursoAcademico::firstOrCreate(
            ['is_active' => true],
            ['nombre' => '2026-2027', 'fecha_inicio' => '2026-09-01', 'fecha_fin' => '2027-06-30']
        );
        $familia = Familia::firstOrCreate(['codigo' => 'INF_DNI'], ['nombre' => 'Informática DNI', 'is_active' => true]);
        $ciclo = Ciclo::firstOrCreate(['codigo' => 'DAW_DNI'], ['nombre' => 'DAW DNI', 'grado' => 'superior', 'familia_id' => $familia->id, 'is_active' => true]);
        $linea = Linea::create(['ciclo_id' => $ciclo->id, 'nombre' => 'Mañana DNI', 'turno' => 'manana', 'is_active' => true]);
        $grupo = Grupo::create([
            'linea_id' => $linea->id,
            'curso_academico_id' => $curso->id,
            'numero' => 2,
            'nombre' => '2º DAW DNI',
            'is_active' => true,
        ]);

        return compact('curso', 'familia', 'ciclo', 'linea', 'grupo');
    }

    public function test_dni_es_obligatorio_en_registro_perfil_y_crud_de_alumnos(): void
    {
        $ctx = $this->createAcademicContext();

        // 1. Registro sin DNI falla
        $regFail = $this->post(route('register'), [
            'name' => 'Alumno Registro Sin DNI',
            'email' => 'reg_sindni@test.es',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'alumno',
            'grupos' => [$ctx['grupo']->id],
            'consent_rgpd' => '1',
            'privacy_policy' => '1',
        ]);
        $regFail->assertSessionHasErrors('dni');

        // Registro con DNI con espacios/minúsculas normaliza y guarda
        $regOk = $this->post(route('register'), [
            'name' => 'Alumno Registro Con DNI',
            'email' => 'reg_condni@test.es',
            'dni' => ' 12345678z ',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'alumno',
            'grupos' => [$ctx['grupo']->id],
            'consent_rgpd' => '1',
            'privacy_policy' => '1',
        ]);
        $regOk->assertRedirect(route('login'));
        $regUser = User::where('email', 'reg_condni@test.es')->firstOrFail();
        $this->assertSame('12345678Z', $regUser->alumno->dni);

        // 2. Perfil de alumno: DNI obligatorio en profile.update
        $regUser->update(['is_active' => true, 'registration_status' => User::STATUS_APPROVED]);
        $profFail = $this->actingAs($regUser)->patch(route('profile.update'), [
            'name' => $regUser->name,
            'email' => $regUser->email,
            'dni' => '',
        ]);
        $profFail->assertSessionHasErrors('dni');

        $profOk = $this->actingAs($regUser)->patch(route('profile.update'), [
            'name' => $regUser->name,
            'email' => $regUser->email,
            'dni' => 'y7654321x',
        ]);
        $profOk->assertSessionHasNoErrors();
        $profOk->assertRedirect(route('profile.edit'));
        $this->assertSame('Y7654321X', $regUser->alumno->fresh()->dni);

        // 3. Perfil de profesor NO requiere DNI de alumno
        $profesorUser = User::factory()->create([
            'roles' => [User::ROLE_PROFESOR],
            'is_active' => true,
            'consent_rgpd' => true,
            'consent_rgpd_at' => now(),
        ]);
        Profesor::create(['user_id' => $profesorUser->id]);
        $profesorOk = $this->actingAs($profesorUser)->patch(route('profile.update'), [
            'name' => 'Profesor Actualizado',
            'email' => $profesorUser->email,
        ]);
        $profesorOk->assertSessionHasNoErrors();

        // 4. CRUD Admin: store y update exigen DNI y unicidad entre alumnos
        $admin = User::factory()->create(['roles' => [User::ROLE_ADMIN], 'is_active' => true]);

        $storeFail = $this->actingAs($admin)->post(route('alumnos.store'), [
            'name' => 'Alumno Admin Sin DNI',
            'email' => 'admin_sindni@test.es',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'grupos_ids' => [$ctx['grupo']->id],
        ]);
        $storeFail->assertSessionHasErrors('dni');

        $storeOk = $this->actingAs($admin)->post(route('alumnos.store'), [
            'name' => 'Alumno Admin Con DNI',
            'email' => 'admin_condni@test.es',
            'dni' => 'x9988776m',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'grupos_ids' => [$ctx['grupo']->id],
        ]);
        $storeOk->assertRedirect(route('alumnos.index'));
        $alumnoCreado = Alumno::whereHas('user', fn($q) => $q->where('email', 'admin_condni@test.es'))->firstOrFail();
        $this->assertSame('X9988776M', $alumnoCreado->dni);

        // Editar sin DNI falla; editar con DNI duplicado de otro alumno falla
        $updateFailEmpty = $this->actingAs($admin)->put(route('alumnos.update', $alumnoCreado), [
            'name' => 'Alumno Admin Mod',
            'email' => 'admin_condni@test.es',
            'dni' => '',
            'grupos_ids' => [$ctx['grupo']->id],
        ]);
        $updateFailEmpty->assertSessionHasErrors('dni');

        $updateFailDup = $this->actingAs($admin)->put(route('alumnos.update', $alumnoCreado), [
            'name' => 'Alumno Admin Mod',
            'email' => 'admin_condni@test.es',
            'dni' => 'Y7654321X',
            'grupos_ids' => [$ctx['grupo']->id],
        ]);
        $updateFailDup->assertSessionHasErrors('dni');

        // Mantener su propio DNI funciona
        $updateOk = $this->actingAs($admin)->put(route('alumnos.update', $alumnoCreado), [
            'name' => 'Alumno Admin Mod',
            'email' => 'admin_condni@test.es',
            'dni' => 'x9988776m',
            'grupos_ids' => [$ctx['grupo']->id],
        ]);
        $updateOk->assertSessionHasNoErrors();
        $updateOk->assertRedirect(route('alumnos.show', $alumnoCreado));
    }

    public function test_dni_solo_visible_para_el_propio_alumno_y_profesorado(): void
    {
        $ctx = $this->createAcademicContext();
        $dniSecreto = '44556677K';

        $studentUser = User::factory()->create([
            'name' => 'Elena Alumna DNI',
            'roles' => [User::ROLE_ALUMNO],
            'is_active' => true,
            'registration_status' => User::STATUS_APPROVED,
            'consent_rgpd' => true,
            'consent_rgpd_at' => now(),
        ]);
        $alumno = Alumno::create([
            'user_id' => $studentUser->id,
            'dni' => $dniSecreto,
        ]);
        $alumno->grupos()->attach($ctx['grupo']->id, ['curso_academico_id' => $ctx['curso']->id]);

        $otherStudentUser = User::factory()->create([
            'name' => 'Otro Alumno',
            'roles' => [User::ROLE_ALUMNO],
            'is_active' => true,
            'registration_status' => User::STATUS_APPROVED,
            'consent_rgpd' => true,
            'consent_rgpd_at' => now(),
        ]);
        Alumno::create([
            'user_id' => $otherStudentUser->id,
            'dni' => '99887766P',
        ]);

        $profesorUser = User::factory()->create([
            'roles' => [User::ROLE_PROFESOR],
            'is_active' => true,
            'consent_rgpd' => true,
            'consent_rgpd_at' => now(),
        ]);
        $profesor = Profesor::create(['user_id' => $profesorUser->id]);
        $profesor->gruposImpartidos()->attach($ctx['grupo']->id);

        $coordUser = User::factory()->create(['roles' => [User::ROLE_COORDINADOR_DUAL], 'is_active' => true]);
        $adminUser = User::factory()->create(['roles' => [User::ROLE_ADMIN], 'is_active' => true]);

        // Comprobación del método de dominio puedeVerDni
        $this->assertFalse($alumno->puedeVerDni(null));
        $this->assertTrue($alumno->puedeVerDni($studentUser));
        $this->assertTrue($alumno->puedeVerDni($profesorUser));
        $this->assertTrue($alumno->puedeVerDni($coordUser));
        $this->assertTrue($alumno->puedeVerDni($adminUser));
        $this->assertFalse($alumno->puedeVerDni($otherStudentUser));

        // El propio alumno ve su DNI en profile.edit y alumnos.show
        $this->actingAs($studentUser)->get(route('profile.edit'))
            ->assertOk()
            ->assertSee($dniSecreto);

        $this->actingAs($studentUser)->get(route('alumnos.show', $alumno))
            ->assertOk()
            ->assertSee($dniSecreto);

        // El profesorado ve el DNI en alumnos.show y alumnos.index
        $this->actingAs($profesorUser)->get(route('alumnos.show', $alumno))
            ->assertOk()
            ->assertSee($dniSecreto);

        $this->actingAs($profesorUser)->get(route('alumnos.index', ['search' => $dniSecreto]))
            ->assertOk()
            ->assertSee('Elena Alumna DNI')
            ->assertSee($dniSecreto);

        $this->actingAs($coordUser)->get(route('alumnos.show', $alumno))
            ->assertOk()
            ->assertSee($dniSecreto);

        $this->actingAs($adminUser)->get(route('alumnos.show', $alumno))
            ->assertOk()
            ->assertSee($dniSecreto);

        // Otro alumno NO puede acceder al perfil ni listado
        $this->actingAs($otherStudentUser)->get(route('alumnos.show', $alumno))->assertForbidden();
        $this->actingAs($otherStudentUser)->get(route('alumnos.index'))->assertForbidden();
    }

    public function test_dni_nunca_visible_para_empresas_enlaces_compartidos_ni_json(): void
    {
        $ctx = $this->createAcademicContext();
        $dniPrivado = '77889911Q';

        $studentUser = User::factory()->create([
            'name' => 'Marcos Privado',
            'roles' => [User::ROLE_ALUMNO],
            'is_active' => true,
            'registration_status' => User::STATUS_APPROVED,
            'consent_rgpd' => true,
            'consent_rgpd_at' => now(),
        ]);
        $alumno = Alumno::create([
            'user_id' => $studentUser->id,
            'dni' => $dniPrivado,
        ]);
        $alumno->grupos()->attach($ctx['grupo']->id, ['curso_academico_id' => $ctx['curso']->id]);

        $empresa = Empresa::factory()->create(['is_active' => true]);
        $empresaUser = User::factory()->create([
            'roles' => [User::ROLE_EMPRESA],
            'empresa_id' => $empresa->id,
            'is_active' => true,
            'consent_rgpd' => true,
            'consent_rgpd_at' => now(),
        ]);

        // Oculto en serialización JSON / toArray() y prohibido en puedeVerDni
        $this->assertFalse($alumno->puedeVerDni($empresaUser));
        $this->assertArrayNotHasKey('dni', $alumno->toArray());

        // Empresa bloqueada en alumnos.show y alumnos.index
        $this->actingAs($empresaUser)->get(route('alumnos.show', $alumno))->assertForbidden();
        $this->actingAs($empresaUser)->get(route('alumnos.index'))->assertForbidden();

        $oferta = OfertaPractica::factory()->create([
            'empresa_id' => $empresa->id,
            'curso_academico_id' => $ctx['curso']->id,
            'estado' => OfertaPractica::ESTADO_ABIERTA,
            'token' => Str::random(32),
        ]);
        $oferta->grupos()->attach($ctx['grupo']->id);

        SolicitudPractica::create([
            'oferta_id' => $oferta->id,
            'alumno_id' => $alumno->id,
            'estado' => 'aceptado',
        ]);

        $practica = Practica::create([
            'alumno_id' => $alumno->id,
            'oferta_id' => $oferta->id,
            'empresa_id' => $empresa->id,
            'curso_academico_id' => $ctx['curso']->id,
            'fecha_inicio' => '2027-03-01',
            'fecha_fin' => '2027-06-15',
            'horas_acumuladas' => 400,
        ]);

        // Enlace compartido por token (público o empresa): ve al alumno pero NUNCA su DNI
        $this->get(route('ofertas.compartida', $oferta->token))
            ->assertOk()
            ->assertSee('Marcos Privado')
            ->assertDontSee($dniPrivado);

        // Oferta vista por empresa: nunca contiene DNI
        $this->actingAs($empresaUser)->get(route('ofertas.show', $oferta))
            ->assertOk()
            ->assertSee('Marcos Privado')
            ->assertDontSee($dniPrivado);

        // Práctica vista por empresa: nunca contiene DNI
        $this->actingAs($empresaUser)->get(route('practicas.show', $practica))
            ->assertOk()
            ->assertSee('Marcos Privado')
            ->assertDontSee($dniPrivado);
    }

    public function test_dashboard_muestra_aviso_si_alumno_existente_no_tiene_dni(): void
    {
        $userSinDni = User::factory()->create([
            'roles' => [User::ROLE_ALUMNO],
            'is_active' => true,
            'registration_status' => User::STATUS_APPROVED,
            'consent_rgpd' => true,
            'consent_rgpd_at' => now(),
        ]);
        Alumno::create([
            'user_id' => $userSinDni->id,
            'dni' => null,
        ]);

        $this->actingAs($userSinDni)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Completa tu DNI / NIE en tu perfil');

        $userSinDni->alumno->update(['dni' => '12349876M']);

        $this->actingAs($userSinDni)->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('Completa tu DNI / NIE en tu perfil');
    }
}
