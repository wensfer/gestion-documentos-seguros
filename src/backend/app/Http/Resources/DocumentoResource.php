<?php

namespace App\Http\Resources;

use App\Models\Documento;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** Fechas en ISO AAAA-MM-DD (SOL-15); la interfaz las muestra como DD/MM/AAAA. */
class DocumentoResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'codigo' => $this->codigo,
            'nombre' => $this->nombre,
            'numero_poliza' => $this->numero_poliza,
            'fecha_vigencia' => $this->fecha_vigencia?->format('Y-m-d'),
            'fecha_vencimiento' => $this->fecha_vencimiento?->format('Y-m-d'),
            'dias_restantes' => $this->fecha_vencimiento
                ? Documento::diasRestantes($this->fecha_vencimiento, now())
                : null,
            'estado' => $this->estado,
            'observaciones' => $this->observaciones,
            'tipo_documento' => $this->whenLoaded('tipoDocumento', fn () => [
                'id' => $this->tipoDocumento->id,
                'nombre' => $this->tipoDocumento->nombre,
                'requiere_numero_poliza' => (bool) $this->tipoDocumento->requiere_numero_poliza,
            ]),
            'cliente' => $this->whenLoaded('cliente', fn () => [
                'id' => $this->cliente->id,
                'nombre_razon_social' => $this->cliente->nombre_razon_social,
                'ci_nit' => $this->cliente->ci_nit,
            ]),
            'responsable' => $this->whenLoaded('responsable', fn () => [
                'id' => $this->responsable->id,
                'nombre_completo' => $this->responsable->nombreCompleto(),
            ]),
            'registrado_por' => $this->whenLoaded('registradoPor', fn () => [
                'id' => $this->registradoPor->id,
                'nombre_completo' => $this->registradoPor->nombreCompleto(),
            ]),
            'tipo_documento_id' => $this->tipo_documento_id,
            'cliente_id' => $this->cliente_id,
            'responsable_id' => $this->responsable_id,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
