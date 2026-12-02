<?php

namespace App\Http\Requests;

use App\Models\TipoDocumento;
use App\Rules\UnicoSinMayusculas;
use Illuminate\Foundation\Http\FormRequest;

/** HU-014: nombre obligatorio y único sin distinguir mayúsculas. */
class TipoDocumentoRequest extends FormRequest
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
        $tipo = $this->route('tipo');
        $id = $tipo instanceof TipoDocumento ? $tipo->id : null;

        return [
            'nombre' => ['required', 'string', 'max:100', new UnicoSinMayusculas(
                'tipos_documento', 'nombre', $id, 'Ya existe un tipo de documento con ese nombre.',
            )],
            'requiere_numero_poliza' => ['required', 'boolean'],
        ];
    }
}
