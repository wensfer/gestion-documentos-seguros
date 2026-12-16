<?php

namespace App\Providers;

use App\Http\Controllers\Api\AuthController;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Foundation\Events\DiagnosingHealth;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->fijarFechaDePrueba();
        $this->configurarProxiesDeConfianza();
        $this->limitarInicioDeSesionPorIp();

        // RNF-03: el monitor de disponibilidad consulta GET /up cada minuto. Laravel
        // responde 200 si la aplicación arranca; con esta consulta, si PostgreSQL no
        // responde, /up devuelve 500 y el monitor cuenta ese minuto como caída.
        Event::listen(DiagnosingHealth::class, fn () => DB::select('SELECT 1'));
    }

    /**
     * IP real del cliente detrás de nginx (HU-020 RN-02). Se configura aquí y no en
     * bootstrap/app.php porque allí todavía no está cargada la configuración. Solo se
     * aceptan las cabeceras que nginx escribe: X-Forwarded-Host y X-Forwarded-Prefix
     * llegarían tal como las envía el cliente.
     */
    private function configurarProxiesDeConfianza(): void
    {
        TrustProxies::withHeaders(Request::HEADER_X_FORWARDED_FOR | Request::HEADER_X_FORWARDED_PROTO);

        $proxies = trim((string) config('seguridad.proxies_confianza'));
        if ($proxies !== '') {
            TrustProxies::at($proxies);
        }
    }

    /**
     * Límite por IP de POST /login (HU-020): probar muchos correos no llena
     * eventos_seguridad. Es independiente del bloqueo por correo de HU-012.
     */
    private function limitarInicioDeSesionPorIp(): void
    {
        RateLimiter::for('login-ip', fn (Request $request) => Limit::perMinute(AuthController::MAX_PETICIONES_IP)
            ->by((string) $request->ip())
            ->response(fn (Request $request, array $cabeceras) => response()->json([
                'message' => 'Demasiadas solicitudes de inicio de sesión. Intente de nuevo en un minuto.',
                'codigo' => 'LIMITE_PETICIONES',
            ], 429, $cabeceras)));
    }

    /**
     * Reloj de los escenarios BDD ("Dado que hoy es 01/12/2026").
     *
     * Solo actúa en el entorno "testing" y cuando BDD_RELOJ apunta a un archivo
     * con una fecha AAAA-MM-DD (se toma a las 12:00) o con fecha y hora
     * AAAA-MM-DD HH:MM:SS (bloqueo de inicio de sesión y expiración de la sesión,
     * HU-012); en desarrollo y producción no hace nada. Así la API, la revisión
     * diaria y los fixtures usan la misma fecha de referencia.
     */
    private function fijarFechaDePrueba(): void
    {
        $archivo = env('BDD_RELOJ');
        if (! $this->app->environment('testing') || ! $archivo || ! is_file($archivo)) {
            return;
        }

        $fecha = trim((string) file_get_contents($archivo));
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha)) {
            Carbon::setTestNow(Carbon::parse($fecha.' 12:00:00'));
        } elseif (preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/', $fecha)) {
            Carbon::setTestNow(Carbon::parse($fecha));
        }
    }
}
