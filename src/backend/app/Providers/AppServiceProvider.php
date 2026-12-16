<?php

namespace App\Providers;

use App\Http\Middleware\CabecerasSeguridad;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Foundation\Events\DiagnosingHealth;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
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
        // HU-021: el primero de la pila global, para cubrir también las respuestas de error.
        $this->app->make(Kernel::class)->prependMiddleware(CabecerasSeguridad::class);

        $this->fijarFechaDePrueba();

        // RNF-03: el monitor de disponibilidad consulta GET /up cada minuto. Laravel
        // responde 200 si la aplicación arranca; con esta consulta, si PostgreSQL no
        // responde, /up devuelve 500 y el monitor cuenta ese minuto como caída.
        Event::listen(DiagnosingHealth::class, fn () => DB::select('SELECT 1'));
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
