<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Registro inmutable (RN-10): solo se crea, nunca se modifica ni se elimina. */
class Renovacion extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'renovaciones';

    protected $fillable = [
        'documento_id',
        'fecha_vigencia_anterior',
        'fecha_vencimiento_anterior',
        'fecha_vigencia_nueva',
        'fecha_vencimiento_nueva',
        'observaciones',
        'usuario_id',
    ];

    protected function casts(): array
    {
        return [
            'fecha_vigencia_anterior' => 'date',
            'fecha_vencimiento_anterior' => 'date',
            'fecha_vigencia_nueva' => 'date',
            'fecha_vencimiento_nueva' => 'date',
        ];
    }

    public function documento(): BelongsTo
    {
        return $this->belongsTo(Documento::class);
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }
}
