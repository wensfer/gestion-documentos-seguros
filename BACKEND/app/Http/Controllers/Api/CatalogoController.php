<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Alerta;
use App\Models\Cliente;
use App\Models\Documento;
use App\Models\TipoDocumento;
use App\Models\User;
use App\Services\EstadoDocumentoService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Listas de selección para formularios y filtros, y resumen del panel de inicio.
 * Devuelve solo los datos mínimos (RNF-04): el SEG recibe los clientes activos
 * que necesita para registrar documentos y no recibe la lista de usuarios.
 */
class CatalogoController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $usuario = $request->user();
        $verTodo = $usuario->esRol(User::ROL_ADM, User::ROL_SUPER);

        $clientes = Cliente::query()
            ->when(! $verTodo, fn ($q) => $q->where('estado', 'ACTIVO'))
            ->orderBy('nombre_razon_social')
            ->get(['id', 'nombre_razon_social', 'ci_nit', 'estado']);

        $responsables = $verTodo
            ? User::query()->where('rol', User::ROL_SEG)->orderBy('apellidos')->orderBy('nombres')
                ->get(['id', 'nombres', 'apellidos', 'estado'])
                ->map(fn (User $u) => ['id' => $u->id, 'nombre_completo' => $u->nombreCompleto(), 'estado' => $u->estado])
            : collect();

        return response()->json([
            'tipos_documento' => TipoDocumento::query()->orderBy('nombre')
                ->get(['id', 'nombre', 'requiere_numero_poliza', 'estado']),
            'clientes' => $clientes,
            'responsables' => $responsables,
        ]);
    }

    /** Resumen para el panel de inicio, según lo que el rol puede ver. */
    public function resumen(Request $request, EstadoDocumentoService $estados): JsonResponse
    {
        $usuario = $request->user();
        $estados->actualizarDesactualizados(Documento::query()->visiblesPara($usuario));

        $conteo = Documento::query()->visiblesPara($usuario)
            ->selectRaw('estado, COUNT(*) as total')
            ->groupBy('estado')
            ->pluck('total', 'estado');

        return response()->json([
            'documentos' => [
                Documento::ESTADO_VIGENTE => (int) ($conteo[Documento::ESTADO_VIGENTE] ?? 0),
                Documento::ESTADO_PROXIMO_A_VENCER => (int) ($conteo[Documento::ESTADO_PROXIMO_A_VENCER] ?? 0),
                Documento::ESTADO_VENCIDO => (int) ($conteo[Documento::ESTADO_VENCIDO] ?? 0),
                'total' => (int) $conteo->sum(),
            ],
            // HU-019: documentos que vencen en los próximos 7 días (hoy incluido).
            // El SEG ve los suyos ("mis documentos"); ADM y SUPER, todos.
            'vencen_esta_semana' => Documento::query()->visiblesPara($usuario)
                ->whereDate('fecha_vencimiento', '>=', now()->toDateString())
                ->whereDate('fecha_vencimiento', '<=', now()->addDays(7)->toDateString())
                ->with(['cliente', 'responsable'])
                ->orderBy('fecha_vencimiento')
                ->orderBy('codigo')
                ->limit(20)
                ->get()
                ->map(fn (Documento $d) => [
                    'id' => $d->id,
                    'codigo' => $d->codigo,
                    'nombre' => $d->nombre,
                    'cliente' => $d->cliente?->nombre_razon_social,
                    'responsable' => $d->responsable?->nombreCompleto(),
                    'fecha_vencimiento' => $d->fecha_vencimiento->format('Y-m-d'),
                    'dias_restantes' => Documento::diasRestantes($d->fecha_vencimiento, now()),
                ]),
            'alertas_pendientes' => AlertaController::visibles($usuario)->pendientes()->count(),
            'alertas_por_umbral' => collect(Alerta::UMBRALES)->mapWithKeys(fn (int $umbral) => [
                $umbral => AlertaController::visibles($usuario)->pendientes()->where('umbral', $umbral)->count(),
            ]),
        ]);
    }
}
