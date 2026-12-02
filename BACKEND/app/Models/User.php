<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    public const ROL_ADM = 'ADM';
    public const ROL_SEG = 'SEG';
    public const ROL_SUPER = 'SUPER';

    public const ROLES = [self::ROL_ADM, self::ROL_SEG, self::ROL_SUPER];

    public const ESTADO_ACTIVO = 'ACTIVO';
    public const ESTADO_INACTIVO = 'INACTIVO';

    /**
     * estado no es asignable: solo cambia mediante EstadoUsuarioService, que
     * aplica RN-11 (SEG con documentos asignados) y SOL-06 (propio ADM / último ADM).
     *
     * @var list<string>
     */
    protected $fillable = [
        'nombres',
        'apellidos',
        'ci',
        'email',
        'password',
        'rol',
        'telefono',
    ];

    protected $attributes = [
        'estado' => self::ESTADO_ACTIVO,
    ];

    /**
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'password' => 'hashed',
        ];
    }

    /** Documentos de los que es responsable (RN-07). */
    public function documentosAsignados(): HasMany
    {
        return $this->hasMany(Documento::class, 'responsable_id');
    }

    /** Documentos que registró. */
    public function documentosRegistrados(): HasMany
    {
        return $this->hasMany(Documento::class, 'registrado_por_id');
    }

    public function renovaciones(): HasMany
    {
        return $this->hasMany(Renovacion::class, 'usuario_id');
    }

    public function alertas(): HasMany
    {
        return $this->hasMany(Alerta::class, 'destinatario_id');
    }

    public function nombreCompleto(): string
    {
        return trim($this->nombres.' '.$this->apellidos);
    }

    public function esRol(string ...$roles): bool
    {
        return in_array($this->rol, $roles, true);
    }

    public function estaActivo(): bool
    {
        return $this->estado === self::ESTADO_ACTIVO;
    }
}
