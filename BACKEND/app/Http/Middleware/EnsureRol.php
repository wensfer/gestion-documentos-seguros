<?php

namespace App\Http\Middleware;

use App\Exceptions\ReglaNegocioException;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * RBAC en la API (PRD 3.2, NFR-002): rol:ADM,SUPER deja pasar solo a esos roles,
 * aunque la operación se invoque directamente sin pasar por la interfaz.
 */
class EnsureRol
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $usuario = $request->user();

        if (! $usuario || ! $usuario->esRol(...$roles)) {
            throw ReglaNegocioException::sinPermiso();
        }

        return $next($request);
    }
}
