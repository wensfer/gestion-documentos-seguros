<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\DocumentoRequest;
use App\Http\Requests\FiltroDocumentosRequest;
use App\Http\Requests\RenovacionRequest;
use App\Http\Resources\DocumentoResource;
use App\Http\Resources\HistorialResource;
use App\Http\Resources\RenovacionResource;
use App\Models\Documento;
use App\Models\User;
use App\Services\EstadoDocumentoService;
use App\Services\ModificacionDocumentoService;
use App\Services\ReasignacionResponsableService;
use App\Services\RegistroDocumentoService;
use App\Services\RenovacionDocumentoService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

/**
 * Gestión y consulta de documentos (HU-003, 004, 005, 006, 009, 010, 013, 015).
 * La visibilidad y los permisos por documento los aplica DocumentoPolicy (SOL-01).
 */
class DocumentoController extends Controller
{
    public function __construct(private EstadoDocumentoService $estados) {}

    /** HU-005: consulta con filtros combinables; el estado se recalcula antes. */
    public function index(FiltroDocumentosRequest $request): AnonymousResourceCollection
    {
        $usuario = $request->user();
        $this->estados->actualizarDesactualizados(Documento::query()->visiblesPara($usuario));

        $documentos = self::filtrar(Documento::query()->visiblesPara($usuario), $request->validated())
            ->with(['tipoDocumento', 'cliente', 'responsable'])
            ->orderBy('fecha_vencimiento')
            ->orderBy('codigo')
            ->paginate($request->integer('por_pagina', 25));

        return DocumentoResource::collection($documentos);
    }

    /**
     * Filtros comunes de consulta y reportes (HU-005 RN-01, HU-011).
     *
     * @param  array<string, mixed>  $filtros
     */
    public static function filtrar(Builder $query, array $filtros): Builder
    {
        return $query
            ->when($filtros['tipo_documento_id'] ?? null, fn ($q, $v) => $q->where('tipo_documento_id', $v))
            ->when($filtros['estado'] ?? null, fn ($q, $v) => $q->where('estado', $v))
            ->when($filtros['cliente_id'] ?? null, fn ($q, $v) => $q->where('cliente_id', $v))
            ->when($filtros['responsable_id'] ?? null, fn ($q, $v) => $q->where('responsable_id', $v))
            ->when($filtros['desde'] ?? null, fn ($q, $v) => $q->whereDate('fecha_vencimiento', '>=', $v))
            ->when($filtros['hasta'] ?? null, fn ($q, $v) => $q->whereDate('fecha_vencimiento', '<=', $v))
            // Búsqueda rápida (HU-005 CA-09): un solo cuadro para código, nombre,
            // número de póliza, o nombre / CI-NIT del cliente.
            ->when($filtros['buscar'] ?? null, function ($q, $texto) {
                $like = '%'.mb_strtolower($texto).'%';
                $q->where(fn ($w) => $w->whereRaw('LOWER(documentos.codigo) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(documentos.nombre) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(COALESCE(documentos.numero_poliza, \'\')) LIKE ?', [$like])
                    ->orWhereHas('cliente', fn ($c) => $c->whereRaw('LOWER(nombre_razon_social) LIKE ?', [$like])
                        ->orWhereRaw('LOWER(ci_nit) LIKE ?', [$like])));
            });
    }

    public function store(DocumentoRequest $request, RegistroDocumentoService $registro): JsonResponse
    {
        Gate::authorize('create', Documento::class);
        $documento = $registro->registrar($request->validated(), $request->user());

        return (new DocumentoResource($this->cargar($documento)))->response()->setStatusCode(201);
    }

    public function show(Documento $documento): DocumentoResource
    {
        Gate::authorize('view', $documento);
        $this->estados->actualizar($documento);

        return new DocumentoResource($this->cargar($documento));
    }

    public function update(DocumentoRequest $request, Documento $documento, ModificacionDocumentoService $modificacion): DocumentoResource
    {
        Gate::authorize('update', $documento);
        $datos = collect($request->validated())->except('responsable_id')->all();
        $documento = $modificacion->modificar($documento, $datos, $request->user());

        return new DocumentoResource($this->cargar($documento));
    }

    /** HU-010: historial cronológico, solo lectura. */
    public function historial(Documento $documento): AnonymousResourceCollection
    {
        Gate::authorize('view', $documento);
        $this->estados->actualizar($documento);

        $eventos = $documento->historial()
            ->with(['usuario', 'responsableAnterior', 'responsableNuevo', 'renovacion'])
            ->orderBy('created_at')
            ->orderBy('id')
            ->get();

        return HistorialResource::collection($eventos);
    }

    public function renovar(RenovacionRequest $request, Documento $documento, RenovacionDocumentoService $renovacion): JsonResponse
    {
        Gate::authorize('renovar', $documento);
        $registro = $renovacion->renovar($documento, $request->validated(), $request->user());

        return response()->json([
            'renovacion' => new RenovacionResource($registro->load('usuario')),
            'documento' => new DocumentoResource($this->cargar($documento->refresh())),
        ], 201);
    }

    /** HU-013: reasignación individual (solo ADM). */
    public function reasignar(Request $request, Documento $documento, ReasignacionResponsableService $reasignacion): DocumentoResource
    {
        Gate::authorize('reasignar', $documento);
        $datos = $request->validate([
            'responsable_id' => ['required', 'integer', 'exists:users,id'],
            'motivo' => ['nullable', 'string', 'max:255'],
        ]);

        $documento = $reasignacion->reasignar(
            $documento,
            User::query()->findOrFail($datos['responsable_id']),
            $request->user(),
            $datos['motivo'] ?? null,
        );

        return new DocumentoResource($this->cargar($documento));
    }

    /** SOL-13 (N-05): reasignación masiva de todos los documentos de un SEG. */
    public function reasignarTodos(Request $request, ReasignacionResponsableService $reasignacion): JsonResponse
    {
        $datos = $request->validate([
            'origen_id' => ['required', 'integer', 'exists:users,id'],
            'responsable_id' => ['required', 'integer', 'exists:users,id'],
            'motivo' => ['nullable', 'string', 'max:255'],
        ]);

        $total = $reasignacion->reasignarTodos(
            User::query()->findOrFail($datos['origen_id']),
            User::query()->findOrFail($datos['responsable_id']),
            $request->user(),
            $datos['motivo'] ?? null,
        );

        return response()->json([
            'message' => "Se reasignaron {$total} documentos.",
            'reasignados' => $total,
        ]);
    }

    /** Renovaciones del documento (HU-009 / HU-010). */
    public function renovaciones(Documento $documento): AnonymousResourceCollection
    {
        Gate::authorize('view', $documento);

        return RenovacionResource::collection(
            $documento->renovaciones()->with('usuario')->orderByDesc('created_at')->orderByDesc('id')->get()
        );
    }

    private function cargar(Documento $documento): Documento
    {
        return $documento->load(['tipoDocumento', 'cliente', 'responsable', 'registradoPor']);
    }
}
