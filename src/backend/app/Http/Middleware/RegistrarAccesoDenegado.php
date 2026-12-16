<?php

namespace App\Http\Middleware;

use App\Models\EventoSeguridad;
use App\Services\RegistroEventosSeguridadService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * HU-020 RN-01: toda respuesta 403 de las rutas con sesión queda como
 * ACCESO_DENEGADO, venga del middleware "rol", de una Policy o de un servicio.
 * Se aplica al grupo autenticado de routes/api.php: recibe la respuesta ya
 * convertida y después de deshacer cualquier transacción.
 */
class RegistrarAccesoDenegado
{
    public function __construct(private RegistroEventosSeguridadService $eventos) {}

    public function handle(Request $request, Closure $next): Response
    {
        $respuesta = $next($request);

        if ($respuesta->getStatusCode() === Response::HTTP_FORBIDDEN) {
            $this->eventos->registrar(EventoSeguridad::ACCESO_DENEGADO, $request, $request->user());
        }

        return $respuesta;
    }
}
