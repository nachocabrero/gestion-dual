<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('alumnos', function (Blueprint $table) {
            if (! Schema::hasColumn('alumnos', 'numero_seguridad_social')) {
                $table->string('numero_seguridad_social', 30)->nullable()->after('tiene_numero_seguridad_social');
            }
        });
    }

    public function down(): void
    {
        Schema::table('alumnos', function (Blueprint $table) {
            if (Schema::hasColumn('alumnos', 'numero_seguridad_social')) {
                $table->dropColumn('numero_seguridad_social');
            }
        });
    }
};
