<?php

use App\Models\EventoSeguridad;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Revisión diaria de vencimientos (PRD RN-06). La hora está pendiente de
// definición (HU-007); se usa la madrugada como inferencia razonable.
// Requiere el programador de Laravel activo en el servidor (PRD 6.2).
// RNF-03: al terminar bien avisa al monitor (config/services.php, MONITOR_REVISION_URL).
$avisoMonitor = (string) config('services.monitor.revision_diaria_url');

Schedule::command('documentos:revisar-vencimientos')
    ->dailyAt('01:00')
    ->withoutOverlapping()
    ->pingOnSuccessIf($avisoMonitor !== '', $avisoMonitor);

// HU-020: retención de los eventos de seguridad (config/seguridad.php). Es la única
// forma prevista de borrarlos: la API no tiene rutas para hacerlo (RN-03).
Schedule::command('model:prune', ['--model' => [EventoSeguridad::class]])
    ->dailyAt('02:00')
    ->withoutOverlapping();
