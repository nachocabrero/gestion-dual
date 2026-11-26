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
        Schema::table('mensajes', function (Blueprint $table) {
            $table->boolean('tiene_accion')->default(false)->after('total_destinatarios');
            $table->string('accion_texto')->nullable()->after('tiene_accion');
            $table->string('accion_tipo')->nullable()->after('accion_texto'); // ej. 'aceptar_propuesta'
            $table->foreignId('oferta_id')->nullable()->after('accion_tipo')->constrained('ofertas_practicas')->nullOnDelete();
        });

        Schema::table('mensaje_destinatarios', function (Blueprint $table) {
            $table->string('token', 80)->nullable()->unique()->after('leido_at');
            $table->string('respuesta', 50)->nullable()->after('token'); // 'aceptada', 'rechazada'
            $table->timestamp('respondido_at')->nullable()->after('respuesta');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('mensaje_destinatarios', function (Blueprint $table) {
            $table->dropColumn(['respondido_at', 'respuesta', 'token']);
        });

        Schema::table('mensajes', function (Blueprint $table) {
            $table->dropConstrainedForeignId('oferta_id');
            $table->dropColumn(['accion_tipo', 'accion_texto', 'tiene_accion']);
        });
    }
};
