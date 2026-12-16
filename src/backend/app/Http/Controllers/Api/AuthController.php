<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\UsuarioRequest;
use App\Http\Resources\UsuarioResource;
use App\Models\EventoSeguridad;
use App\Models\User;
use App\Services\RegistroEventosSeguridadService;
use App\Services\SesionUsuarioService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\PersonalAccessToken;

/**
 * Inicio y cierre de sesión (HU-012; PRD RF-12, RN-11; SOL-05).
 *
 * - Solo usuarios ACTIVOS inician sesión. El mensaje de error no revela qué
 *   dato es incorrecto ni si el usuario está inactivo.
 * - 5 intentos fallidos por correo bloquean el acceso durante 15 minutos.
 * - El token expira a las 8 horas (config/sanctum.php).
 * - Cada inicio exitoso, fallido o bloqueado queda como evento de seguridad (HU-020).
 */
class AuthController extends Controller
{
    public const MAX_INTENTOS = 5;

    public const BLOQUEO_SEGUNDOS = 900;

    /** Peticiones de inicio de sesión por minuto desde una misma IP (HU-020). */
    public const MAX_PETICIONES_IP = 30;

    public function __construct(
        private SesionUsuarioService $sesiones,
        private RegistroEventosSeguridadService $eventos,
    ) {}

    public function login(Request $request): JsonResponse
    {
        $datos = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $email = mb_strtolower(trim($datos['email']));
        $clave = 'login:'.$email;

        $usuario = User::query()->whereRaw('LOWER(email) = ?', [$email])->first();

        if (RateLimiter::tooManyAttempts($clave, self::MAX_INTENTOS)) {
            $this->eventos->registrar(EventoSeguridad::LOGIN_BLOQUEADO, $request, $usuario, $email);
            $minutos = (int) ceil(RateLimiter::availableIn($clave) / 60);

            return response()->json([
                'message' => "Demasiados intentos fallidos. Intente de nuevo en {$minutos} minutos.",
                'codigo' => 'BLOQUEO_TEMPORAL',
            ], 429);
        }

        if (! $usuario || ! Hash::check($datos['password'], $usuario->password) || ! $usuario->estaActivo()) {
            RateLimiter::hit($clave, self::BLOQUEO_SEGUNDOS);
            $this->eventos->registrar(EventoSeguridad::LOGIN_FALLIDO, $request, $usuario, $email);

            throw ValidationException::withMessages([
                'email' => 'Credenciales incorrectas o usuario sin acceso.',
            ]);
        }

        RateLimiter::clear($clave);
        $token = $usuario->createToken('spa')->plainTextToken;
        $this->eventos->registrar(EventoSeguridad::LOGIN_EXITOSO, $request, $usuario, $email);

        return response()->json([
            'token' => $token,
            'usuario' => new UsuarioResource($usuario),
        ]);
    }

    public function me(Request $request): UsuarioResource
    {
        return new UsuarioResource($request->user());
    }

    public function logout(Request $request): JsonResponse
    {
        $token = $request->user()->currentAccessToken();
        if ($token instanceof PersonalAccessToken) {
            $token->delete();
        }

        return response()->json(['message' => 'Sesión cerrada.']);
    }

    /** Cierra todas las sesiones propias, incluida la actual (HU-022 RN-02). */
    public function logoutTodas(Request $request): JsonResponse
    {
        $this->sesiones->cerrarTodas($request->user());

        return response()->json(['message' => 'Se cerraron todas sus sesiones.']);
    }

    /** Cambio de la propia contraseña (SOL-05); cierra las demás sesiones (HU-022 RN-01). */
    public function cambiarContrasena(Request $request): JsonResponse
    {
        $datos = $request->validate([
            'password_actual' => ['required', 'string', 'current_password:sanctum'],
            'password' => ['required', 'string', 'confirmed', UsuarioRequest::reglaContrasena()],
        ]);

        $this->sesiones->cambiarContrasena($request->user(), $datos['password']);

        return response()->json(['message' => 'Contraseña actualizada. Se cerraron sus demás sesiones.']);
    }
}
