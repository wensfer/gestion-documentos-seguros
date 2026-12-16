<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ClienteResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'tipo_cliente' => $this->tipo_cliente,
            'nombre_razon_social' => $this->nombre_razon_social,
            'ci_nit' => $this->ci_nit,
            'email' => $this->email,
            'telefono' => $this->telefono,
            'direccion' => $this->direccion,
            'estado' => $this->estado,
            'documentos_count' => $this->whenCounted('documentos'),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
