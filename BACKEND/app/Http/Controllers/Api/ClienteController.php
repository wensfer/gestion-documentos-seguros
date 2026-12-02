<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ClienteRequest;
use App\Http\Resources\ClienteResource;
use App\Models\Cliente;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;

/**
 * Gestión de clientes (HU-002, HU-016). Solo ADM. Los clientes no se eliminan:
 * se desactivan y conservan sus documentos (HU-016 RN-02, RN-04).
 */
class ClienteController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $request->validate([
            'tipo_cliente' => ['nullable', Rule::in([Cliente::TIPO_NATURAL, Cliente::TIPO_JURIDICO])],
            'estado' => ['nullable', Rule::in(['ACTIVO', 'INACTIVO'])],
            'buscar' => ['nullable', 'string', 'max:100'],
        ]);

        $clientes = Cliente::query()
            ->withCount('documentos')
            ->when($request->tipo_cliente, fn ($q, $tipo) => $q->where('tipo_cliente', $tipo))
            ->when($request->estado, fn ($q, $estado) => $q->where('estado', $estado))
            ->when($request->buscar, function ($q, $texto) {
                $q->where(fn ($w) => $w
                    ->whereRaw('LOWER(nombre_razon_social) LIKE ?', ['%'.mb_strtolower($texto).'%'])
                    ->orWhere('ci_nit', 'like', '%'.$texto.'%'));
            })
            ->orderBy('nombre_razon_social')
            ->get();

        return ClienteResource::collection($clientes);
    }

    public function store(ClienteRequest $request): ClienteResource
    {
        $cliente = new Cliente($request->validated());
        $cliente->estado = 'ACTIVO';
        $cliente->save();

        return new ClienteResource($cliente);
    }

    public function show(Cliente $cliente): ClienteResource
    {
        return new ClienteResource($cliente->loadCount('documentos'));
    }

    public function update(ClienteRequest $request, Cliente $cliente): ClienteResource
    {
        $cliente->update($request->validated());

        return new ClienteResource($cliente->loadCount('documentos'));
    }

    public function activar(Cliente $cliente): ClienteResource
    {
        $cliente->forceFill(['estado' => 'ACTIVO'])->save();

        return new ClienteResource($cliente);
    }

    public function desactivar(Cliente $cliente): ClienteResource
    {
        $cliente->forceFill(['estado' => 'INACTIVO'])->save();

        return new ClienteResource($cliente);
    }
}
