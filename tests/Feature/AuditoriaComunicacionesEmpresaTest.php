<?php

namespace Tests\Feature;

use App\Models\Cambio;
use App\Models\ComunicacionEmpresa;
use App\Models\CursoAcademico;
use App\Models\Empresa;
use App\Models\Profesor;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuditoriaComunicacionesEmpresaTest extends TestCase
{
    use RefreshDatabase;

    private function createSetup(): array
    {
        $curso = CursoAcademico::create([
            'nombre' => '2026-2027',
            'fecha_inicio' => now()->startOfYear(),
            'fecha_fin' => now()->endOfYear(),
            'is_active' => true,
        ]);

        $admin = User::factory()->admin()->create([
            'name' => 'Admin Auditor',
            'is_active' => true,
            'consent_rgpd' => true,
            'consent_rgpd_at' => now(),
        ]);

        $profUser = User::factory()->create([
            'name' => 'José María Molina',
            'email' => 'jmmolina_test@ieshlanz.es',
            'roles' => [User::ROLE_PROFESOR],
            'is_active' => true,
            'consent_rgpd' => true,
            'consent_rgpd_at' => now(),
        ]);
        $profesor = Profesor::factory()->create(['user_id' => $profUser->id]);

        $empresa = Empresa::factory()->create([
            'nombre' => 'Alten Test SL',
            'profesor_id' => $profesor->id,
            'is_active' => true,
        ]);

        return compact('curso', 'admin', 'profUser', 'profesor', 'empresa');
    }

    public function test_crear_editar_y_eliminar_comunicacion_registra_auditoria_con_instantaneas(): void
    {
        $env = $this->createSetup();

        // 1. Crear comunicación como profesor
        $resStore = $this->actingAs($env['profUser'])->post(route('empresas.comunicaciones.store', $env['empresa']), [
            'tipo' => 'email',
            'motivo' => 'Envío inicial de CVs a Alten Test SL.',
            'respuesta' => 'Pendiente de valoración.',
        ]);
        $resStore->assertRedirect();

        $comunicacion = ComunicacionEmpresa::where('empresa_id', $env['empresa']->id)->firstOrFail();

        $cambioCreate = Cambio::where('registrable_type', ComunicacionEmpresa::class)
            ->where('registrable_id', $comunicacion->id)
            ->where('accion', 'created')
            ->first();

        $this->assertNotNull($cambioCreate);
        $this->assertEquals($env['profUser']->id, $cambioCreate->usuario_id);
        $this->assertStringContainsString('Alten Test SL', $cambioCreate->descripcion);
        $this->assertIsArray($cambioCreate->despues);
        $this->assertEquals('Envío inicial de CVs a Alten Test SL.', $cambioCreate->despues['motivo']);

        // 2. Actualizar comunicación
        $resUpdate = $this->actingAs($env['profUser'])->put(route('empresas.comunicaciones.update', [$env['empresa'], $comunicacion]), [
            'tipo' => 'telefono',
            'motivo' => 'Envío inicial de CVs a Alten Test SL.',
            'respuesta' => 'Confirmada entrevista técnica.',
        ]);
        $resUpdate->assertRedirect();

        $cambioUpdateRespuesta = Cambio::where('registrable_type', ComunicacionEmpresa::class)
            ->where('registrable_id', $comunicacion->id)
            ->where('accion', 'updated')
            ->where('campo', 'respuesta')
            ->first();

        $this->assertNotNull($cambioUpdateRespuesta);
        $this->assertEquals('Pendiente de valoración.', $cambioUpdateRespuesta->antes['respuesta']);
        $this->assertEquals('Confirmada entrevista técnica.', $cambioUpdateRespuesta->despues['respuesta']);

        // Asegurar que updated_at no guarda volcado Carbon::__set_state
        $cambioUpdateFecha = Cambio::where('registrable_type', ComunicacionEmpresa::class)
            ->where('registrable_id', $comunicacion->id)
            ->where('accion', 'updated')
            ->where('campo', 'updated_at')
            ->first();
        if ($cambioUpdateFecha) {
            $this->assertStringNotContainsString('__set_state', $cambioUpdateFecha->descripcion);
        }

        // 3. Eliminar comunicación
        $comId = $comunicacion->id;
        $resDelete = $this->actingAs($env['profUser'])->delete(route('empresas.comunicaciones.destroy', [$env['empresa'], $comunicacion]));
        $resDelete->assertRedirect();

        $cambioDelete = Cambio::where('registrable_type', ComunicacionEmpresa::class)
            ->where('registrable_id', $comId)
            ->where('accion', 'deleted')
            ->first();

        $this->assertNotNull($cambioDelete);
        $this->assertEquals($env['profUser']->id, $cambioDelete->usuario_id);
        $this->assertStringContainsString('Alten Test SL', $cambioDelete->descripcion);
        $this->assertEquals('Confirmada entrevista técnica.', $cambioDelete->despues['respuesta']);
    }

    public function test_panel_cambios_filtra_por_comunicacion_empresa_y_por_profesor_y_muestra_detalle(): void
    {
        $env = $this->createSetup();

        $this->actingAs($env['profUser'])->post(route('empresas.comunicaciones.store', $env['empresa']), [
            'tipo' => 'email',
            'motivo' => 'Contacto con Horizontes',
            'respuesta' => 'Quieren perfil de ASIR',
        ]);

        // Crear un cambio de otro tipo para comprobar el filtrado por ComunicacionEmpresa
        $env['empresa']->update(['telefono' => '958112233']);

        // El listado sin filtrar incluye al profesor en el selector de usuario y la opción Comunicaciones Empresa en tipo
        $resIndex = $this->actingAs($env['admin'])->get(route('admin.cambios.index'));
        $resIndex->assertOk();
        $resIndex->assertSee('Comunicaciones Empresa');
        $resIndex->assertSee('José María Molina');
        $resIndex->assertSee('Alten Test SL');

        // Filtrar por registrable_type = ComunicacionEmpresa y usuario_id = profesor
        $resFiltered = $this->actingAs($env['admin'])->get(route('admin.cambios.index', [
            'registrable_type' => ComunicacionEmpresa::class,
            'usuario_id' => $env['profUser']->id,
        ]));

        $resFiltered->assertOk();
        $cambiosView = $resFiltered->viewData('cambios');
        $this->assertGreaterThanOrEqual(1, $cambiosView->total());
        foreach ($cambiosView as $c) {
            $this->assertEquals(ComunicacionEmpresa::class, $c->registrable_type);
            $this->assertEquals($env['profUser']->id, $c->usuario_id);
        }

        // Verificar que la vista detalle muestra correctamente el nombre ($cambio->usuario->name) y los datos
        $cambio = $cambiosView->first();
        $resShow = $this->actingAs($env['admin'])->get(route('admin.cambios.show', $cambio));
        $resShow->assertOk();
        $resShow->assertSee('José María Molina');
        $resShow->assertSee('Contacto con Horizontes');
    }
}
