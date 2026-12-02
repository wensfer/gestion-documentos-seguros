<?php

namespace App\Http\Requests;

use App\Models\ArchivoDocumento;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\File;

/** Subida de una copia digital (HU-017): PDF, JPG o PNG de hasta 10 MB. */
class ArchivoDocumentoRequest extends FormRequest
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
            'archivo' => [
                'required',
                File::types(ArchivoDocumento::EXTENSIONES)->max(ArchivoDocumento::TAMANO_MAXIMO_KB),
                'mimetypes:'.implode(',', ArchivoDocumento::TIPOS_MIME),
            ],
            'descripcion' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'archivo.required' => 'Seleccione el archivo a digitalizar.',
            'archivo.mimes' => 'El archivo debe ser PDF, JPG o PNG.',
            'archivo.mimetypes' => 'El archivo debe ser PDF, JPG o PNG.',
            'archivo.max' => 'El archivo no puede superar los 10 MB.',
        ];
    }
}
