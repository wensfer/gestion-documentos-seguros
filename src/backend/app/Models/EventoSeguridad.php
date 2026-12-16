<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Evento de seguridad (HU-020, RNF-09). Se crea con RegistroEventosSeguridadService
 * y no se modifica ni se borra desde la API (RN-03).
 *
 * @property int $id
 * @property string $tipo
 * @property int|null $usuario_id
 * @property string|null $correo
 * @property string|null $ip
 * @property string $metodo
 * @property string $ruta
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property-read User|null $usuario
 */
class EventoSeguridad extends Model
{
    public const UPDATED_AT = null;

    public const LOGIN_EXITOSO = 'LOGIN_EXITOSO';
    public const LOGIN_FALLIDO = 'LOGIN_FALLIDO';
    public const LOGIN_BLOQUEADO = 'LOGIN_BLOQUEADO';
    public const ACCESO_DENEGADO = 'ACCESO_DENEGADO';

    public const TIPOS = [
        self::LOGIN_EXITOSO,
        self::LOGIN_FALLIDO,
        self::LOGIN_BLOQUEADO,
        self::ACCESO_DENEGADO,
    ];

    protected $table = 'eventos_seguridad';

    protected $fillable = [
        'tipo',
        'usuario_id',
        'correo',
        'ip',
        'metodo',
        'ruta',
    ];

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }
}
