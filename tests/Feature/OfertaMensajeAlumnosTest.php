<?php

namespace Tests\Feature;

use App\Mail\NotificacionMailable;
use App\Models\Alumno;
use App\Models\Empresa;
use App\Models\Mensaje;
use App\Models\Notificacion;
use App\Models\OfertaPractica;
use App\Models\Profesor;
use App\Models\SolicitudPractica;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class OfertaMensajeAlumnosTest extends TestCase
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

    private function createEmpresaUser(): array
    {
        $empresa = Empresa::factory()->create([
            'nombre' => 'Tecnologías del Sur SL',
            'is_active' => true,
        ]);

        $user = User::factory()->create([
            'roles' => [User::ROLE_EMPRESA],
            'empresa_id' => $empresa->id,
            'is_active' => true,
            'registration_status' => User::STATUS_APPROVED,
            'consent_rgpd' => true,
            'consent_rgpd_at' => now(),
        ]);

        return [$user, $empresa];
    }

    /**
     * Profesor ve el botón de contactar alumnado y el modal en el detalle de la oferta.
     */
    public function test_profesor_can_view_contactar_alumnos_button_and_modal_on_oferta_show(): void
    {
        $profesor = $this->createProfesor();
        [$empresaUser, $empresa] = $this->createEmpresaUser();
        [$userAlumno, $alumno] = $this->createAlumno('Carlos Alumno', 'carlos@test.com');

        $oferta = OfertaPractica::factory()->create([
            'empresa_id' => $empresa->id,
            'especialidad_requerida' => 'Desarrollador Web Fullstack',
            'estado' => 'abierta',
        ]);

        SolicitudPractica::factory()->create([
            'oferta_id' => $oferta->id,
            'alumno_id' => $alumno->id,
            'estado' => 'aceptado',
        ]);

        $response = $this->actingAs($profesor)->get(route('ofertas.show', $oferta));

        $response->assertOk();
        $response->assertSee('Mensaje a alumnos');
        $response->assertSee('Contactar alumnado');
        $response->assertSee('Enviar mensaje al alumnado de la oferta');
        $response->assertSee(route('ofertas.mensaje-alumnos', $oferta));
    }

    /**
     * Profesor puede enviar un mensaje por email a todos los candidatos activos de la oferta.
     */
    public function test_profesor_can_send_message_by_mail_to_all_candidates_of_oferta(): void
    {
        Mail::fake();

        $profesor = $this->createProfesor();
        [$empresaUser, $empresa] = $this->createEmpresaUser();
        [$user1, $alumno1] = $this->createAlumno('Ana Gómez', 'ana@test.com');
        [$user2, $alumno2] = $this->createAlumno('David Ruiz', 'david@test.com');

        $oferta = OfertaPractica::factory()->create([
            'empresa_id' => $empresa->id,
            'especialidad_requerida' => 'Desarrollo Backend PHP',
            'estado' => 'solicitada',
        ]);

        SolicitudPractica::factory()->create([
            'oferta_id' => $oferta->id,
            'alumno_id' => $alumno1->id,
            'estado' => 'aceptado',
        ]);

        SolicitudPractica::factory()->create([
            'oferta_id' => $oferta->id,
            'alumno_id' => $alumno2->id,
            'estado' => 'pendiente',
        ]);

        $asunto = 'Convocatoria de entrevistas técnicas';
        $mensaje = 'Buenos días. Os convocamos a la entrevista técnica el próximo lunes a las 10:00 en la empresa.';

        $response = $this->actingAs($profesor)->post(route('ofertas.mensaje-alumnos', $oferta), [
            'asunto' => $asunto,
            'mensaje' => $mensaje,
        ]);

        $response->assertRedirect(route('ofertas.show', $oferta));
        $response->assertSessionHas('success');

        // Verificar que se enviaron 2 correos mediante NotificacionMailable
        Mail::assertSent(NotificacionMailable::class, 2);

        Mail::assertSent(NotificacionMailable::class, function ($mail) use ($user1, $asunto, $mensaje) {
            return $mail->hasTo($user1->email)
                && $mail->titulo === $asunto
                && $mail->mensaje === $mensaje;
        });

        Mail::assertSent(NotificacionMailable::class, function ($mail) use ($user2, $asunto, $mensaje) {
            return $mail->hasTo($user2->email)
                && $mail->titulo === $asunto
                && $mail->mensaje === $mensaje;
        });

        // Verificar notificaciones in-app
        $this->assertDatabaseHas('notificaciones', [
            'usuario_id' => $user1->id,
            'tipo' => 'mensaje_oferta',
            'titulo' => $asunto,
        ]);

        $this->assertDatabaseHas('notificaciones', [
            'usuario_id' => $user2->id,
            'tipo' => 'mensaje_oferta',
            'titulo' => $asunto,
        ]);

        // Verificar registro de mensaje para trazabilidad
        $this->assertDatabaseHas('mensajes', [
            'remitente_id' => $profesor->id,
            'asunto' => $asunto,
            'cuerpo' => $mensaje,
            'tipo_destinatario' => 'alumnos_oferta',
            'total_destinatarios' => 2,
        ]);
    }

    /**
     * Profesor puede seleccionar un subconjunto de alumnos de la oferta para enviar el mensaje.
     */
    public function test_profesor_can_send_message_to_selected_subset_of_alumnos(): void
    {
        Mail::fake();

        $profesor = $this->createProfesor();
        [$empresaUser, $empresa] = $this->createEmpresaUser();
        [$user1, $alumno1] = $this->createAlumno('Beatriz Blanco', 'beatriz@test.com');
        [$user2, $alumno2] = $this->createAlumno('Carlos Calvo', 'carlos_c@test.com');

        $oferta = OfertaPractica::factory()->create([
            'empresa_id' => $empresa->id,
            'estado' => 'solicitada',
        ]);

        SolicitudPractica::factory()->create([
            'oferta_id' => $oferta->id,
            'alumno_id' => $alumno1->id,
            'estado' => 'aceptado',
        ]);

        SolicitudPractica::factory()->create([
            'oferta_id' => $oferta->id,
            'alumno_id' => $alumno2->id,
            'estado' => 'pendiente',
        ]);

        // Enviar solo al alumno 1
        $response = $this->actingAs($profesor)->post(route('ofertas.mensaje-alumnos', $oferta), [
            'asunto' => 'Mensaje individual',
            'mensaje' => 'Hola Beatriz, necesitamos confirmar tu horario.',
            'alumno_ids' => [$alumno1->id],
        ]);

        $response->assertRedirect(route('ofertas.show', $oferta));
        $response->assertSessionHas('success');

        Mail::assertSent(NotificacionMailable::class, 1);
        Mail::assertSent(NotificacionMailable::class, fn($mail) => $mail->hasTo($user1->email));
        Mail::assertNotSent(NotificacionMailable::class, fn($mail) => $mail->hasTo($user2->email));
    }

    /**
     * Una empresa colaboradora puede enviar mensajes a los candidatos de su propia oferta.
     */
    public function test_empresa_can_send_message_to_candidates_of_own_oferta(): void
    {
        Mail::fake();

        [$empresaUser, $empresa] = $this->createEmpresaUser();
        [$userAlumno, $alumno] = $this->createAlumno('Elena Mora', 'elena@test.com');

        $oferta = OfertaPractica::factory()->create([
            'empresa_id' => $empresa->id,
            'estado' => 'solicitada',
        ]);

        SolicitudPractica::factory()->create([
            'oferta_id' => $oferta->id,
            'alumno_id' => $alumno->id,
            'estado' => 'aceptado',
        ]);

        $response = $this->actingAs($empresaUser)->post(route('ofertas.mensaje-alumnos', $oferta), [
            'asunto' => 'Contacto desde Recursos Humanos',
            'mensaje' => 'Hola Elena, nos gustaría concertar una entrevista telefónica mañana.',
        ]);

        $response->assertRedirect(route('ofertas.show', $oferta));
        $response->assertSessionHas('success');

        Mail::assertSent(NotificacionMailable::class, 1);
        Mail::assertSent(NotificacionMailable::class, fn($mail) => $mail->hasTo($userAlumno->email));
    }

    /**
     * Una empresa no puede enviar mensajes en ofertas de otra empresa.
     */
    public function test_empresa_cannot_send_message_to_oferta_of_other_empresa(): void
    {
        [$empresaUserA, $empresaA] = $this->createEmpresaUser();
        [$empresaUserB, $empresaB] = $this->createEmpresaUser();

        $ofertaB = OfertaPractica::factory()->create([
            'empresa_id' => $empresaB->id,
        ]);

        $response = $this->actingAs($empresaUserA)->post(route('ofertas.mensaje-alumnos', $ofertaB), [
            'asunto' => 'Intento no autorizado',
            'mensaje' => 'Contenido no permitido',
        ]);

        $response->assertForbidden();
    }

    /**
     * Un alumno no puede enviar mensajes a los alumnos de la oferta.
     */
    public function test_alumno_cannot_send_message_to_oferta_alumnos(): void
    {
        [$empresaUser, $empresa] = $this->createEmpresaUser();
        [$userAlumno, $alumno] = $this->createAlumno('Felipe Sanz', 'felipe@test.com');

        $oferta = OfertaPractica::factory()->create([
            'empresa_id' => $empresa->id,
            'estado' => 'abierta',
        ]);

        $response = $this->actingAs($userAlumno)->post(route('ofertas.mensaje-alumnos', $oferta), [
            'asunto' => 'Mensaje no permitido',
            'mensaje' => 'Prueba de alumno',
        ]);

        $response->assertForbidden();

        // Tampoco debe ver el botón de enviar mensaje en ofertas.show
        $viewResponse = $this->actingAs($userAlumno)->get(route('ofertas.show', $oferta));
        $viewResponse->assertDontSee('Mensaje a alumnos');
        $viewResponse->assertDontSee('Contactar alumnado');
    }

    /**
     * Los alumnos con solicitud retirada quedan excluidos del envío de correo.
     */
    public function test_retired_solicitudes_do_not_receive_email(): void
    {
        Mail::fake();

        $profesor = $this->createProfesor();
        [$empresaUser, $empresa] = $this->createEmpresaUser();
        [$userActivo, $alumnoActivo] = $this->createAlumno('Alumno Activo', 'activo@test.com');
        [$userRetirado, $alumnoRetirado] = $this->createAlumno('Alumno Retirado', 'retirado@test.com');

        $oferta = OfertaPractica::factory()->create([
            'empresa_id' => $empresa->id,
            'estado' => 'solicitada',
        ]);

        SolicitudPractica::factory()->create([
            'oferta_id' => $oferta->id,
            'alumno_id' => $alumnoActivo->id,
            'estado' => 'aceptado',
        ]);

        SolicitudPractica::factory()->create([
            'oferta_id' => $oferta->id,
            'alumno_id' => $alumnoRetirado->id,
            'estado' => 'retirado',
        ]);

        $response = $this->actingAs($profesor)->post(route('ofertas.mensaje-alumnos', $oferta), [
            'asunto' => 'Comunicado importante',
            'mensaje' => 'Instrucciones solo para candidatos activos.',
        ]);

        $response->assertRedirect(route('ofertas.show', $oferta));

        Mail::assertSent(NotificacionMailable::class, 1);
        Mail::assertSent(NotificacionMailable::class, fn($mail) => $mail->hasTo($userActivo->email));
        Mail::assertNotSent(NotificacionMailable::class, fn($mail) => $mail->hasTo($userRetirado->email));
    }

    /**
     * Validación de campos requeridos (asunto y mensaje).
     */
    public function test_validation_requires_asunto_and_mensaje(): void
    {
        $profesor = $this->createProfesor();
        [$empresaUser, $empresa] = $this->createEmpresaUser();
        [$userAlumno, $alumno] = $this->createAlumno('Gloria Marín', 'gloria@test.com');

        $oferta = OfertaPractica::factory()->create([
            'empresa_id' => $empresa->id,
            'estado' => 'solicitada',
        ]);

        SolicitudPractica::factory()->create([
            'oferta_id' => $oferta->id,
            'alumno_id' => $alumno->id,
            'estado' => 'aceptado',
        ]);

        $response = $this->actingAs($profesor)->post(route('ofertas.mensaje-alumnos', $oferta), [
            'asunto' => '',
            'mensaje' => '',
        ]);

        $response->assertSessionHasErrors(['asunto', 'mensaje']);
    }
}
