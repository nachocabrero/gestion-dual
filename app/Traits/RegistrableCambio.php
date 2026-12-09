<?php

namespace App\Traits;

use App\Models\Cambio;
use Illuminate\Support\Facades\Auth;

trait RegistrableCambio
{
    /**
     * Interceptar cambios y registrarlos
     */
    protected static function bootRegistrableCambio()
    {
        static::created(function ($model) {
            $descripcion = 'Registro creado';
            if ($model instanceof \App\Models\ComunicacionEmpresa) {
                $empresaNombre = $model->empresa?->nombre;
                $descripcion = 'Comunicación creada (' . ($model->tipo_label ?? $model->tipo) . ')' . ($empresaNombre ? " con {$empresaNombre}" : '');
            }

            self::registrarCambio(
                $model,
                'created',
                descripcion: $descripcion,
                despues: $model->toArray()
            );
        });

        static::updated(function ($model) {
            $changes = $model->getChanges();
            $original = $model->getOriginal();

            if (empty($changes)) {
                return;
            }

            // Si cambió el estado, registrar como especial
            if (isset($changes['estado'])) {
                $antes = $original['estado'] ?? null;
                $despues = $changes['estado'];
                self::registrarCambio(
                    $model,
                    'estado_cambiado',
                    campo: 'estado',
                    antes: ['estado' => $antes],
                    despues: ['estado' => $despues],
                    descripcion: "Estado cambiado: {$antes} → {$despues}"
                );
                return;
            }

            // Cambios genéricos por campo
            foreach ($changes as $campo => $nuevoValor) {
                $valorAnterior = $original[$campo] ?? null;
                $antesFormateado = $valorAnterior instanceof \DateTimeInterface
                    ? $valorAnterior->format('Y-m-d H:i:s')
                    : $valorAnterior;
                $despuesFormateado = $nuevoValor instanceof \DateTimeInterface
                    ? $nuevoValor->format('Y-m-d H:i:s')
                    : $nuevoValor;

                self::registrarCambio(
                    $model,
                    'updated',
                    campo: $campo,
                    antes: [$campo => $antesFormateado],
                    despues: [$campo => $despuesFormateado],
                    descripcion: "{$campo} cambiado: " . self::formatearValorDescripcion($antesFormateado) . " → " . self::formatearValorDescripcion($despuesFormateado)
                );
            }
        });

        static::deleted(function ($model) {
            $descripcion = 'Registro eliminado';
            if ($model instanceof \App\Models\ComunicacionEmpresa) {
                $empresaNombre = $model->empresa?->nombre;
                $descripcion = 'Comunicación eliminada (' . ($model->tipo_label ?? $model->tipo) . ')' . ($empresaNombre ? " con {$empresaNombre}" : '');
            }

            self::registrarCambio(
                $model,
                'deleted',
                descripcion: $descripcion,
                despues: $model->toArray()
            );
        });
    }

    /**
     * Formatear un valor para la descripción textual del cambio.
     */
    private static function formatearValorDescripcion(mixed $valor): string
    {
        if ($valor instanceof \DateTimeInterface) {
            return "'" . $valor->format('Y-m-d H:i:s') . "'";
        }

        return var_export($valor, true);
    }

    /**
     * Registrar un cambio manualmente
     */
    public static function registrarCambio($registrable, string $accion, string $campo = null, array $antes = null, array $despues = null, string $descripcion = null)
    {
        Cambio::create([
            'registrable_type' => get_class($registrable),
            'registrable_id' => $registrable->getKey(),
            'accion' => $accion,
            'campo' => $campo,
            'antes' => $antes,
            'despues' => $despues,
            'descripcion' => $descripcion,
            'usuario_id' => Auth::id(),
        ]);
    }

    /**
     * Obtener los cambios de este modelo
     */
    public function cambios()
    {
        return $this->morphMany(Cambio::class, 'registrable')
            ->orderBy('created_at', 'desc');
    }
}