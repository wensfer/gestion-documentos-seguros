<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Copia digital de un documento (RF-17, HU-017, SOL-16). Inmutable: solo
 * created_at; no se modifica ni se elimina.
 */
class ArchivoDocumento extends Model
{
    public const UPDATED_AT = null;

    public const TIPOS_MIME = ['application/pdf', 'image/jpeg', 'image/png'];

    public const EXTENSIONES = ['pdf', 'jpg', 'jpeg', 'png'];

    /** Tamaño máximo en kilobytes (10 MB). */
    public const TAMANO_MAXIMO_KB = 10240;

    protected $table = 'archivos_documento';

    protected $fillable = [
        'documento_id',
        'nombre_original',
        'ruta',
        'tipo_mime',
        'tamano_bytes',
        'hash_sha256',
        'descripcion',
        'usuario_id',
    ];

    protected $hidden = ['ruta'];

    protected function casts(): array
    {
        return [
            'tamano_bytes' => 'integer',
        ];
    }

    public function documento(): BelongsTo
    {
        return $this->belongsTo(Documento::class);
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
