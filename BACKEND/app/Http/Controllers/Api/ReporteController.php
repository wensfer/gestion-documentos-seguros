<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\FiltroDocumentosRequest;
use App\Http\Resources\DocumentoResource;
use App\Http\Resources\RenovacionResource;
use App\Models\Documento;
use App\Models\Renovacion;
use App\Services\EstadoDocumentoService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Collection;

/**
 * Reportes en pantalla (HU-011; PRD FR-011, 6.5). Solo ADM y SUPER.
 * Los estados se recalculan antes de generar el reporte (HU-011 RN-03).
 * Exportación a Excel/PDF: fuera de la primera versión (SOL-14).
 */
class ReporteController extends Controller
{
    public const TIPOS = [
        'general' => 'General de documentos',
        'vigentes' => 'Documentos vigentes',
        'proximos' => 'Próximos a vencer',
        'vencidos' => 'Documentos vencidos',
        'renovaciones' => 'Renovaciones',
        'por_responsable' => 'Por responsable',
        'por_cliente' => 'Por cliente',
    ];

    private const ESTADO_POR_TIPO = [
        'vigentes' => Documento::ESTADO_VIGENTE,
        'proximos' => Documento::ESTADO_PROXIMO_A_VENCER,
        'vencidos' => Documento::ESTADO_VENCIDO,
    ];

    public function show(FiltroDocumentosRequest $request, string $tipo, EstadoDocumentoService $estados): JsonResponse
    {
        abort_unless(array_key_exists($tipo, self::TIPOS), 404);
        $filtros = $request->validated();

        if ($tipo === 'renovaciones') {
            return $this->renovaciones($filtros);
        }

        $estados->actualizarDesactualizados(Documento::query());

        if (isset(self::ESTADO_POR_TIPO[$tipo])) {
            $filtros['estado'] = self::ESTADO_POR_TIPO[$tipo];
        }

        $documentos = DocumentoController::filtrar(Documento::query(), $filtros)
            ->with(['tipoDocumento', 'cliente', 'responsable'])
            ->orderBy('fecha_vencimiento')
            ->orderBy('codigo')
            ->get();

        $respuesta = [
            'tipo' => $tipo,
            'titulo' => self::TIPOS[$tipo],
            'generado_en' => now()->toIso8601String(),
            'total' => $documentos->count(),
            'por_estado' => $this->contarPorEstado($documentos),
        ];

        if ($tipo === 'por_responsable' || $tipo === 'por_cliente') {
            $relacion = $tipo === 'por_responsable' ? 'responsable' : 'cliente';
            $respuesta['grupos'] = $documentos
                ->groupBy("{$relacion}_id")
                ->map(fn (Collection $grupo) => [
                    'id' => $grupo->first()->{$relacion}->id,
                    'nombre' => $relacion === 'responsable'
                        ? $grupo->first()->responsable->nombreCompleto()
                        : $grupo->first()->cliente->nombre_razon_social,
                    'total' => $grupo->count(),
                    'por_estado' => $this->contarPorEstado($grupo),
                    'documentos' => DocumentoResource::collection($grupo->values()),
                ])
                ->sortBy('nombre', SORT_NATURAL | SORT_FLAG_CASE)
                ->values();
        } else {
            $respuesta['documentos'] = DocumentoResource::collection($documentos);
        }

        return response()->json($respuesta);
    }

    /**
     * @param  array<string, mixed>  $filtros
     */
    private function renovaciones(array $filtros): JsonResponse
    {
        $renovaciones = Renovacion::query()
            ->with(['documento', 'usuario'])
            ->whereHas('documento', fn ($q) => DocumentoController::filtrar($q, collect($filtros)
                ->only(['tipo_documento_id', 'cliente_id', 'responsable_id', 'buscar'])->all()))
            ->when($filtros['desde'] ?? null, fn ($q, $v) => $q->whereDate('created_at', '>=', $v))
            ->when($filtros['hasta'] ?? null, fn ($q, $v) => $q->whereDate('created_at', '<=', $v))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();

        return response()->json([
            'tipo' => 'renovaciones',
            'titulo' => self::TIPOS['renovaciones'],
            'generado_en' => now()->toIso8601String(),
            'total' => $renovaciones->count(),
            'renovaciones' => RenovacionResource::collection($renovaciones),
        ]);
    }

    /**
     * @return array<string, int>
     */
    private function contarPorEstado(Collection $documentos): array
    {
        return [
            Documento::ESTADO_VIGENTE => $documentos->where('estado', Documento::ESTADO_VIGENTE)->count(),
            Documento::ESTADO_PROXIMO_A_VENCER => $documentos->where('estado', Documento::ESTADO_PROXIMO_A_VENCER)->count(),
            Documento::ESTADO_VENCIDO => $documentos->where('estado', Documento::ESTADO_VENCIDO)->count(),
        ];
    }
}
