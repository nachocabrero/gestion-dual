<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Modificar columna alumno_id en practicas para permitir nulo (no compatible con ->change() en SQLite sin doctrine/dbal)
        if (DB::getDriverName() !== 'sqlite') {
            Schema::table('practicas', function (Blueprint $table) {
                $table->unsignedBigInteger('alumno_id')->nullable()->change();
            });
        }

        // 2. Crear tabla pivote alumno_practica
        Schema::create('alumno_practica', function (Blueprint $table) {
            $table->id();
            $table->foreignId('practica_id')->constrained('practicas')->onDelete('cascade');
            $table->foreignId('alumno_id')->constrained('alumnos')->onDelete('cascade');
            $table->timestamps();

            $table->unique(['practica_id', 'alumno_id']);
        });

        // 3. Migrar alumnos existentes de practicas a la tabla pivote
        $practicas = DB::table('practicas')->whereNotNull('alumno_id')->get();
        foreach ($practicas as $p) {
            DB::table('alumno_practica')->insertOrIgnore([
                'practica_id' => $p->id,
                'alumno_id' => $p->alumno_id,
                'created_at' => $p->created_at ?? now(),
                'updated_at' => $p->updated_at ?? now(),
            ]);
        }

        // 4. Unificar prácticas de Cívica (oferta 2781) si existen en base de datos
        $civicaPracticas = DB::table('practicas')
            ->where(function ($q) {
                $q->whereIn('id', [1120, 1121, 1122, 1123])
                  ->orWhere('oferta_id', 2781);
            })
            ->get();

        if ($civicaPracticas->count() > 1) {
            $mainPractica = $civicaPracticas->firstWhere('id', 1120) ?? $civicaPracticas->first();
            $allAlumnoIds = $civicaPracticas->pluck('alumno_id')->filter()->unique()->values();

            foreach ($allAlumnoIds as $aId) {
                DB::table('alumno_practica')->updateOrInsert(
                    ['practica_id' => $mainPractica->id, 'alumno_id' => $aId],
                    ['created_at' => now(), 'updated_at' => now()]
                );
            }

            // Actualizar código de convenio a {GRUPO}_{EMPRESA}_Varios
            $partesCodigo = explode('_', $mainPractica->codigo_convenio ?? '');
            $grupoCodigo = !empty($partesCodigo[0]) ? $partesCodigo[0] : '2DAM M';
            $empresaCodigo = !empty($partesCodigo[1]) ? $partesCodigo[1] : 'Cívica';
            $nuevoCodigo = "{$grupoCodigo}_{$empresaCodigo}_Varios";

            DB::table('practicas')->where('id', $mainPractica->id)->update([
                'codigo_convenio' => $nuevoCodigo,
            ]);

            // Eliminar registros duplicados
            $duplicadosIds = $civicaPracticas->pluck('id')->reject(fn ($id) => $id == $mainPractica->id)->values();
            DB::table('alumno_practica')->whereIn('practica_id', $duplicadosIds)->delete();
            DB::table('practicas')->whereIn('id', $duplicadosIds)->delete();
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('alumno_practica');
    }
};
