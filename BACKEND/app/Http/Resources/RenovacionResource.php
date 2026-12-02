<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RenovacionResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'documento_id' => $this->documento_id,
            'documento' => $this->whenLoaded('documento', fn () => [
                'id' => $this->documento->id,
                'codigo' => $this->documento->codigo,
                'nombre' => $this->documento->nombre,
            ]),
            'fecha_vigencia_anterior' => $this->fecha_vigencia_anterior?->format('Y-m-d'),
            'fecha_vencimiento_anterior' => $this->fecha_vencimiento_anterior?->format('Y-m-d'),
            'fecha_vigencia_nueva' => $this->fecha_vigencia_nueva?->format('Y-m-d'),
            'fecha_vencimiento_nueva' => $this->fecha_vencimiento_nueva?->format('Y-m-d'),
            'observaciones' => $this->observaciones,
            'usuario' => $this->whenLoaded('usuario', fn () => $this->usuario->nombreCompleto()),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
