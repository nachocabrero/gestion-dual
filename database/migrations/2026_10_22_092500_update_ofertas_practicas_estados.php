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
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE ofertas_practicas MODIFY COLUMN estado VARCHAR(30) NOT NULL DEFAULT 'pendiente'");
            DB::table('ofertas_practicas')->where('estado', 'activa')->update(['estado' => 'abierta']);
        } elseif (DB::getDriverName() === 'sqlite') {
            DB::statement('DROP INDEX IF EXISTS ofertas_practicas_estado_especialidad_requerida_index');
            DB::statement("ALTER TABLE ofertas_practicas ADD COLUMN estado_tmp VARCHAR(30) NOT NULL DEFAULT 'pendiente'");
            DB::statement("UPDATE ofertas_practicas SET estado_tmp = CASE WHEN estado = 'activa' THEN 'abierta' ELSE estado END");
            DB::statement('ALTER TABLE ofertas_practicas DROP COLUMN estado');
            DB::statement('ALTER TABLE ofertas_practicas RENAME COLUMN estado_tmp TO estado');
            DB::statement('CREATE INDEX ofertas_practicas_estado_especialidad_requerida_index ON ofertas_practicas (estado, especialidad_requerida)');
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::table('ofertas_practicas')->where('estado', 'abierta')->update(['estado' => 'activa']);
            DB::statement("ALTER TABLE ofertas_practicas MODIFY COLUMN estado ENUM('pendiente', 'activa', 'cerrada') NOT NULL DEFAULT 'pendiente'");
        }
    }
};
