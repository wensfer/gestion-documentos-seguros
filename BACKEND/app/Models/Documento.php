<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Documento extends Model
{
    public const ESTADO_VIGENTE = 'VIGENTE';
    public const ESTADO_PROXIMO_A_VENCER = 'PROXIMO_A_VENCER';
    public const ESTADO_VENCIDO = 'VENCIDO';

    protected $table = 'documentos';

    /**
     * estado, responsable_id y registrado_por_id no son asignables desde
     * formularios: el estado se calcula (RN-02), el responsable solo cambia
     * por reasignación (RF-13) y el registrador no se modifica (HU-015 RN-02).
     */
    protected $fillable = [
        'codigo',
        'nombre',
        'tipo_documento_id',
        'cliente_id',
        'numero_poliza',
        'fecha_vigencia',
        'fecha_vencimiento',
        'observaciones',
    ];

    protected function casts(): array
    {
        return [
            'fecha_vigencia' => 'date',
            'fecha_vencimiento' => 'date',
        ];
    }

    /** Días restantes = fecha de vencimiento − fecha actual (PRD RN-01). */
    public static function diasRestantes(CarbonInterface $vencimiento, CarbonInterface $hoy): int
    {
        return (int) $hoy->copy()->startOfDay()->diffInDays($vencimiento->copy()->startOfDay(), false);
    }

    /** Vigente (> 30), Próximo a vencer (0..30), Vencido (< 0). PRD RN-01. */
    public static function calcularEstado(CarbonInterface $vencimiento, CarbonInterface $hoy): string
    {
        $dias = self::diasRestantes($vencimiento, $hoy);

        return match (true) {
            $dias > 30 => self::ESTADO_VIGENTE,
            $dias >= 0 => self::ESTADO_PROXIMO_A_VENCER,
            default => self::ESTADO_VENCIDO,
        };
    }

    /** RN-09: no puede haber dos documentos del mismo tipo, cliente y fechas. */
    public static function existeDuplicado(
        int $tipoId,
        int $clienteId,
        CarbonInterface $vigencia,
        CarbonInterface $vencimiento,
        ?int $exceptoId = null,
    ): bool {
        return self::query()
            ->where('tipo_documento_id', $tipoId)
            ->where('cliente_id', $clienteId)
            ->whereDate('fecha_vigencia', $vigencia->format('Y-m-d'))
            ->whereDate('fecha_vencimiento', $vencimiento->format('Y-m-d'))
            ->when($exceptoId, fn ($q) => $q->whereKeyNot($exceptoId))
            ->exists();
    }

    /** SOL-01: el SEG solo ve sus documentos asignados; ADM y SUPER, todos. */
    public function scopeVisiblesPara(Builder $query, User $usuario): Builder
    {
        return $usuario->rol === User::ROL_SEG
            ? $query->where('documentos.responsable_id', $usuario->id)
            : $query;
    }

    public function tipoDocumento(): BelongsTo
    {
        return $this->belongsTo(TipoDocumento::class);
    }

    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class);
    }

    public function responsable(): BelongsTo
    {
        return $this->belongsTo(User::class, 'responsable_id');
    }

    public function registradoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'registrado_por_id');
    }

    public function renovaciones(): HasMany
    {
        return $this->hasMany(Renovacion::class);
    }

    public function alertas(): HasMany
    {
        return $this->hasMany(Alerta::class);
    }

    /** Copias digitales del documento (RF-17, HU-017). */
    public function archivos(): HasMany
    {
        return $this->hasMany(ArchivoDocumento::class);
    }

    public function historial(): HasMany
    {
        return $this->hasMany(HistorialDocumento::class);
    }
}
