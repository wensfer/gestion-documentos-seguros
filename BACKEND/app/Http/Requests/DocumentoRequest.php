<?php

namespace App\Http\Requests;

use App\Models\Documento;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Registro (HU-003, HU-004) y modificación (HU-015) de documentos. Las reglas
 * que dependen de otras tablas (tipo/cliente activos, póliza obligatoria,
 * responsable SEG activo, duplicados) las aplican los servicios.
 */
class DocumentoRequest extends FormRequest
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
        $documento = $this->route('documento');
        $id = $documento instanceof Documento ? $documento->id : null;
        $creando = $id === null;
        $req = $creando ? 'required' : 'sometimes';

        return [
            'codigo' => [$req, 'string', 'max:50', Rule::unique('documentos', 'codigo')->ignore($id)],
            'nombre' => [$req, 'string', 'max:200'],
            'tipo_documento_id' => [$req, 'integer', 'exists:tipos_documento,id'],
            'cliente_id' => [$req, 'integer', 'exists:clientes,id'],
            'numero_poliza' => ['nullable', 'string', 'max:50'],
            'fecha_vigencia' => [$req, 'date_format:Y-m-d'],
            // Al modificar puede llegar solo una de las fechas: el servicio compara
            // con la fecha guardada.
            'fecha_vencimiento' => array_merge([$req, 'date_format:Y-m-d'], $creando ? ['after:fecha_vigencia'] : []),
            'observaciones' => ['nullable', 'string'],
            'responsable_id' => ['nullable', 'integer'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'codigo.unique' => 'Ya existe un documento con ese código.',
            'fecha_vencimiento.after' => 'La fecha de vencimiento debe ser posterior a la fecha de vigencia.',
        ];
    }
}
