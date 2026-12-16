<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** Evento del historial (HU-010). usuario NULL se muestra como "Sistema" (SOL-08). */
class HistorialResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'evento' => $this->evento,
            'estado_anterior' => $this->estado_anterior,
            'estado_nuevo' => $this->estado_nuevo,
            'usuario' => $this->usuario ? $this->usuario->nombreCompleto() : 'Sistema',
            'responsable_anterior' => $this->responsableAnterior?->nombreCompleto(),
            'responsable_nuevo' => $this->responsableNuevo?->nombreCompleto(),
            'renovacion' => $this->renovacion ? new RenovacionResource($this->renovacion) : null,
            'detalle' => $this->detalle,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
