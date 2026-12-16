<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Cliente extends Model
{
    public const TIPO_NATURAL = 'NATURAL';
    public const TIPO_JURIDICO = 'JURIDICO';

    protected $table = 'clientes';

    protected $fillable = [
        'tipo_cliente',
        'nombre_razon_social',
        'ci_nit',
        'email',
        'telefono',
        'direccion',
        'estado',
    ];

    public function documentos(): HasMany
    {
        return $this->hasMany(Documento::class);
    }
}
