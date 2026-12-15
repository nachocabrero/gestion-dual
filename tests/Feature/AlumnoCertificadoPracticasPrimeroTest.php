<?php

namespace Tests\Feature;

use App\Models\Alumno;
use App\Models\Ciclo;
use App\Models\CursoAcademico;
use App\Models\Empresa;
use App\Models\Familia;
use App\Models\Grupo;
use App\Models\Linea;
use App\Models\Profesor;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AlumnoCertificadoPracticasPrimeroTest extends TestCase
{
    use RefreshDatabase;

    private function createAcademicContext(): array
    {
        $curso = CursoAcademico::firstOrCreate(
            ['is_active' => true],
            ['nombre' => '2026-2027', 'fecha_inicio' => '2026-09-01', 'fecha_fin' => '2027-06-30']
        );
        $familia = Familia::firstOrCreate(['codigo' => 'INF_CERT'], ['nombre' => 'Informática Cert', 'is_active' => true]);
        $ciclo = Ciclo::firstOrCreate(['codigo' => 'DAW_CERT'], ['nombre' => 'DAW Cert', 'grado' => 'superior', 'familia_id' => $familia->id, 'is_active' => true]);
        $linea = Linea::create(['ciclo_id' => $ciclo->id, 'nombre' => 'Mañana Cert', 'turno' => 'manana', 'is_active' => true]);
        $grupo2 = Grupo::create([
            'linea_id' => $linea->id,
            'curso_academico_id' => $curso->id,
            'numero' => 2,
            'nombre' => '2º DAW Cert',
            'is_active' => true,
        ]);

        return compact('curso', 'familia', 'ciclo', 'linea', 'grupo2');
    }

    private function createStudentInSecond(array $ctx, ?string $certPath = null): array
    {
        $user = User::factory()->create([
            'name' => 'Alumna Certificado 1º',
            'email' => 'cert_' . uniqid() . '@test.es',
            'roles' => [User::ROLE_ALUMNO],
            'is_active' => true,
            'registration_status' => User::STATUS_APPROVED,
            'consent_rgpd' => true,
            'consent_rgpd_at' => now(),
        ]);

        $alumno = Alumno::create([
            'user_id' => $user->id,
            'dni' => strtoupper(substr(uniqid(), -8)) . 'A',
            'certificado_practicas_primero_url' => $certPath,
        ]);
        $alumno->grupos()->attach($ctx['grupo2']->id, ['curso_academico_id' => $ctx['curso']->id]);

        return [$user, $alumno];
    }

    public function test_profile_edit_muestra_subida_certificado_en_lugar_de_check_junto_a_empresa_y_horas(): void
    {
        $ctx = $this->createAcademicContext();
        [$user] = $this->createStudentInSecond($ctx);

        $response = $this->actingAs($user)->get(route('profile.edit'));

        $response->assertOk();
        $response->assertDontSee('No he realizado ninguna hora de prácticas en este ciclo formativo anteriormente');
        $response->assertSee('Certificado de horas realizadas en 1º (1 archivo, máx. 2 MB)');
        $response->assertSee('Empresa de prácticas en 1º');
        $response->assertSee('Horas realizadas en 1º');
        $response->assertSee('Estoy repitiendo con módulos de 1º curso');
    }

    public function test_declarar_practicas_en_primero_exige_certificado_en_perfil_y_registro(): void
    {
        Storage::fake('public');
        $ctx = $this->createAcademicContext();
        [$user, $alumno] = $this->createStudentInSecond($ctx);

        // 1. En perfil: indicar empresa y horas sin certificado falla
        $failRes = $this->actingAs($user)->patch(route('profile.update'), [
            'name' => $user->name,
            'email' => $user->email,
            'dni' => $alumno->dni,
            'empresa_practicas_primero' => 'NTT Data',
            'horas_practicas_primero' => 120,
        ]);
        $failRes->assertSessionHasErrors('certificado_practicas_primero');

        // 2. Subir PDF válido junto a empresa y horas funciona y complementa ambos campos
        $pdf = UploadedFile::fake()->create('certificado_1o.pdf', 500, 'application/pdf');
        $okRes = $this->actingAs($user)->patch(route('profile.update'), [
            'name' => $user->name,
            'email' => $user->email,
            'dni' => $alumno->dni,
            'empresa_practicas_primero' => 'NTT Data',
            'horas_practicas_primero' => 120,
            'certificado_practicas_primero' => $pdf,
        ]);
        $okRes->assertSessionHasNoErrors();
        $okRes->assertRedirect(route('profile.edit'));

        $alumno->refresh();
        $this->assertSame('NTT Data', $alumno->empresa_practicas_primero);
        $this->assertSame(120, $alumno->horas_practicas_primero);
        $this->assertNotNull($alumno->certificado_practicas_primero_url);
        Storage::disk('public')->assertExists($alumno->certificado_practicas_primero_url);

        // 3. Una vez ya existe certificado guardado, editar horas sin re-subirlo sí permite guardar
        $okEditHours = $this->actingAs($user)->patch(route('profile.update'), [
            'name' => $user->name,
            'email' => $user->email,
            'dni' => $alumno->dni,
            'empresa_practicas_primero' => 'NTT Data Spain',
            'horas_practicas_primero' => 140,
        ]);
        $okEditHours->assertSessionHasNoErrors();
        $this->assertSame(140, $alumno->fresh()->horas_practicas_primero);

        // 4. En registro (invitado): si indica empresa/horas sin archivo -> error; con archivo -> éxito; sin prácticas de 1º -> éxito sin archivo
        auth()->logout();
        $regFail = $this->post(route('register'), [
            'name' => 'Reg Sin Cert',
            'email' => 'reg_sincert@test.es',
            'dni' => '11223344A',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'alumno',
            'grupos' => [$ctx['grupo2']->id],
            'empresa_practicas_primero' => 'Everis',
            'horas_practicas_primero' => 100,
            'consent_rgpd' => '1',
            'privacy_policy' => '1',
        ]);
        $regFail->assertSessionHasErrors('certificado_practicas_primero');

        $regOk = $this->post(route('register'), [
            'name' => 'Reg Con Cert',
            'email' => 'reg_concert@test.es',
            'dni' => '22334455B',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'alumno',
            'grupos' => [$ctx['grupo2']->id],
            'empresa_practicas_primero' => 'Everis',
            'horas_practicas_primero' => 100,
            'certificado_practicas_primero' => UploadedFile::fake()->create('cert_reg.pdf', 300, 'application/pdf'),
            'consent_rgpd' => '1',
            'privacy_policy' => '1',
        ]);
        $regOk->assertSessionHasNoErrors();
        $regAlumno = Alumno::whereHas('user', fn($q) => $q->where('email', 'reg_concert@test.es'))->firstOrFail();
        $this->assertSame('Everis', $regAlumno->empresa_practicas_primero);
        $this->assertSame(100, $regAlumno->horas_practicas_primero);
        $this->assertNotNull($regAlumno->certificado_practicas_primero_url);
        Storage::disk('public')->assertExists($regAlumno->certificado_practicas_primero_url);
    }

    public function test_limite_peso_2mb_y_un_solo_archivo_con_reemplazo_y_optimizacion_imagen(): void
    {
        Storage::fake('public');
        $ctx = $this->createAcademicContext();
        [$user, $alumno] = $this->createStudentInSecond($ctx);

        // 1. Archivo mayor a 2 MB (2048 KB) es rechazado
        $oversizeFile = UploadedFile::fake()->create('cert_pesado.pdf', 2500, 'application/pdf');
        $resOversize = $this->actingAs($user)->patch(route('profile.update'), [
            'name' => $user->name,
            'email' => $user->email,
            'dni' => $alumno->dni,
            'empresa_practicas_primero' => 'Civica',
            'horas_practicas_primero' => 100,
            'certificado_practicas_primero' => $oversizeFile,
        ]);
        $resOversize->assertSessionHasErrors('certificado_practicas_primero');

        // 2. Enviar array de múltiples archivos es rechazado (límite 1 único archivo)
        $resMulti = $this->actingAs($user)->patch(route('profile.update'), [
            'name' => $user->name,
            'email' => $user->email,
            'dni' => $alumno->dni,
            'empresa_practicas_primero' => 'Civica',
            'horas_practicas_primero' => 100,
            'certificado_practicas_primero' => [
                UploadedFile::fake()->create('uno.pdf', 100, 'application/pdf'),
                UploadedFile::fake()->create('dos.pdf', 100, 'application/pdf'),
            ],
        ]);
        $resMulti->assertSessionHasErrors('certificado_practicas_primero');

        // 3. Subir primer archivo (PDF < 2MB) y luego reemplazarlo por una imagen: borra el primero (siempre 1 único archivo)
        $primerPdf = UploadedFile::fake()->create('cert_1.pdf', 400, 'application/pdf');
        $this->actingAs($user)->patch(route('profile.update'), [
            'name' => $user->name,
            'email' => $user->email,
            'dni' => $alumno->dni,
            'empresa_practicas_primero' => 'Civica',
            'horas_practicas_primero' => 100,
            'certificado_practicas_primero' => $primerPdf,
        ])->assertSessionHasNoErrors();

        $primerPath = $alumno->fresh()->certificado_practicas_primero_url;
        Storage::disk('public')->assertExists($primerPath);

        $imagenCert = UploadedFile::fake()->image('cert_scan.jpg', 1200, 1600);
        $this->actingAs($user)->patch(route('profile.update'), [
            'name' => $user->name,
            'email' => $user->email,
            'dni' => $alumno->dni,
            'empresa_practicas_primero' => 'Civica',
            'horas_practicas_primero' => 100,
            'certificado_practicas_primero' => $imagenCert,
        ])->assertSessionHasNoErrors();

        $segundoPath = $alumno->fresh()->certificado_practicas_primero_url;
        $this->assertNotSame($primerPath, $segundoPath);
        Storage::disk('public')->assertMissing($primerPath);
        Storage::disk('public')->assertExists($segundoPath);
        $this->assertCount(1, Storage::disk('public')->allFiles('certificados_primero'));
    }

    public function test_descarga_certificado_protegida_por_control_acceso_y_oculta_en_json(): void
    {
        Storage::fake('public');
        $ctx = $this->createAcademicContext();
        [$studentUser, $alumno] = $this->createStudentInSecond($ctx);

        $pdf = UploadedFile::fake()->create('cert_oficial.pdf', 200, 'application/pdf');
        $storedPath = $pdf->store('certificados_primero', 'public');
        $alumno->update([
            'empresa_practicas_primero' => 'Indra',
            'horas_practicas_primero' => 150,
            'certificado_practicas_primero_url' => $storedPath,
        ]);

        // Ruta oculta en serialización JSON
        $this->assertArrayNotHasKey('certificado_practicas_primero_url', $alumno->toArray());

        // Propio alumno puede descargar y verlo en su ficha
        $this->actingAs($studentUser)->get(route('alumnos.show', $alumno))
            ->assertOk()
            ->assertSee('Certificado acreditativo adjunto')
            ->assertSee('Descargar certificado');
        $this->actingAs($studentUser)->get(route('alumnos.certificado-primero', $alumno))->assertOk();

        // Profesorado puede descargar
        $profesorUser = User::factory()->create(['roles' => [User::ROLE_PROFESOR], 'is_active' => true]);
        Profesor::create(['user_id' => $profesorUser->id]);
        $this->actingAs($profesorUser)->get(route('alumnos.certificado-primero', $alumno))->assertOk();

        // Otro alumno y empresa reciben 403
        [$otherStudentUser] = $this->createStudentInSecond($ctx);
        $this->actingAs($otherStudentUser)->get(route('alumnos.certificado-primero', $alumno))->assertForbidden();

        $empresa = Empresa::factory()->create(['is_active' => true]);
        $empresaUser = User::factory()->create(['roles' => [User::ROLE_EMPRESA], 'empresa_id' => $empresa->id, 'is_active' => true]);
        $this->actingAs($empresaUser)->get(route('alumnos.certificado-primero', $alumno))->assertForbidden();
    }

    public function test_admin_puede_subir_certificado_en_crud_de_alumnos(): void
    {
        Storage::fake('public');
        $ctx = $this->createAcademicContext();
        $admin = User::factory()->create(['roles' => [User::ROLE_ADMIN], 'is_active' => true]);

        $resStore = $this->actingAs($admin)->post(route('alumnos.store'), [
            'name' => 'Alumno Admin Cert',
            'email' => 'admin_cert@test.es',
            'dni' => '99887766C',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'grupos_ids' => [$ctx['grupo2']->id],
            'empresa_practicas_primero' => 'Alten',
            'horas_practicas_primero' => 110,
            'certificado_practicas_primero' => UploadedFile::fake()->create('cert_admin.pdf', 150, 'application/pdf'),
        ]);
        $resStore->assertSessionHasNoErrors();
        $resStore->assertRedirect(route('alumnos.index'));

        $alumno = Alumno::whereHas('user', fn($q) => $q->where('email', 'admin_cert@test.es'))->firstOrFail();
        $this->assertNotNull($alumno->certificado_practicas_primero_url);
        Storage::disk('public')->assertExists($alumno->certificado_practicas_primero_url);

        // En edit aparece link del certificado actual
        $this->actingAs($admin)->get(route('alumnos.edit', $alumno))
            ->assertOk()
            ->assertDontSee('No ha hecho ninguna hora de prácticas en este ciclo formativo anteriormente')
            ->assertSee('Certificado adjunto actualmente');
    }

    public function test_alumno_existente_con_practicas_primero_sin_certificado_puede_guardar_dni_y_seguridad_social(): void
    {
        $ctx = $this->createAcademicContext();
        [$user, $alumno] = $this->createStudentInSecond($ctx);
        $alumno->update([
            'dni' => null,
            'numero_seguridad_social' => null,
            'empresa_practicas_primero' => 'Zona de Ficción',
            'horas_practicas_primero' => 108,
            'certificado_practicas_primero_url' => null,
        ]);

        // En GET /profile ve el recordatorio no bloqueante del certificado pendiente
        $this->actingAs($user)->get(route('profile.edit'))
            ->assertOk()
            ->assertSee('Puedes seguir actualizando tu DNI o Nº de Seguridad Social');

        // 1. Al guardar DNI y Nº Seguridad Social sin modificar empresa/horas heredados, NO debe quedar bloqueado
        $okRes = $this->actingAs($user)->patch(route('profile.update'), [
            'name' => $user->name,
            'email' => $user->email,
            'dni' => '44556677K',
            'numero_seguridad_social' => '18 1055998482',
            'empresa_practicas_primero' => 'Zona de Ficción',
            'horas_practicas_primero' => 108,
        ]);
        $okRes->assertSessionHasNoErrors();
        $okRes->assertRedirect(route('profile.edit'));

        $alumno->refresh();
        $this->assertSame('44556677K', $alumno->dni);
        $this->assertSame('181055998482', $alumno->numero_seguridad_social);
        $this->assertTrue($alumno->tiene_numero_seguridad_social);

        // 2. Si modifica las horas/empresa de 1º sin adjuntar certificado, sí exige certificado y muestra resumen arriba
        $failRes = $this->actingAs($user)->from(route('profile.edit'))->patch(route('profile.update'), [
            'name' => $user->name,
            'email' => $user->email,
            'dni' => '44556677K',
            'numero_seguridad_social' => '181055998482',
            'empresa_practicas_primero' => 'Zona de Ficción',
            'horas_practicas_primero' => 150,
        ]);
        $failRes->assertSessionHasErrors('certificado_practicas_primero');
        $this->actingAs($user)->get(route('profile.edit'))
            ->assertOk()
            ->assertSee('No se pudieron guardar los cambios. Revisa los siguientes campos:');

        // 3. Admin en CRUD alumnos.update también guarda DNI y Nº Seguridad Social en alumno legado sin certificado
        $adminUser = User::factory()->create(['roles' => [User::ROLE_ADMIN], 'is_active' => true]);
        $adminRes = $this->actingAs($adminUser)->put(route('alumnos.update', $alumno), [
            'name' => $user->name,
            'email' => $user->email,
            'dni' => '55667788L',
            'numero_seguridad_social' => '18 9988776655',
            'grupos_ids' => [$ctx['grupo2']->id],
            'empresa_practicas_primero' => 'Zona de Ficción',
            'horas_practicas_primero' => 108,
        ]);
        $adminRes->assertSessionHasNoErrors();
        $adminRes->assertRedirect(route('alumnos.show', $alumno));
        $alumno->refresh();
        $this->assertSame('55667788L', $alumno->dni);
        $this->assertSame('189988776655', $alumno->numero_seguridad_social);
    }
}
