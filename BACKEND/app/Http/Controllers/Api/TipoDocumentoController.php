<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\TipoDocumentoRequest;
use App\Http\Resources\TipoDocumentoResource;
use App\Models\TipoDocumento;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/** Gestión de tipos de documento (HU-014). Solo ADM. */
class TipoDocumentoController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        return TipoDocumentoResource::collection(
            TipoDocumento::query()->withCount('documentos')->orderBy('nombre')->get()
        );
    }

    public function store(TipoDocumentoRequest $request): TipoDocumentoResource
    {
        $tipo = new TipoDocumento([
            'nombre' => trim($request->validated('nombre')),
            'requiere_numero_poliza' => $request->boolean('requiere_numero_poliza'),
        ]);
        $tipo->estado = 'ACTIVO';
        $tipo->save();

        return new TipoDocumentoResource($tipo);
    }

    public function update(TipoDocumentoRequest $request, TipoDocumento $tipo): TipoDocumentoResource
    {
        $tipo->update([
            'nombre' => trim($request->validated('nombre')),
            'requiere_numero_poliza' => $request->boolean('requiere_numero_poliza'),
        ]);

        return new TipoDocumentoResource($tipo->loadCount('documentos'));
    }

    public function activar(TipoDocumento $tipo): TipoDocumentoResource
    {
        $tipo->forceFill(['estado' => 'ACTIVO'])->save();

        return new TipoDocumentoResource($tipo);
    }

    public function desactivar(TipoDocumento $tipo): TipoDocumentoResource
    {
        $tipo->forceFill(['estado' => 'INACTIVO'])->save();

        return new TipoDocumentoResource($tipo);
    }
}
