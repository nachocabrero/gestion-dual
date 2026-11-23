<?php

namespace Tests\Feature;

use App\Models\Alumno;
use App\Models\Anotacion;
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
use Tests\TestCase;

class PracticasGruposSolicitudesYModalObservacionesTest extends TestCase
{
    use RefreshDatabase;

    private function createScenario(): array
    {
        $curso = CursoAcademico::create([
            'nombre' => '2026/2027',
            'fecha_inicio' => '2026-09-15',
            'fecha_fin' => '2027-06-25',
            'is_active' => true,
        ]);

        $familia = Familia::create([
            'nombre' => 'Informática Test ' . uniqid(),
            'codigo' => 'IFC' . rand(100, 999),
            'is_active' => true,
        ]);

        $ciclo = Ciclo::create([
            'familia_id' => $familia->id,
            'nombre' => 'Desarrollo de Aplicaciones Multiplataforma',
            'codigo' => 'DAM' . rand(100, 999),
            'grado' => 'superior',
            'duracion_anos' => 2,
            'is_active' => true,
        ]);

        $linea = Linea::create([
            'ciclo_id' => $ciclo->id,
            'nombre' => 'Línea Mañana',
            'turno' => 'manana',
            'is_active' => true,
        ]);

        $userProfesor = User::factory()->create([
            'name' => 'Profesor Tutor Observaciones',
            'roles' => [User::ROLE_PROFESOR],
            'is_active' => true,
        ]);
        $profesor = Profesor::create([
            'user_id' => $userProfesor->id,
            'familia_id' => $familia->id,
            'especialidad' => 'Informática',
            'es_tutor' => true,
        ]);

        $grupo = Grupo::create([
            'linea_id' => $linea->id,
            'curso_academico_id' => $curso->id,
            'tutor_id' => $userProfesor->id,
            'numero' => 2,
            'nombre' => '2º DAM Prácticas',
            'is_active' => true,
        ]);

        $empresa = Empresa::create([
            'nombre' => 'Tech Solutions Granada S.L.',
            'cif' => 'B' . rand(10000000, 99999999),
            'email' => 'info@techgranada.test',
            'is_active' => true,
        ]);

        // Alumno 1: con anotación / observación
        $userAlumno1 = User::factory()->create(['name' => 'Ana López García', 'roles' => [User::ROLE_ALUMNO], 'is_active' => true]);
        $alumno1 = Alumno::create(['user_id' => $userAlumno1->id]);
        $alumno1->grupos()->attach($grupo->id, ['curso_academico_id' => $curso->id]);

        Anotacion::create([
            'alumno_id' => $alumno1->id,
            'profesor_id' => $profesor->id,
            'titulo' => 'Rendimiento excelente en desarrollo backend',
            'contenido' => 'Ana demuestra grandes capacidades en Laravel y trabajo en equipo.',
            'puesto' => 1,
        ]);

        // Alumno 2: sin observaciones
        $userAlumno2 = User::factory()->create(['name' => 'Bruno Martín Castro', 'roles' => [User::ROLE_ALUMNO], 'is_active' => true]);
        $alumno2 = Alumno::create(['user_id' => $userAlumno2->id]);
        $alumno2->grupos()->attach($grupo->id, ['curso_academico_id' => $curso->id]);

        // Oferta con 2 plazas disponibles y 3 solicitudes
        $oferta = OfertaPractica::create([
            'empresa_id' => $empresa->id,
            'linea_id' => $linea->id,
            'curso_academico_id' => $curso->id,
            'titulo' => 'Desarrollador Web Junior',
            'especialidad_requerida' => 'Informática',
            'estado' => 'activa',
            'num_alumnos' => 2,
            'is_active' => true,
        ]);
        $oferta->grupos()->attach($grupo->id);

        // 3 solicitudes para la oferta
        SolicitudPractica::create([
            'oferta_id' => $oferta->id,
            'alumno_id' => $alumno1->id,
            'estado' => 'pendiente',
        ]);
        SolicitudPractica::create([
            'oferta_id' => $oferta->id,
            'alumno_id' => $alumno2->id,
            'estado' => 'pendiente',
        ]);
        $userAlumno3 = User::factory()->create(['name' => 'Carlos Ramos', 'roles' => [User::ROLE_ALUMNO], 'is_active' => true]);
        $alumno3 = Alumno::create(['user_id' => $userAlumno3->id]);
        $alumno3->grupos()->attach($grupo->id, ['curso_academico_id' => $curso->id]);
        SolicitudPractica::create([
            'oferta_id' => $oferta->id,
            'alumno_id' => $alumno3->id,
            'estado' => 'aceptado',
        ]);

        // Usuario coordinador para visualizar la vista
        $userCoordinador = User::factory()->create([
            'name' => 'Coordinador Dual Test',
            'roles' => [User::ROLE_COORDINADOR_DUAL],
            'is_active' => true,
        ]);

        return compact('curso', 'grupo', 'profesor', 'userProfesor', 'userCoordinador', 'alumno1', 'alumno2', 'alumno3', 'oferta', 'empresa');
    }

