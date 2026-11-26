<?php

namespace Tests\Feature;

use App\Mail\NotificacionMailable;
use App\Models\Alumno;
use App\Models\Empresa;
use App\Models\Mensaje;
use App\Models\OfertaPractica;
use App\Models\Profesor;
use App\Models\SolicitudPractica;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class MensajesInteractivosAceptacionPracticasTest extends TestCase
{
    use RefreshDatabase;

    private function createProfesor(): User
    {
        $user = User::factory()->create([
            'roles' => [User::ROLE_PROFESOR],
            'is_active' => true,
            'registration_status' => User::STATUS_APPROVED,
            'consent_rgpd' => true,
            'consent_rgpd_at' => now(),
        ]);

        Profesor::factory()->create(['user_id' => $user->id]);

        return $user;
    }

    private function createAlumno(string $name, string $email): array
    {
        $user = User::factory()->create([
            'name' => $name,
            'email' => $email,
            'roles' => [User::ROLE_ALUMNO],
            'is_active' => true,
            'registration_status' => User::STATUS_APPROVED,
            'consent_rgpd' => true,
            'consent_rgpd_at' => now(),
        ]);

        $alumno = Alumno::factory()->create(['user_id' => $user->id]);

        return [$user, $alumno];
    }

    private function createEmpresa(): Empresa
    {
        return Empresa::factory()->create([
            'nombre' => 'Innovación Andaluza SL',
            'is_active' => true,
        ]);
    }

    /**
     * Envío de mensaje en oferta con opción de botón interactivo genera token y parámetros correctos.
     */
    public function test_envio_mensaje_oferta_con_boton_interactivo_crea_tokens_y_campos_de_accion(): void
    {
        Mail::fake();

        $profesor = $this->createProfesor();
        $empresa = $this->createEmpresa();
        [$userAlumno, $alumno] = $this->createAlumno('Lucía Torres', 'lucia@test.com');

        $oferta = OfertaPractica::factory()->create([
            'empresa_id' => $empresa->id,
            'especialidad_requerida' => 'Desarrollo Web Frontend',
            'estado' => 'solicitada',
        ]);

        SolicitudPractica::factory()->create([
            'oferta_id' => $oferta->id,
            'alumno_id' => $alumno->id,
            'estado' => 'aceptado',
        ]);

        $response = $this->actingAs($profesor)->post(route('ofertas.mensaje-alumnos', $oferta), [
            'asunto' => 'Propuesta de prácticas en Innovación Andaluza SL',
            'mensaje' => 'Te proponemos realizar tus prácticas en esta empresa. Por favor confirma tu aceptación.',
            'incluir_confirmacion' => '1',
            'accion_texto' => 'Acepto la propuesta de prácticas',
        ]);

        $response->assertRedirect(route('ofertas.show', $oferta));
        $response->assertSessionHas('success');

        // Verificar mensaje en DB
        $mensaje = Mensaje::where('oferta_id', $oferta->id)->first();
        $this->assertNotNull($mensaje);
        $this->assertTrue($mensaje->tiene_accion);
        $this->assertEquals('Acepto la propuesta de prácticas', $mensaje->accion_texto);
        $this->assertEquals('alumnos_oferta', $mensaje->tipo_destinatario);

        // Verificar pivote mensaje_destinatarios con token
        $pivot = DB::table('mensaje_destinatarios')
            ->where('mensaje_id', $mensaje->id)
            ->where('user_id', $userAlumno->id)
            ->first();

        $this->assertNotNull($pivot);
        $this->assertNotNull($pivot->token);
        $this->assertNull($pivot->respuesta);
        $this->assertNull($pivot->respondido_at);

        // Verificar envío de correo con parámetros de acción
        Mail::assertSent(NotificacionMailable::class, function ($mail) use ($userAlumno, $pivot) {
            $expectedUrl = route('mensajes.accion', ['token' => $pivot->token]);
            return $mail->hasTo($userAlumno->email)
                && $mail->accionUrl === $expectedUrl
                && $mail->accionTexto === 'Acepto la propuesta de prácticas';
        });
    }

    /**
     * El alumno puede confirmar y aceptar la propuesta pulsando el enlace con token desde el correo (sin necesidad de estar autenticado previamente).
     */
    public function test_alumno_puede_aceptar_propuesta_pulsando_boton_desde_email_con_token(): void
    {
        $profesor = $this->createProfesor();
        $empresa = $this->createEmpresa();
        [$userAlumno, $alumno] = $this->createAlumno('Marcos Ramos', 'marcos@test.com');

        $oferta = OfertaPractica::factory()->create([
            'empresa_id' => $empresa->id,
            'especialidad_requerida' => 'Desarrollo de Aplicaciones Multiplataforma',
            'estado' => 'solicitada',
        ]);

        SolicitudPractica::factory()->create([
            'oferta_id' => $oferta->id,
            'alumno_id' => $alumno->id,
            'estado' => 'aceptado',
        ]);

        // Crear mensaje con acción
        $this->actingAs($profesor)->post(route('ofertas.mensaje-alumnos', $oferta), [
            'asunto' => 'Propuesta oficial de asignación FCT',
            'mensaje' => '¿Aceptas la propuesta de prácticas para este curso?',
            'incluir_confirmacion' => '1',
            'accion_texto' => 'Acepto la propuesta de prácticas',
        ]);

        $mensaje = Mensaje::where('oferta_id', $oferta->id)->first();
        $pivot = DB::table('mensaje_destinatarios')->where('mensaje_id', $mensaje->id)->first();

        // Acceder como invitado (desde el email) al enlace de acción
        $response = $this->get(route('mensajes.accion', ['token' => $pivot->token]));

        $response->assertOk();
        $response->assertSee('¡Propuesta de prácticas aceptada!');
        $response->assertSee('Marcos Ramos');
        $response->assertSee($empresa->nombre);

        // Verificar que en base de datos quedó registrada como aceptada y con fecha
        $pivotActualizado = DB::table('mensaje_destinatarios')->where('id', $pivot->id)->first();
        $this->assertEquals('aceptada', $pivotActualizado->respuesta);
        $this->assertNotNull($pivotActualizado->respondido_at);
        $this->assertNotNull($pivotActualizado->leido_at);
    }

    /**
     * La pulsación del enlace de confirmación es idempotente y preserva la fecha original.
     */
    public function test_pulsar_boton_con_token_es_idempotente(): void
    {
        $profesor = $this->createProfesor();
        $empresa = $this->createEmpresa();
        [$userAlumno, $alumno] = $this->createAlumno('Sonia Medina', 'sonia@test.com');

        $oferta = OfertaPractica::factory()->create([
            'empresa_id' => $empresa->id,
            'estado' => 'solicitada',
        ]);

        SolicitudPractica::factory()->create([
            'oferta_id' => $oferta->id,
            'alumno_id' => $alumno->id,
            'estado' => 'aceptado',
        ]);

        $this->actingAs($profesor)->post(route('ofertas.mensaje-alumnos', $oferta), [
            'asunto' => 'Propuesta',
            'mensaje' => 'Mensaje de propuesta',
            'incluir_confirmacion' => '1',
        ]);

        $mensaje = Mensaje::where('oferta_id', $oferta->id)->first();
        $pivot = DB::table('mensaje_destinatarios')->where('mensaje_id', $mensaje->id)->first();

        // Primera llamada
        $this->get(route('mensajes.accion', ['token' => $pivot->token]));
        $firstPivot = DB::table('mensaje_destinatarios')->where('id', $pivot->id)->first();
        $firstTimestamp = $firstPivot->respondido_at;

        // Segunda llamada
        $secondResponse = $this->get(route('mensajes.accion', ['token' => $pivot->token]));
        $secondResponse->assertOk();
        $secondResponse->assertSee('Esta propuesta ya fue aceptada previamente');

        $secondPivot = DB::table('mensaje_destinatarios')->where('id', $pivot->id)->first();
        $this->assertEquals($firstTimestamp, $secondPivot->respondido_at);
    }

    /**
     * Token inexistente o alterado devuelve error 404.
     */
    public function test_token_invalido_devuelve_404(): void
    {
        $response = $this->get(route('mensajes.accion', ['token' => 'token_totalmente_invalido_123456']));
        $response->assertNotFound();
    }

    /**
     * El seguimiento en mensajes.show refleja las respuestas y es visible para el profesor remitente.
     */
    public function test_seguimiento_en_mensaje_show_refleja_aceptacion_y_permite_acceso_al_profesor_remitente(): void
    {
        $profesor = $this->createProfesor();
        $empresa = $this->createEmpresa();
        [$userAlumno, $alumno] = $this->createAlumno('Javier Cano', 'javier@test.com');

        $oferta = OfertaPractica::factory()->create([
            'empresa_id' => $empresa->id,
            'estado' => 'solicitada',
        ]);

        SolicitudPractica::factory()->create([
            'oferta_id' => $oferta->id,
            'alumno_id' => $alumno->id,
            'estado' => 'aceptado',
        ]);

        $this->actingAs($profesor)->post(route('ofertas.mensaje-alumnos', $oferta), [
            'asunto' => 'Propuesta de prácticas con respuesta',
            'mensaje' => 'Confirma si deseas esta plaza.',
            'incluir_confirmacion' => '1',
            'accion_texto' => 'Acepto la propuesta de prácticas',
        ]);

        $mensaje = Mensaje::where('oferta_id', $oferta->id)->first();
        $pivot = DB::table('mensaje_destinatarios')->where('mensaje_id', $mensaje->id)->first();

        // Antes de aceptar: el profesor ve "Sin responder"
        $responseAntes = $this->actingAs($profesor)->get(route('mensajes.show', $mensaje));
        $responseAntes->assertOk();
        $responseAntes->assertSee('Seguimiento de Entrega y Lecturas');
        $responseAntes->assertSee('Sin responder');
        $responseAntes->assertSee('0 de 1 aceptadas');

        // Alumno acepta mediante el token
        $this->get(route('mensajes.accion', ['token' => $pivot->token]));

        // Después de aceptar: el profesor ve "Aceptada" y "1 de 1 aceptadas"
        $responseDespues = $this->actingAs($profesor)->get(route('mensajes.show', $mensaje));
        $responseDespues->assertOk();
        $responseDespues->assertSee('Aceptada');
        $responseDespues->assertSee('1 de 1 aceptadas');
        $responseDespues->assertSee('100% tasa de aceptación');
    }

    /**
     * El alumno autenticado puede aceptar la propuesta directamente desde la interfaz web.
     */
    public function test_alumno_autenticado_puede_aceptar_directamente_desde_la_plataforma(): void
    {
        $profesor = $this->createProfesor();
        $empresa = $this->createEmpresa();
        [$userAlumno, $alumno] = $this->createAlumno('Raquel León', 'raquel@test.com');

        $oferta = OfertaPractica::factory()->create([
            'empresa_id' => $empresa->id,
            'estado' => 'solicitada',
        ]);

        SolicitudPractica::factory()->create([
            'oferta_id' => $oferta->id,
            'alumno_id' => $alumno->id,
            'estado' => 'aceptado',
        ]);

        $this->actingAs($profesor)->post(route('ofertas.mensaje-alumnos', $oferta), [
            'asunto' => 'Convocatoria formal',
            'mensaje' => 'Acepta la plaza si te interesa.',
            'incluir_confirmacion' => '1',
        ]);

        $mensaje = Mensaje::where('oferta_id', $oferta->id)->first();

        // El alumno autenticado ve el botón en mensajes.show
        $viewResponse = $this->actingAs($userAlumno)->get(route('mensajes.show', $mensaje));
        $viewResponse->assertOk();
        $viewResponse->assertSee('Confirmación requerida');
        $viewResponse->assertSee('Acepto la propuesta de prácticas');

        // Envía la confirmación por POST
        $postResponse = $this->actingAs($userAlumno)->post(route('mensajes.responder', $mensaje));
        $postResponse->assertRedirect();
        $postResponse->assertSessionHas('success');

        // Verificar persistencia
        $this->assertTrue($mensaje->haAceptado($userAlumno->id));
    }

    /**
     * En ofertas.show se muestra el badge de "Propuesta aceptada" y el listado de comunicaciones enviadas.
     */
    public function test_oferta_show_muestra_badge_de_propuesta_aceptada_y_listado_de_comunicaciones(): void
    {
        $profesor = $this->createProfesor();
        $empresa = $this->createEmpresa();
        [$userAlumno, $alumno] = $this->createAlumno('Pablo Gil', 'pablo@test.com');

        $oferta = OfertaPractica::factory()->create([
            'empresa_id' => $empresa->id,
            'estado' => 'solicitada',
        ]);

        SolicitudPractica::factory()->create([
            'oferta_id' => $oferta->id,
            'alumno_id' => $alumno->id,
            'estado' => 'aceptado',
        ]);

        $this->actingAs($profesor)->post(route('ofertas.mensaje-alumnos', $oferta), [
            'asunto' => 'Oferta de prácticas en Granada',
            'mensaje' => 'Propuesta disponible.',
            'incluir_confirmacion' => '1',
        ]);

        $mensaje = Mensaje::where('oferta_id', $oferta->id)->first();
        $pivot = DB::table('mensaje_destinatarios')->where('mensaje_id', $mensaje->id)->first();

        // Alumno acepta
        $this->get(route('mensajes.accion', ['token' => $pivot->token]));

        // El profesor visita el detalle de la oferta
        $showResponse = $this->actingAs($profesor)->get(route('ofertas.show', $oferta));
        $showResponse->assertOk();
        $showResponse->assertSee('Propuesta aceptada');
        $showResponse->assertSee('Comunicaciones enviadas al alumnado');
        $showResponse->assertSee('Oferta de prácticas en Granada');
        $showResponse->assertSee('1 de 1');
        $showResponse->assertSee(route('mensajes.show', $mensaje));
    }
}
