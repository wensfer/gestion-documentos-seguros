<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Cierre de las sesiones del propio usuario (HU-022; PRD RNF-11, ASVS 3.3.3).
 * Cada sesión es un token de Sanctum; solo se revocan los del usuario recibido.
 */
class SesionUsuarioService
{
    /**
     * HU-022 RN-01: al cambiar la contraseña se revocan los demás tokens y sigue
     * abierta la sesión desde la que se hizo el cambio. En una transacción, para
     * que no quede la contraseña cambiada con las otras sesiones abiertas.
     */
    public function cambiarContrasena(User $usuario, string $contrasena): void
    {
        // La API solo admite tokens Bearer: siempre hay un token actual.
        $actual = $usuario->currentAccessToken()->getKey();

        DB::transaction(function () use ($usuario, $contrasena, $actual) {
            $usuario->update(['password' => $contrasena]);
            $usuario->tokens()->whereKeyNot($actual)->delete();
        });
    }

    /** HU-022 RN-02: cierra todas las sesiones del usuario, incluida la actual. */
    public function cerrarTodas(User $usuario): void
    {
        $usuario->tokens()->delete();
    }
}
