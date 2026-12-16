<?php

use App\Exceptions\ReglaNegocioException;
use App\Http\Middleware\CabecerasSeguridad;
use App\Http\Middleware\EnsureRol;
use App\Http\Middleware\EnsureUsuarioActivo;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // HU-021: el primero de la pila global, para cubrir también las respuestas de error.
        $middleware->prepend(CabecerasSeguridad::class);

        $middleware->alias([
            'rol' => EnsureRol::class,
            'activo' => EnsureUsuarioActivo::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Respuestas JSON en español para la API (SOL-15, H-12).
        $exceptions->shouldRenderJsonWhen(fn (Request $request) => $request->is('api/*') || $request->expectsJson());

        $exceptions->render(fn (ReglaNegocioException $e) => response()->json([
            'message' => $e->getMessage(),
            'codigo' => $e->codigo,
            'contexto' => (object) $e->contexto,
        ], $e->estadoHttp()));

        $exceptions->render(fn (AuthenticationException $e, Request $request) => $request->is('api/*')
            ? response()->json(['message' => 'Sesión no iniciada o expirada.', 'codigo' => 'NO_AUTENTICADO'], 401)
            : null);

        $exceptions->render(function (AccessDeniedHttpException|AuthorizationException $e, Request $request) {
            if (! $request->is('api/*')) {
                return null;
            }

            return response()->json([
                'message' => 'No tiene permiso para realizar esta operación.',
                'codigo' => ReglaNegocioException::SIN_PERMISO,
            ], 403);
        });

        $exceptions->render(function (NotFoundHttpException $e, Request $request) {
            if (! $request->is('api/*')) {
                return null;
            }

            $previa = $e->getPrevious();
            $mensaje = match (true) {
                // HU-010 CA-07: "documento no encontrado".
                $previa instanceof ModelNotFoundException && $previa->getModel() === \App\Models\Documento::class => 'Documento no encontrado.',
                $previa instanceof ModelNotFoundException => 'El registro solicitado no existe.',
                default => 'Recurso no encontrado.',
            };

            return response()->json(['message' => $mensaje, 'codigo' => 'NO_ENCONTRADO'], 404);
        });
    })->create();
