<?php

namespace App\Services;

use App\Models\EventoSeguridad;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Registro de eventos de seguridad (HU-020 RN-01 y RN-02; RNF-09).
 *
 * - De la petición solo se toman la IP, el método y la ruta (sin parámetros de
 *   consulta): nunca la contraseña, el token ni el cuerpo (RNF-04).
 * - Si el evento no se puede guardar, la petición conserva su respuesta (un 403
 *   sigue siendo 403) y el fallo queda en el log sin datos personales.
 */
class RegistroEventosSeguridadService
{
    private const LARGO_MAXIMO = 255;

    public function registrar(string $tipo, Request $request, ?User $usuario = null, ?string $correo = null): void
    {
        try {
            EventoSeguridad::create([
                'tipo' => $tipo,
                'usuario_id' => $usuario?->id,
                'correo' => $correo === null ? null : $this->recortar(mb_strtolower(trim($correo))),
                'ip' => $request->ip(),
                'metodo' => $request->method(),
                'ruta' => $this->recortar($request->path()),
            ]);
        } catch (Throwable $e) {
            // El mensaje de la excepción SQL incluye los valores (correo, IP): no se copia.
            Log::error('No se pudo registrar el evento de seguridad.', [
                'tipo' => $tipo,
                'error' => $e::class,
                'codigo' => $e->getCode(),
            ]);
        }
    }

    /** El correo y la ruta los controla quien llama: se ajustan a la columna. */
    private function recortar(string $texto): string
    {
        return mb_substr(mb_scrub($texto), 0, self::LARGO_MAXIMO);
    }
}
