<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\EventoSeguridadResource;
use App\Models\EventoSeguridad;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;

/** Consulta de eventos de seguridad (HU-020 RN-03). Solo ADM (middleware rol:ADM) y solo lectura. */
class EventoSeguridadController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $request->validate([
            'tipo' => ['nullable', Rule::in(EventoSeguridad::TIPOS)],
            'por_pagina' => ['nullable', 'integer', 'min:1', 'max:200'],
        ]);

        $eventos = EventoSeguridad::query()
            ->with('usuario')
            ->when($request->tipo, fn ($q, $tipo) => $q->where('tipo', $tipo))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($request->integer('por_pagina', 25));

        return EventoSeguridadResource::collection($eventos);
    }
}
