<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\AlertaResource;
use App\Models\Alerta;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;

/**
 * Panel de alertas (HU-008; PRD FR-008, RN-05, matriz 3.2).
 * - ADM y SUPER ven todas las alertas.
 * - El SEG ve las propias de los documentos que tiene asignados actualmente; tras
 *   una reasignación deja de ver las del documento (SOL-12, N-04).
 */
class AlertaController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $request->validate([
            'umbral' => ['nullable', Rule::in(Alerta::UMBRALES)],
            'solo_pendientes' => ['nullable', 'boolean'],
            'documento_id' => ['nullable', 'integer'],
            'responsable_id' => ['nullable', 'integer'],
            'por_pagina' => ['nullable', 'integer', 'min:1', 'max:200'],
        ]);

        $alertas = self::visibles($request->user())
            ->with(['documento.cliente', 'destinatario'])
            ->when($request->boolean('solo_pendientes', true), fn ($q) => $q->pendientes())
            ->when($request->umbral, fn ($q, $v) => $q->where('umbral', $v))
            ->when($request->documento_id, fn ($q, $v) => $q->where('documento_id', $v))
            ->when($request->responsable_id, fn ($q, $v) => $q->where('destinatario_id', $v))
            ->orderBy('umbral')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($request->integer('por_pagina', 25));

        return AlertaResource::collection($alertas);
    }

    public static function visibles(User $usuario): Builder
    {
        $query = Alerta::query();

        if ($usuario->rol === User::ROL_SEG) {
            $query->where('destinatario_id', $usuario->id)
                ->whereHas('documento', fn (Builder $d) => $d->where('responsable_id', $usuario->id));
        }

        return $query;
    }
}
