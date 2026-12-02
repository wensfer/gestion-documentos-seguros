<?php

namespace App\Http\Requests;

use App\Models\Cliente;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Alta (HU-002) y edición (HU-016) de clientes. */
class ClienteRequest extends FormRequest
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
        $cliente = $this->route('cliente');
        $id = $cliente instanceof Cliente ? $cliente->id : null;

        return [
            'tipo_cliente' => ['required', Rule::in([Cliente::TIPO_NATURAL, Cliente::TIPO_JURIDICO])],
            'nombre_razon_social' => ['required', 'string', 'max:200'],
            'ci_nit' => ['required', 'string', 'max:20', Rule::unique('clientes', 'ci_nit')->ignore($id)],
            'email' => ['nullable', 'email', 'max:255'],
            'telefono' => ['nullable', 'string', 'max:20'],
            'direccion' => ['nullable', 'string', 'max:255'],
        ];
    }
}
