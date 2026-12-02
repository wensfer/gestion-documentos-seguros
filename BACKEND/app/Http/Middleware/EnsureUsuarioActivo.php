<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Request;
use Laravel\Sanctum\PersonalAccessToken;
use Symfony\Component\HttpFoundation\Response;

/**
 * RN-11: un usuario inactivo no puede seguir operando aunque tenga un token
 * emitido antes de la desactivación. Se revoca el token y se responde 401.
 */
class EnsureUsuarioActivo
{
    public function handle(Request $request, Closure $next): Response
    {
        $usuario = $request->user();

        if ($usuario && ! $usuario->estaActivo()) {
            $token = $usuario->currentAccessToken();
            if ($token instanceof PersonalAccessToken) {
                $token->delete();
            }

            throw new AuthenticationException('Usuario inactivo.');
        }

        return $next($request);
    }
}
