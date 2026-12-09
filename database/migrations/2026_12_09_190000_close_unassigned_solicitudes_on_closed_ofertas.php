<?php

use App\Models\OfertaPractica;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Desasigna candidatos no formalizados de ofertas que ya están cerradas.
     */
    public function up(): void
    {
        OfertaPractica::where('estado', OfertaPractica::ESTADO_CERRADA)
            ->each(function (OfertaPractica $oferta) {
                OfertaPractica::desasignarCandidatosNoAsignados($oferta);
            });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Operación de saneamiento de estados no reversible automáticamente.
    }
};
