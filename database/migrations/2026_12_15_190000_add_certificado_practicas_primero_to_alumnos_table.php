<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('alumnos', function (Blueprint $table) {
            if (! Schema::hasColumn('alumnos', 'certificado_practicas_primero_url')) {
                $table->string('certificado_practicas_primero_url', 500)->nullable()->after('horas_practicas_primero');
            }
        });
    }

    public function down(): void
    {
        Schema::table('alumnos', function (Blueprint $table) {
            if (Schema::hasColumn('alumnos', 'certificado_practicas_primero_url')) {
                $table->dropColumn('certificado_practicas_primero_url');
            }
        });
    }
};
