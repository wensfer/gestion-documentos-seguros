<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Historial inmutable del documento (RF-10, RN-10). usuario_id NULL = "Sistema". */
class HistorialDocumento extends Model
{
    public const UPDATED_AT = null;

    public const EVENTO_REGISTRO = 'REGISTRO';
    public const EVENTO_CAMBIO_ESTADO = 'CAMBIO_ESTADO';
    public const EVENTO_RENOVACION = 'RENOVACION';
    public const EVENTO_REASIGNACION = 'REASIGNACION';
    public const EVENTO_MODIFICACION = 'MODIFICACION';

    /** Subida de una copia digital (RF-17, HU-017). */
    public const EVENTO_DIGITALIZACION = 'DIGITALIZACION';

    protected $table = 'historial_documentos';

    protected $fillable = [
        'documento_id',
        'evento',
        'estado_anterior',
        'estado_nuevo',
        'renovacion_id',
        'responsable_anterior_id',
        'responsable_nuevo_id',
        'detalle',
        'usuario_id',
    ];

    protected function casts(): array
    {
        return [
            'detalle' => 'array',
        ];
    }

    public function documento(): BelongsTo
    {
        return $this->belongsTo(Documento::class);
    }

    public function renovacion(): BelongsTo
    {
        return $this->belongsTo(Renovacion::class);
    }

    public function responsableAnterior(): BelongsTo
    {
        return $this->belongsTo(User::class, 'responsable_anterior_id');
    }

    public function responsableNuevo(): BelongsTo
    {
        return $this->belongsTo(User::class, 'responsable_nuevo_id');
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }
}
