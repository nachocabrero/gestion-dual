<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Mensaje extends Model
{
    use HasFactory;

    protected $table = 'mensajes';

    protected $fillable = [
        'remitente_id',
        'asunto',
        'cuerpo',
        'tipo_destinatario',
        'resumen_destinatarios',
        'total_destinatarios',
        'tiene_accion',
        'accion_texto',
        'accion_tipo',
        'oferta_id',
    ];

    protected $casts = [
        'tiene_accion' => 'boolean',
    ];

    /**
     * Oferta de prácticas asociada (opcional).
     */
    public function oferta(): BelongsTo
    {
        return $this->belongsTo(OfertaPractica::class, 'oferta_id');
    }

    /**
     * Usuario remitente del mensaje.
     */
    public function remitente(): BelongsTo
    {
        return $this->belongsTo(User::class, 'remitente_id');
    }

    /**
     * Usuarios destinatarios del mensaje con estado de lectura y respuesta interactiva.
     */
    public function destinatarios(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'mensaje_destinatarios')
            ->withPivot(['leido_at', 'token', 'respuesta', 'respondido_at'])
            ->withTimestamps();
    }

    /**
     * Destinatarios que han leído el mensaje.
     */
    public function destinatariosLeidos(): BelongsToMany
    {
        return $this->destinatarios()->wherePivotNotNull('leido_at');
    }

    /**
     * Destinatarios pendientes de lectura.
     */
    public function destinatariosPendientes(): BelongsToMany
    {
        return $this->destinatarios()->wherePivotNull('leido_at');
    }

    /**
     * Destinatarios que han aceptado la propuesta.
     */
    public function destinatariosAceptados(): BelongsToMany
    {
        return $this->destinatarios()->wherePivot('respuesta', 'aceptada');
    }

    /**
     * Destinatarios pendientes de respuesta cuando el mensaje tiene acción.
     */
    public function destinatariosPendientesRespuesta(): BelongsToMany
    {
        return $this->destinatarios()->wherePivotNull('respuesta');
    }

    /**
     * Total de destinatarios que han aceptado.
     */
    public function totalAceptados(): int
    {
        return $this->destinatariosAceptados()->count();
    }

    /**
     * Comprobar si un usuario específico ya aceptó la propuesta.
     */
    public function haAceptado(int $userId): bool
    {
        return $this->destinatarios()
            ->where('users.id', $userId)
            ->wherePivot('respuesta', 'aceptada')
            ->exists();
    }

    /**
     * Registrar la respuesta de un destinatario.
     */
    public function marcarRespuestaPor(int $userId, string $respuesta = 'aceptada'): void
    {
        $this->destinatarios()->updateExistingPivot($userId, [
            'respuesta' => $respuesta,
            'respondido_at' => now(),
            'leido_at' => now(),
        ]);
    }

    /**
     * Comprobar si un usuario específico ya leyó el mensaje.
     */
    public function esLeidoPor(int $userId): bool
    {
        return $this->destinatarios()
            ->where('users.id', $userId)
            ->wherePivotNotNull('leido_at')
            ->exists();
    }

    /**
     * Marcar como leído para un usuario destinatario.
     */
    public function marcarLeidoPor(int $userId): void
    {
        $this->destinatarios()->updateExistingPivot($userId, [
            'leido_at' => now(),
        ]);
    }
}
