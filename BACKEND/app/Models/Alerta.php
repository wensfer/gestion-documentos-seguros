<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Alerta de vencimiento (RN-03). No se elimina.
 *
 * PRD v0.6 (docs/agentes/04 solucion.md):
 * - Una alerta ACTIVA por documento, umbral y ciclo (RN-04), garantizada por el
 *   índice único parcial uq_alertas_documento_umbral_ciclo. La revisión diaria
 *   inserta con Alerta::insertOrIgnore([...]) y es idempotente (RN-06, SOL-04).
 * - Pendiente = ACTIVA y del ciclo actual del documento (scopePendientes).
 * - Solo cambian estado (invalidación al corregir el vencimiento, SOL-03, o al
 *   renovar, SOL-11) y
 *   destinatario_id (transferencia de pendientes al reasignar, SOL-02).
 * - correo_enviado_at: fecha del aviso por correo; se escribe una sola vez
 *   (RF-18, SOL-17).
 */
class Alerta extends Model
{
    public const UMBRALES = [30, 15, 7];

    public const ESTADO_ACTIVA = 'ACTIVA';
    public const ESTADO_INVALIDADA = 'INVALIDADA';

    protected $table = 'alertas';

    /**
     * estado no es asignable: una alerta nace ACTIVA y solo pasa a INVALIDADA
     * mediante invalidar() (RN-04).
     */
    protected $fillable = [
        'documento_id',
        'umbral',
        'fecha_vencimiento_ciclo',
        'destinatario_id',
    ];

    protected $attributes = [
        'estado' => self::ESTADO_ACTIVA,
    ];

    protected function casts(): array
    {
        return [
            'umbral' => 'integer',
            'fecha_vencimiento_ciclo' => 'date',
            'correo_enviado_at' => 'datetime',
        ];
    }

    /**
     * Umbral más urgente alcanzado (PRD RN-06, SOL-04): el menor de 30, 15 y 7
     * que sea >= días restantes. null si faltan más de 30 días o ya venció
     * (no se generan alertas obsoletas).
     */
    public static function umbralMasUrgente(int $diasRestantes): ?int
    {
        if ($diasRestantes < 0 || $diasRestantes > max(self::UMBRALES)) {
            return null;
        }

        return min(array_filter(self::UMBRALES, fn (int $umbral) => $umbral >= $diasRestantes));
    }

    public function documento(): BelongsTo
    {
        return $this->belongsTo(Documento::class);
    }

    public function destinatario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'destinatario_id');
    }

    public function scopeActivas(Builder $query): Builder
    {
        return $query->where('estado', self::ESTADO_ACTIVA);
    }

    public function scopeInvalidadas(Builder $query): Builder
    {
        return $query->where('estado', self::ESTADO_INVALIDADA);
    }

    /**
     * Alertas ACTIVAS del ciclo de vigencia actual de su documento (PRD 1.5).
     * Son las que se transfieren al reasignar y se invalidan al corregir.
     */
    public function scopePendientes(Builder $query): Builder
    {
        return $query->activas()
            ->whereHas('documento', fn (Builder $documento) => $documento
                ->whereColumn('documentos.fecha_vencimiento', 'alertas.fecha_vencimiento_ciclo'));
    }

    public function estaActiva(): bool
    {
        return $this->estado === self::ESTADO_ACTIVA;
    }

    /**
     * Marca la alerta como INVALIDADA (corrección efectiva del vencimiento,
     * RN-04, SOL-03). No hace nada si ya lo estaba; nunca vuelve a ACTIVA.
     */
    public function invalidar(): void
    {
        if (! $this->estaActiva()) {
            return;
        }

        $this->forceFill(['estado' => self::ESTADO_INVALIDADA])->save();
    }
}
