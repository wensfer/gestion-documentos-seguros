<?php

namespace App\Services;

use App\Models\Documento;
use App\Models\HistorialDocumento;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Recalcula el estado de los documentos al consultarlos (HU-006; PRD RN-02,
 * FR-006). Cuando el estado guardado ya no corresponde a la fecha actual, lo
 * actualiza y registra CAMBIO_ESTADO con autor "Sistema" (usuario_id NULL),
 * igual que la revisión diaria (SOL-08, H-05): el cambio lo produce el paso del
 * tiempo, no el usuario que consulta.
 */
class EstadoDocumentoService
{
    public function actualizar(Documento $documento, ?CarbonInterface $hoy = null): Documento
    {
        $hoy = ($hoy ?? now())->copy()->startOfDay();
        $estadoNuevo = Documento::calcularEstado($documento->fecha_vencimiento, $hoy);

        if ($estadoNuevo === $documento->estado) {
            return $documento;
        }

        DB::transaction(function () use ($documento, $estadoNuevo) {
            $estadoAnterior = $documento->estado;
            $documento->forceFill(['estado' => $estadoNuevo])->save();

            HistorialDocumento::create([
                'documento_id' => $documento->id,
                'evento' => HistorialDocumento::EVENTO_CAMBIO_ESTADO,
                'estado_anterior' => $estadoAnterior,
                'estado_nuevo' => $estadoNuevo,
                'usuario_id' => null, // "Sistema" (SOL-08)
            ]);
        });

        return $documento;
    }

    /**
     * Actualiza, antes de filtrar por estado, los documentos del alcance dado
     * cuyo estado guardado está desactualizado. Solo recorre los desactualizados.
     */
    public function actualizarDesactualizados(Builder $alcance, ?CarbonInterface $hoy = null): int
    {
        $hoy = ($hoy ?? now())->copy()->startOfDay();
        $limite = $hoy->copy()->addDays(30)->format('Y-m-d');
        $fechaHoy = $hoy->format('Y-m-d');

        $desactualizados = (clone $alcance)
            ->where(fn (Builder $q) => $q
                ->where(fn (Builder $v) => $v->whereDate('fecha_vencimiento', '>', $limite)
                    ->where('estado', '<>', Documento::ESTADO_VIGENTE))
                ->orWhere(fn (Builder $p) => $p->whereDate('fecha_vencimiento', '>=', $fechaHoy)
                    ->whereDate('fecha_vencimiento', '<=', $limite)
                    ->where('estado', '<>', Documento::ESTADO_PROXIMO_A_VENCER))
                ->orWhere(fn (Builder $x) => $x->whereDate('fecha_vencimiento', '<', $fechaHoy)
                    ->where('estado', '<>', Documento::ESTADO_VENCIDO)))
            ->get();

        foreach ($desactualizados as $documento) {
            $this->actualizar($documento, $hoy);
        }

        return $desactualizados->count();
    }
}