    public function test_columna_solicitudes_muestra_cabecera_y_total_de_solicitudes_en_plazas_disponibles()
    {
        $data = $this->createScenario();

        $response = $this->actingAs($data['userCoordinador'])
            ->get(route('practicas.grupos.show', $data['grupo']));

        $response->assertStatus(200);

        // Verifica que la cabecera "Solicitudes" existe en la sección de plazas disponibles
        $response->assertSee('Solicitudes');

        // Verifica que muestra el conteo exacto de solicitudes (3 solicitudes)
        $response->assertSee('3');
        $response->assertSee('3 solicitudes');

        // Verifica que la columna Detalle asignación muestra el desglose de plazas asignadas/totales
        $response->assertSee('Detalle asignación');
        $response->assertSee('1 / 2');
        $response->assertSee('1 / 2 asignadas');
    }

    public function test_alumno_con_observaciones_muestra_boton_y_modal_flotante_con_datos()
    {
        $data = $this->createScenario();

        $response = $this->actingAs($data['userCoordinador'])
            ->get(route('practicas.grupos.show', $data['grupo']));

        $response->assertStatus(200);

        // Ana López tiene 1 observación: debe mostrar el badge/botón interactivo
        $response->assertSee('💬 1 obs.');
        $response->assertSee('openObservaciones');
        $response->assertSee('Ana López García');

        // Estructura del modal flotante presente en la vista
        $response->assertSee('x-show="modalObsOpen"', false);
        $response->assertSee('modal-observaciones-title');
        $response->assertSee('Observaciones de evaluación');
        $response->assertSee('modalAlumnoNombre');
        $response->assertSee('modalObservaciones');
        $response->assertSee('obs.profesor_nombre');
        $response->assertSee('obs.contenido');
    }

    public function test_alumno_con_practica_asignada_tambien_puede_mostrar_observaciones()
    {
        $data = $this->createScenario();

        // Creamos una práctica confirmada para el alumno 1 (Ana) que tiene observación
        Practica::create([
            'alumno_id' => $data['alumno1']->id,
            'empresa_id' => $data['empresa']->id,
            'grupo_id' => $data['grupo']->id,
            'curso_academico_id' => $data['curso']->id,
            'modalidad' => 'dual',
            'estado' => 'en_curso',
            'fecha_inicio' => '2027-03-15',
            'fecha_fin' => '2027-06-15',
            'horas_totales' => 380,
            'puesto' => 'Desarrollador Web',
        ]);

        $response = $this->actingAs($data['userCoordinador'])
            ->get(route('practicas.grupos.show', $data['grupo']));

        $response->assertStatus(200);

        // Ana ahora está en "Alumnos con práctica asignada" y debe tener su botón de observación
        $response->assertSee('💬 1 obs.');
        $response->assertSee('modalObsOpen');
    }
}
