<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Evento de seguridad (HU-020, RNF-09). Se crea con RegistroEventosSeguridadService
 * y no se modifica ni se borra desde la API (RN-03). La tarea programada
 * model:prune depura los que superan la retención (routes/console.php).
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
    use MassPrunable;

    public const UPDATED_AT = null;

    /** Un valor de configuración erróneo (0, texto) no debe vaciar el registro. */
    public const RETENCION_MINIMA_DIAS = 30;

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

    /**
     * Eventos que superan la retención configurada.
     *
     * @return Builder<self>
     */
    public function prunable(): Builder
    {
        $dias = max(self::RETENCION_MINIMA_DIAS, (int) config('seguridad.eventos_retencion_dias'));

        return self::query()->where('created_at', '<', now()->subDays($dias));
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }
}
