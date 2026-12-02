<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** La contraseña nunca se devuelve (HU-001 RN-04, NFR-004). */
class UsuarioResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nombres' => $this->nombres,
            'apellidos' => $this->apellidos,
            'nombre_completo' => $this->nombreCompleto(),
            'ci' => $this->ci,
            'email' => $this->email,
            'rol' => $this->rol,
            'telefono' => $this->telefono,
            'estado' => $this->estado,
            'documentos_asignados' => $this->whenCounted('documentosAsignados'),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
