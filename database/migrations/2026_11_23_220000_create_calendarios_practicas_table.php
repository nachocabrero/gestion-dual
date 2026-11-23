<?php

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
        Schema::create('calendarios_practicas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('curso_academico_id')->constrained('cursos_academicos')->onDelete('cascade');
            $table->string('nombre', 150);
            $table->date('fecha_inicio');
            $table->date('fecha_fin');
            $table->decimal('horas_diarias', 4, 1)->default(7.0);
            $table->unsignedInteger('horas_totales');
            $table->text('descripcion')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['curso_academico_id', 'is_active']);
        });

        Schema::table('ofertas_practicas', function (Blueprint $table) {
            $table->foreignId('calendario_practica_id')
                ->nullable()
                ->after('curso_academico_id')
                ->constrained('calendarios_practicas')
                ->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('ofertas_practicas', function (Blueprint $table) {
            $table->dropForeign(['calendario_practica_id']);
            $table->dropColumn('calendario_practica_id');
        });

        Schema::dropIfExists('calendarios_practicas');
    }
};
