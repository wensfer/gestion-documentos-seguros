<?php

namespace App\Http\Requests;

use App\Models\Documento;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Filtros de consulta (HU-005 RN-01) y de reportes (HU-011). */
class FiltroDocumentosRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'tipo_documento_id' => ['nullable', 'integer'],
            'estado' => ['nullable', Rule::in([
                Documento::ESTADO_VIGENTE,
                Documento::ESTADO_PROXIMO_A_VENCER,
                Documento::ESTADO_VENCIDO,
            ])],
            'cliente_id' => ['nullable', 'integer'],
            'responsable_id' => ['nullable', 'integer'],
            'desde' => ['nullable', 'date_format:Y-m-d'],
            'hasta' => ['nullable', 'date_format:Y-m-d', Rule::when($this->filled('desde'), 'after_or_equal:desde')],
            'buscar' => ['nullable', 'string', 'max:100'],
            'por_pagina' => ['nullable', 'integer', 'min:1', 'max:200'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'hasta.after_or_equal' => 'El rango de fechas no es válido: "desde" debe ser anterior o igual a "hasta".',
        ];
    }
}
