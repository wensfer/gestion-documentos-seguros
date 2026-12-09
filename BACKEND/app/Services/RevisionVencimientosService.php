<?php

namespace App\Services;

use App\Mail\AlertaVencimientoMail;
use App\Models\Alerta;
use App\Models\Documento;
use App\Models\HistorialDocumento;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Revisión diaria de vencimientos (HU-007, HU-008; PRD RN-01, RN-04, RN-06).
 *
 * Para cada documento:
 *  1. Recalcula el estado; si cambia, registra CAMBIO_ESTADO con autor "Sistema".
 *  2. Si le quedan entre 0 y 30 días, genera la alerta del umbral más urgente
 *     alcanzado cuando no exista una ACTIVA de ese umbral en el ciclo actual.
 *     Esto recupera los umbrales omitidos sin generar alertas obsoletas (SOL-04).
 *
 * Es idempotente: el índice único parcial y insertOrIgnore impiden duplicados.
 * Un documento que falla se omite sin detener a los demás (HU-007 CA-08).
 *
 * Al final envía por correo el aviso de cada alerta pendiente que aún no se
 * avisó (RF-18, HU-018, SOL-17). Cada alerta se avisa una sola vez
 * (correo_enviado_at); si el envío falla, se reintenta en la siguiente revisión
 * y la revisión no se detiene.
 */
class RevisionVencimientosService
{
    /**
     * @return array{procesados: int, cambios_estado: int, alertas_generadas: int, correos_enviados: int, correos_fallidos: int, errores: list<int>}
     */
    public function ejecutar(?CarbonInterface $hoy = null): array
    {
        $hoy = ($hoy ?? now())->copy()->startOfDay();
        $resumen = ['procesados' => 0, 'cambios_estado' => 0, 'alertas_generadas' => 0, 'correos_enviados' => 0, 'correos_fallidos' => 0, 'errores' => []];

        Documento::query()->orderBy('id')->chunkById(200, function ($documentos) use ($hoy, &$resumen) {
            foreach ($documentos as $documento) {
                try {
                    [$cambio, $alertas] = $this->revisarDocumento($documento, $hoy);
                    $resumen['procesados']++;
                    $resumen['cambios_estado'] += $cambio ? 1 : 0;
                    $resumen['alertas_generadas'] += $alertas;
                } catch (Throwable $e) {
                    $resumen['errores'][] = $documento->id;
                    Log::warning('Revisión de vencimientos: documento omitido', [
                        'documento_id' => $documento->id,
                        'error' => $e->getMessage(),
                    ]);
                }
            }
        });

        [$resumen['correos_enviados'], $resumen['correos_fallidos']] = $this->enviarAvisosPorCorreo();

        return $resumen;
    }

    /**
     * Envía el aviso por correo de las alertas pendientes (ACTIVAS del ciclo
     * actual) que todavía no lo tienen, al destinatario si está activo.
     *
     * @return array{0: int, 1: int} [enviados, fallidos]
     */
    public function enviarAvisosPorCorreo(): array
    {
        $enviados = 0;
        $fallidos = 0;

        $pendientes = Alerta::query()->pendientes()
            ->whereNull('correo_enviado_at')
            ->whereHas('destinatario', fn ($usuario) => $usuario->where('estado', User::ESTADO_ACTIVO))
            ->with(['documento.cliente', 'destinatario'])
            ->orderBy('id')
            ->get();

        foreach ($pendientes as $alerta) {
            try {
                Mail::to($alerta->destinatario->email, $alerta->destinatario->nombreCompleto())
                    ->send(new AlertaVencimientoMail($alerta));
                $alerta->forceFill(['correo_enviado_at' => now()])->save();
                $enviados++;
            } catch (Throwable $e) {
                $fallidos++;
                Log::warning('Aviso por correo no enviado; se reintentará en la siguiente revisión', [
                    'alerta_id' => $alerta->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        return [$enviados, $fallidos];
    }

    /**
     * @return array{0: bool, 1: int} [¿cambió el estado?, alertas generadas]
     */
    public function revisarDocumento(Documento $documento, CarbonInterface $hoy): array
    {
        return DB::transaction(function () use ($documento, $hoy) {
            $vencimiento = $documento->fecha_vencimiento;
            $estadoNuevo = Documento::calcularEstado($vencimiento, $hoy);
            $estadoAnterior = $documento->estado;
            $cambio = $estadoNuevo !== $estadoAnterior;

            if ($cambio) {
                $documento->forceFill(['estado' => $estadoNuevo])->save();
                HistorialDocumento::create([
                    'documento_id' => $documento->id,
                    'evento' => HistorialDocumento::EVENTO_CAMBIO_ESTADO,
                    'estado_anterior' => $estadoAnterior,
                    'estado_nuevo' => $estadoNuevo,
                    'usuario_id' => null, // "Sistema"
                ]);
            }

            $umbral = Alerta::umbralMasUrgente(Documento::diasRestantes($vencimiento, $hoy));
            $generadas = 0;

            if ($umbral !== null) {
                $ahora = now();
                $generadas = Alerta::insertOrIgnore([
                    'documento_id' => $documento->id,
                    'umbral' => $umbral,
                    // Carbon: mismo formato que usa Eloquent al guardar la fecha.
                    'fecha_vencimiento_ciclo' => $vencimiento,
                    'destinatario_id' => $documento->responsable_id,
                    'estado' => Alerta::ESTADO_ACTIVA,
                    'created_at' => $ahora,
                    'updated_at' => $ahora,
                ]);
            }

            return [$cambio, $generadas];
        });
    }
}
