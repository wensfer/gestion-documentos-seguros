<?php

namespace App\Http\Resources;

use App\Models\EventoSeguridad;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Evento de seguridad (HU-020 RN-02). usuario NULL: correo sin usuario registrado.
 *
 * @mixin EventoSeguridad
 */
class EventoSeguridadResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'tipo' => $this->tipo,
            'usuario' => $this->usuario ? [
                'id' => $this->usuario->id,
                'nombre' => $this->usuario->nombreCompleto(),
                'email' => $this->usuario->email,
            ] : null,
            'correo' => $this->correo,
            'ip' => $this->ip,
            'metodo' => $this->metodo,
            'ruta' => $this->ruta,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
