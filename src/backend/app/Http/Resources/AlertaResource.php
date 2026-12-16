<?php

namespace App\Http\Resources;

use App\Models\Documento;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AlertaResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $documento = $this->documento;

        return [
            'id' => $this->id,
            'umbral' => $this->umbral,
            'estado' => $this->estado,
            'pendiente' => $this->estaActiva()
                && $documento
                && $documento->fecha_vencimiento->isSameDay($this->fecha_vencimiento_ciclo),
            'fecha_vencimiento_ciclo' => $this->fecha_vencimiento_ciclo?->format('Y-m-d'),
            'destinatario' => $this->destinatario?->nombreCompleto(),
            // RF-18: cuándo se avisó por correo al destinatario (null = todavía no).
            'correo_enviado_at' => $this->correo_enviado_at?->toIso8601String(),
            'documento' => $documento ? [
                'id' => $documento->id,
                'codigo' => $documento->codigo,
                'nombre' => $documento->nombre,
                'estado' => $documento->estado,
                'fecha_vencimiento' => $documento->fecha_vencimiento->format('Y-m-d'),
                'dias_restantes' => Documento::diasRestantes($documento->fecha_vencimiento, now()),
                'cliente' => $documento->cliente?->nombre_razon_social,
            ] : null,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
