<?php

use App\Models\Alumno;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('alumnos', function (Blueprint $table) {
            $table->boolean('tiene_numero_seguridad_social')->default(false)->after('tiene_vehiculo_propio');
        });

        // Actualizar la base de datos actual:
        // Al alumnado de segundo que ya ha hecho prácticas en primero, marcar este check.
        try {
            $alumnos = Alumno::with(['grupos', 'practicas'])->get();
            foreach ($alumnos as $alumno) {
                if ($alumno->esSegundoCurso() && ($alumno->haRealizadoPracticasPrimero() || $alumno->practicas()->exists())) {
                    $alumno->update(['tiene_numero_seguridad_social' => true]);
                }
            }
        } catch (\Throwable $e) {
            // Silencioso en caso de pruebas o esquemas vacíos iniciales
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('alumnos', function (Blueprint $table) {
            $table->dropColumn('tiene_numero_seguridad_social');
        });
    }
};
