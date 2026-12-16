<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** HU-009: nuevas fechas obligatorias y coherentes. */
class RenovacionRequest extends FormRequest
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
            'fecha_vigencia' => ['required', 'date_format:Y-m-d'],
            'fecha_vencimiento' => ['required', 'date_format:Y-m-d', 'after:fecha_vigencia'],
            'observaciones' => ['nullable', 'string'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'fecha_vencimiento.after' => 'La nueva fecha de vencimiento debe ser posterior a la nueva fecha de vigencia.',
        ];
    }
}
