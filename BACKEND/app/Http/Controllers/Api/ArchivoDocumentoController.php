<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ArchivoDocumentoRequest;
use App\Http\Resources\ArchivoDocumentoResource;
use App\Models\ArchivoDocumento;
use App\Models\Documento;
use App\Services\DigitalizacionDocumentoService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** HU-017: copias digitales de un documento (listar, subir, descargar). */
class ArchivoDocumentoController extends Controller
{
    public function index(Documento $documento): AnonymousResourceCollection
    {
        Gate::authorize('view', $documento);

        return ArchivoDocumentoResource::collection(
            $documento->archivos()->with('usuario')->orderByDesc('created_at')->orderByDesc('id')->get()
        );
    }

    public function store(ArchivoDocumentoRequest $request, Documento $documento, DigitalizacionDocumentoService $digitalizacion): JsonResponse
    {
        Gate::authorize('digitalizar', $documento);
        $archivo = $digitalizacion->subir($documento, $request->file('archivo'), $request->user(), $request->validated('descripcion'));

        return (new ArchivoDocumentoResource($archivo->load('usuario')))->response()->setStatusCode(201);
    }

    /** Descarga autenticada: el archivo nunca se publica por URL directa. */
    public function descargar(ArchivoDocumento $archivo): StreamedResponse
    {
        Gate::authorize('view', $archivo->documento);
        abort_unless(Storage::disk(DigitalizacionDocumentoService::DISCO)->exists($archivo->ruta), 404);

        return Storage::disk(DigitalizacionDocumentoService::DISCO)->download(
            $archivo->ruta,
            $archivo->nombre_original,
            ['Content-Type' => $archivo->tipo_mime],
        );
    }

    /**
     * Vista previa (HU-017 CA-09): el mismo archivo y los mismos permisos que la
     * descarga, pero "inline" para mostrarlo dentro de la pantalla del documento.
     * nosniff impide que el navegador lo interprete como otro tipo de contenido.
     */
    public function vista(ArchivoDocumento $archivo): StreamedResponse
    {
        Gate::authorize('view', $archivo->documento);
        abort_unless(Storage::disk(DigitalizacionDocumentoService::DISCO)->exists($archivo->ruta), 404);

        return Storage::disk(DigitalizacionDocumentoService::DISCO)->response(
            $archivo->ruta,
            $archivo->nombre_original,
            ['Content-Type' => $archivo->tipo_mime, 'X-Content-Type-Options' => 'nosniff'],
            'inline',
        );
    }
}
