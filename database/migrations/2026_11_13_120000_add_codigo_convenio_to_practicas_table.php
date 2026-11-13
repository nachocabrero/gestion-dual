<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use App\Models\Practica;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (!Schema::hasColumn('practicas', 'codigo_convenio')) {
            Schema::table('practicas', function (Blueprint $table) {
                $table->string('codigo_convenio', 120)->nullable()->after('convenio_firmado')->index();
            });
        }

        // Backfill existing practices if any
        try {
            $practicas = Practica::with(['alumno.user', 'alumno.grupos.linea.ciclo', 'empresa', 'oferta.grupos.linea.ciclo'])->whereNull('codigo_convenio')->get();
            foreach ($practicas as $practica) {
                if ($practica->alumno) {
                    $codigo = Practica::generarCodigoConvenioParaPractica($practica);
                    $practica->codigo_convenio = $codigo;
                    $practica->saveQuietly();
                }
            }
        } catch (\Throwable $e) {
            // Ignore during raw migration before model logic is refreshed
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('practicas', 'codigo_convenio')) {
            Schema::table('practicas', function (Blueprint $table) {
                $table->dropColumn('codigo_convenio');
            });
        }
    }
};
