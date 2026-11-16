<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use App\Models\Practica;
use App\Models\Profesor;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (!Schema::hasColumn('practicas', 'tutor_docente_id')) {
            Schema::table('practicas', function (Blueprint $table) {
                $table->foreignId('tutor_docente_id')
                    ->nullable()
                    ->after('tutor_laboral_id')
                    ->constrained('profesores')
                    ->nullOnDelete();
            });
        }

        // Backfill existing practices if any without tutor docente
        try {
            $practicas = Practica::with(['alumno', 'oferta'])->whereNull('tutor_docente_id')->get();
            $primerProfesorId = Profesor::active()->first()?->id ?? Profesor::first()?->id;

            foreach ($practicas as $practica) {
                $tutorId = null;

                // Intentar obtener desde alumno.tutor_practicas_id (que referencia user_id)
                if ($practica->alumno?->tutor_practicas_id) {
                    $prof = Profesor::where('user_id', $practica->alumno->tutor_practicas_id)->first();
                    if ($prof) {
                        $tutorId = $prof->id;
                    }
                }

                // Si no, intentar desde el creador de la oferta si es profesor
                if (!$tutorId && $practica->oferta?->creador_id) {
                    $prof = Profesor::where('user_id', $practica->oferta->creador_id)->first();
                    if ($prof) {
                        $tutorId = $prof->id;
                    }
                }

                if (!$tutorId) {
                    $tutorId = $primerProfesorId;
                }

                if ($tutorId) {
                    $practica->tutor_docente_id = $tutorId;
                    $practica->saveQuietly();
                }
            }
        } catch (\Throwable $e) {
            // Ignorar en entorno inicial si no hay tablas
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('practicas', 'tutor_docente_id')) {
            Schema::table('practicas', function (Blueprint $table) {
                $table->dropForeign(['tutor_docente_id']);
                $table->dropColumn('tutor_docente_id');
            });
        }
    }
};
