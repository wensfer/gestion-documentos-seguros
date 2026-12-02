<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\UsuarioRequest;
use App\Http\Resources\UsuarioResource;
use App\Models\User;
use App\Services\EstadoUsuarioService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/** Gestión de usuarios (HU-001, HU-016). Solo ADM (middleware rol:ADM). */
class UsuarioController extends Controller
{
    public function __construct(private EstadoUsuarioService $estados) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $request->validate([
            'rol' => ['nullable', Rule::in(User::ROLES)],
            'estado' => ['nullable', Rule::in([User::ESTADO_ACTIVO, User::ESTADO_INACTIVO])],
            'buscar' => ['nullable', 'string', 'max:100'],
        ]);

        $usuarios = User::query()
            ->withCount('documentosAsignados')
            ->when($request->rol, fn ($q, $rol) => $q->where('rol', $rol))
            ->when($request->estado, fn ($q, $estado) => $q->where('estado', $estado))
            ->when($request->buscar, function ($q, $texto) {
                $like = '%'.mb_strtolower($texto).'%';
                $q->where(fn ($w) => $w->whereRaw('LOWER(nombres) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(apellidos) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(email) LIKE ?', [$like])
                    ->orWhere('ci', 'like', '%'.$texto.'%'));
            })
            ->orderBy('apellidos')->orderBy('nombres')
            ->get();

        return UsuarioResource::collection($usuarios);
    }

    public function store(UsuarioRequest $request): UsuarioResource
    {
        $usuario = User::create($request->validated());

        return new UsuarioResource($usuario->refresh());
    }

    public function show(User $usuario): UsuarioResource
    {
        return new UsuarioResource($usuario->loadCount('documentosAsignados'));
    }

    public function update(UsuarioRequest $request, User $usuario): UsuarioResource
    {
        $datos = $request->validated();
        if (blank($datos['password'] ?? null)) {
            unset($datos['password']);
        }

        DB::transaction(function () use ($usuario, $datos) {
            $this->estados->validarCambioRol($usuario, $datos['rol']);
            $usuario->update($datos);

            if (array_key_exists('password', $datos)) {
                // Contraseña restablecida por el ADM: se cierran las sesiones abiertas.
                $usuario->tokens()->delete();
            }
        });

        return new UsuarioResource($usuario->refresh()->loadCount('documentosAsignados'));
    }

    public function activar(Request $request, User $usuario): UsuarioResource
    {
        return new UsuarioResource($this->estados->activar($usuario, $request->user()));
    }

    public function desactivar(Request $request, User $usuario): UsuarioResource
    {
        return new UsuarioResource($this->estados->desactivar($usuario, $request->user()));
    }
}
