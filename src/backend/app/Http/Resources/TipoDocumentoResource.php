<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TipoDocumentoResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nombre' => $this->nombre,
            'requiere_numero_poliza' => (bool) $this->requiere_numero_poliza,
            'estado' => $this->estado,
            'documentos_count' => $this->whenCounted('documentos'),
        ];
    }
}
