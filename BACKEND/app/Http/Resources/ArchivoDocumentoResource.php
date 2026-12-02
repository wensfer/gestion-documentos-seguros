<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** Copia digital de un documento (HU-017). Nunca expone la ruta interna. */
class ArchivoDocumentoResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'documento_id' => $this->documento_id,
            'nombre_original' => $this->nombre_original,
            'tipo_mime' => $this->tipo_mime,
            'tamano_bytes' => $this->tamano_bytes,
            'hash_sha256' => $this->hash_sha256,
            'descripcion' => $this->descripcion,
            'usuario' => $this->usuario?->nombreCompleto(),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
