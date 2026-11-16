<?php

namespace Tests\Feature;

use App\Models\Empresa;
use App\Models\User;
use Tests\TestCase;

class BuscadorEmpresasIncluyeOcultasTest extends TestCase
{
    private function createAdmin(): User
    {
        return User::factory()->create([
            'roles' => [User::ROLE_ADMIN],
            'is_active' => true,
            'registration_status' => User::STATUS_APPROVED,
        ]);
    }

    public function test_sin_busqueda_empresas_ocultas_no_aparecen_por_defecto(): void
    {
        $admin = $this->createAdmin();

        $empresaVisible = Empresa::factory()->create([
            'nombre' => 'Visible ' . uniqid(),
            'is_active' => true,
            'admite_alumnos_curso_actual' => true,
        ]);

        $empresaInactiva = Empresa::factory()->create([
            'nombre' => 'Inactiva ' . uniqid(),
            'is_active' => false,
            'admite_alumnos_curso_actual' => true,
        ]);

        $empresaNoAdmite = Empresa::factory()->create([
            'nombre' => 'NoAdmite ' . uniqid(),
            'is_active' => true,
            'admite_alumnos_curso_actual' => false,
        ]);

        $response = $this->actingAs($admin)->get(route('empresas.index'));

        $response->assertOk();
        $empresas = $response->viewData('empresas');

        $this->assertTrue($empresas->pluck('id')->contains($empresaVisible->id));
        $this->assertFalse($empresas->pluck('id')->contains($empresaInactiva->id));
        $this->assertFalse($empresas->pluck('id')->contains($empresaNoAdmite->id));
    }

    public function test_buscador_por_nombre_incluye_empresas_inactivas_por_defecto(): void
    {
        $admin = $this->createAdmin();

        $nombreUnico = 'EmpresaSecretaInactiva ' . uniqid();
        $empresaInactiva = Empresa::factory()->create([
            'nombre' => $nombreUnico,
            'is_active' => false,
            'admite_alumnos_curso_actual' => true,
        ]);

        $response = $this->actingAs($admin)->get(route('empresas.index', ['search' => $nombreUnico]));

        $response->assertOk();
        $empresas = $response->viewData('empresas');
        $this->assertTrue($empresas->pluck('id')->contains($empresaInactiva->id));
        $response->assertSee($nombreUnico);
    }

    public function test_buscador_por_nombre_incluye_empresas_que_no_cogen_alumnado_por_defecto(): void
    {
        $admin = $this->createAdmin();

        $nombreUnico = 'EmpresaSinAlumnosEsteAno ' . uniqid();
        $empresaNoAdmite = Empresa::factory()->create([
            'nombre' => $nombreUnico,
            'is_active' => true,
            'admite_alumnos_curso_actual' => false,
        ]);

        $response = $this->actingAs($admin)->get(route('empresas.index', ['search' => $nombreUnico]));

        $response->assertOk();
        $empresas = $response->viewData('empresas');
        $this->assertTrue($empresas->pluck('id')->contains($empresaNoAdmite->id));
        $response->assertSee($nombreUnico);
        $response->assertSee('No coge este curso');
    }

    public function test_buscador_respeta_filtro_explicito_activo(): void
    {
        $admin = $this->createAdmin();

        $nombreComun = 'PrefijoComun ' . uniqid();
        $empresaActiva = Empresa::factory()->create([
            'nombre' => $nombreComun . ' Activa',
            'is_active' => true,
            'admite_alumnos_curso_actual' => true,
        ]);

        $empresaInactiva = Empresa::factory()->create([
            'nombre' => $nombreComun . ' Inactiva',
            'is_active' => false,
            'admite_alumnos_curso_actual' => true,
        ]);

        // Filtrando explícitamente active = 1 con búsqueda
        $response = $this->actingAs($admin)->get(route('empresas.index', [
            'search' => $nombreComun,
            'active' => '1',
        ]));

        $response->assertOk();
        $empresas = $response->viewData('empresas');
        $this->assertTrue($empresas->pluck('id')->contains($empresaActiva->id));
        $this->assertFalse($empresas->pluck('id')->contains($empresaInactiva->id));
    }

    public function test_buscador_respeta_filtro_explicito_admite_alumnos(): void
    {
        $admin = $this->createAdmin();

        $nombreComun = 'ComunAdmite ' . uniqid();
        $empresaSiAdmite = Empresa::factory()->create([
            'nombre' => $nombreComun . ' SiAdmite',
            'is_active' => true,
            'admite_alumnos_curso_actual' => true,
        ]);

        $empresaNoAdmite = Empresa::factory()->create([
            'nombre' => $nombreComun . ' NoAdmite',
            'is_active' => true,
            'admite_alumnos_curso_actual' => false,
        ]);

        // Filtrando explícitamente admite_alumnos = 1 con búsqueda
        $response = $this->actingAs($admin)->get(route('empresas.index', [
            'search' => $nombreComun,
            'admite_alumnos' => '1',
        ]));

        $response->assertOk();
        $empresas = $response->viewData('empresas');
        $this->assertTrue($empresas->pluck('id')->contains($empresaSiAdmite->id));
        $this->assertFalse($empresas->pluck('id')->contains($empresaNoAdmite->id));
    }

    public function test_vista_empresas_index_incluye_atributos_reactivos_en_buscador(): void
    {
        $admin = $this->createAdmin();

        $response = $this->actingAs($admin)->get(route('empresas.index'));

        $response->assertOk();
        $response->assertSee('onSearchInput', false);
        $response->assertSee('x-model="searchTerm"', false);
        $response->assertSee('x-model="activeVal"', false);
        $response->assertSee('x-model="admiteVal"', false);
    }
}
