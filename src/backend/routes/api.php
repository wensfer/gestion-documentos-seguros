<?php

use App\Http\Controllers\Api\AlertaController;
use App\Http\Controllers\Api\ArchivoDocumentoController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CatalogoController;
use App\Http\Controllers\Api\ClienteController;
use App\Http\Controllers\Api\DocumentoController;
use App\Http\Controllers\Api\EventoSeguridadController;
use App\Http\Controllers\Api\ReporteController;
use App\Http\Controllers\Api\TipoDocumentoController;
use App\Http\Controllers\Api\UsuarioController;
use App\Http\Middleware\CabecerasSeguridad;
use App\Http\Middleware\RegistrarAccesoDenegado;
use Illuminate\Support\Facades\Route;

/*
| API REST interna (PRD 2.1, 5.3). Prefijo /api, JSON, token Sanctum (Bearer).
| Los permisos siguen la matriz RBAC 3.2 y se validan aquí aunque la interfaz
| oculte las opciones (RNF-02). Los permisos por documento (SEG: solo los
| asignados) los aplica App\Policies\DocumentoPolicy.
*/

// throttle:login-ip (AppServiceProvider): límite por IP, además del bloqueo por correo (HU-012, HU-020).
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login-ip')->name('login');

// RegistrarAccesoDenegado (HU-020) va antes que "activo" y "rol" para ver todos los 403 del grupo.
Route::middleware(['auth:sanctum', RegistrarAccesoDenegado::class, 'activo'])->group(function () {
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::post('/logout/todas', [AuthController::class, 'logoutTodas']); // HU-022 RN-02
    Route::put('/me/password', [AuthController::class, 'cambiarContrasena']);

    Route::get('/catalogos', [CatalogoController::class, 'index']);
    Route::get('/resumen', [CatalogoController::class, 'resumen']);

    // Gestión de usuarios, clientes y configuración: solo ADM.
    Route::middleware('rol:ADM')->group(function () {
        Route::apiResource('usuarios', UsuarioController::class)->except('destroy');
        Route::patch('usuarios/{usuario}/activar', [UsuarioController::class, 'activar']);
        Route::patch('usuarios/{usuario}/desactivar', [UsuarioController::class, 'desactivar']);

        Route::apiResource('clientes', ClienteController::class)->except('destroy');
        Route::patch('clientes/{cliente}/activar', [ClienteController::class, 'activar']);
        Route::patch('clientes/{cliente}/desactivar', [ClienteController::class, 'desactivar']);

        Route::apiResource('tipos-documento', TipoDocumentoController::class)
            ->only(['index', 'store', 'update'])
            ->parameters(['tipos-documento' => 'tipo']);
        Route::patch('tipos-documento/{tipo}/activar', [TipoDocumentoController::class, 'activar']);
        Route::patch('tipos-documento/{tipo}/desactivar', [TipoDocumentoController::class, 'desactivar']);

        Route::post('documentos/reasignacion-masiva', [DocumentoController::class, 'reasignarTodos']);

        // HU-020 RN-03: solo lectura, sin rutas para modificar ni borrar.
        Route::get('eventos-seguridad', [EventoSeguridadController::class, 'index']);
    });

    // Documentos: el detalle de permisos lo decide DocumentoPolicy.
    Route::get('documentos', [DocumentoController::class, 'index']);
    Route::post('documentos', [DocumentoController::class, 'store']);
    Route::get('documentos/{documento}', [DocumentoController::class, 'show']);
    Route::put('documentos/{documento}', [DocumentoController::class, 'update']);
    Route::get('documentos/{documento}/historial', [DocumentoController::class, 'historial']);
    Route::get('documentos/{documento}/renovaciones', [DocumentoController::class, 'renovaciones']);
    Route::post('documentos/{documento}/renovaciones', [DocumentoController::class, 'renovar']);
    Route::patch('documentos/{documento}/responsable', [DocumentoController::class, 'reasignar']);

    // HU-017: digitalización (copias de respaldo)
    Route::get('documentos/{documento}/archivos', [ArchivoDocumentoController::class, 'index']);
    Route::post('documentos/{documento}/archivos', [ArchivoDocumentoController::class, 'store']);
    Route::get('archivos/{archivo}/descarga', [ArchivoDocumentoController::class, 'descargar']);
    Route::get('archivos/{archivo}/vista', [ArchivoDocumentoController::class, 'vista'])
        ->name(CabecerasSeguridad::RUTA_VISTA_PREVIA); // HU-021 RN-03

    Route::get('alertas', [AlertaController::class, 'index']);

    Route::get('reportes/{tipo}', [ReporteController::class, 'show'])->middleware('rol:ADM,SUPER');
});
