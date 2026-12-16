<?php

namespace App\Console\Commands;

use App\Services\RevisionVencimientosService;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

/**
 * Revisión diaria de vencimientos (PRD RN-06). Programada en routes/console.php.
 * Idempotente: puede ejecutarse varias veces el mismo día.
 */
class RevisarVencimientos extends Command
{
    protected $signature = 'documentos:revisar-vencimientos
                            {--fecha= : Fecha de referencia AAAA-MM-DD (por defecto, hoy)}';

    protected $description = 'Recalcula estados y genera o recupera alertas de vencimiento (30, 15 y 7 días)';

    public function handle(RevisionVencimientosService $servicio): int
    {
        $fecha = $this->option('fecha');
        $hoy = $fecha ? Carbon::createFromFormat('Y-m-d', $fecha)->startOfDay() : now();

        $resumen = $servicio->ejecutar($hoy);

        $this->info(sprintf(
            'Documentos procesados: %d · cambios de estado: %d · alertas generadas: %d · correos enviados: %d (fallidos: %d) · omitidos por error: %d',
            $resumen['procesados'],
            $resumen['cambios_estado'],
            $resumen['alertas_generadas'],
            $resumen['correos_enviados'],
            $resumen['correos_fallidos'],
            count($resumen['errores']),
        ));

        if ($resumen['errores'] !== []) {
            $this->warn('Documentos omitidos: '.implode(', ', $resumen['errores']));
        }

        return self::SUCCESS;
    }
}
