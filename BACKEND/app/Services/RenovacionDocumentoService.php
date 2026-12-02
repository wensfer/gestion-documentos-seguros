<?php

namespace App\Services;

use App\Exceptions\ReglaNegocioException;
use App\Models\Alerta;
use App\Models\Documento;
use App\Models\HistorialDocumento;
use App\Models\Renovacion;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Renovación de documentos (HU-009; PRD FR-009, RN-04, RN-09, RN-10, RN-12).
 *
 * - Renuevan el ADM (cualquier documento) y el SEG responsable; el SUPER no.
 * - La nueva fecha de vencimiento debe ser posterior a la nueva vigencia (RN-09)
 *   y posterior al vencimiento anterior (SOL-07, H-06).
 * - Guarda el registro inmutable de renovación con las fechas anteriores.
 * - Inicia un nuevo ciclo: las alertas ACTIVAS del ciclo que se cierra pasan a
 *   INVALIDADA (SOL-11, N-03) y la revisión diaria genera las del nuevo ciclo.
 * - Recalcula el estado y registra RENOVACION en el historial.
 */
class RenovacionDocumentoService
{
    /**
     * @param  array{fecha_vigencia: string, fecha_vencimiento: string, observaciones?: ?string}  $datos
     */
    public function renovar(Documento $documento, array $datos, User $usuario, ?CarbonInterface $hoy = null): Renovacion
    {
        $this->autorizar($documento, $usuario);
        $hoy = ($hoy ?? now())->copy()->startOfDay();

        $vigencia = Carbon::parse($datos['fecha_vigencia'])->startOfDay();
        $vencimiento = Carbon::parse($datos['fecha_vencimiento'])->startOfDay();

        if ($vencimiento->lte($vigencia)) {
            throw new ReglaNegocioException(
                ReglaNegocioException::FECHAS_INCOHERENTES,
                'La nueva fecha de vencimiento debe ser posterior a la nueva fecha de vigencia.',
            );
        }

        return DB::transaction(function () use ($documento, $datos, $usuario, $hoy, $vigencia, $vencimiento) {
            $documento = Documento::query()->lockForUpdate()->findOrFail($documento->id);

            if ($vencimiento->lte($documento->fecha_vencimiento)) {
                throw new ReglaNegocioException(
                    ReglaNegocioException::VENCIMIENTO_NO_POSTERIOR,
                    'La nueva fecha de vencimiento debe ser posterior al vencimiento actual ('
                        .$documento->fecha_vencimiento->format('d/m/Y').').',
                );
            }

            if (Documento::existeDuplicado($documento->tipo_documento_id, $documento->cliente_id, $vigencia, $vencimiento, $documento->id)) {
                throw new ReglaNegocioException(
                    ReglaNegocioException::DOCUMENTO_DUPLICADO,
                    'Ya existe un documento del mismo tipo, cliente y fechas.',
                );
            }

            $renovacion = Renovacion::create([
                'documento_id' => $documento->id,
                'fecha_vigencia_anterior' => $documento->fecha_vigencia,
                'fecha_vencimiento_anterior' => $documento->fecha_vencimiento,
                'fecha_vigencia_nueva' => $vigencia,
                'fecha_vencimiento_nueva' => $vencimiento,
                'observaciones' => $datos['observaciones'] ?? null,
                'usuario_id' => $usuario->id,
            ]);

            // Alertas del ciclo que se cierra (SOL-11): se conservan como histórico.
            $invalidadas = $documento->alertas()->pendientes()->pluck('id')->all();
            if ($invalidadas !== []) {
                Alerta::query()->whereKey($invalidadas)->update([
                    'estado' => Alerta::ESTADO_INVALIDADA,
                    'updated_at' => now(),
                ]);
            }

            $estadoAnterior = $documento->estado;
            $estadoNuevo = Documento::calcularEstado($vencimiento, $hoy);
            $documento->forceFill([
                'fecha_vigencia' => $vigencia,
                'fecha_vencimiento' => $vencimiento,
                'estado' => $estadoNuevo,
            ])->save();

            HistorialDocumento::create([
                'documento_id' => $documento->id,
                'evento' => HistorialDocumento::EVENTO_RENOVACION,
                'estado_anterior' => $estadoAnterior,
                'estado_nuevo' => $estadoNuevo,
                'renovacion_id' => $renovacion->id,
                'usuario_id' => $usuario->id,
                'detalle' => array_filter([
                    'fecha_vigencia_anterior' => $renovacion->fecha_vigencia_anterior->format('Y-m-d'),
                    'fecha_vencimiento_anterior' => $renovacion->fecha_vencimiento_anterior->format('Y-m-d'),
                    'fecha_vigencia_nueva' => $vigencia->format('Y-m-d'),
                    'fecha_vencimiento_nueva' => $vencimiento->format('Y-m-d'),
                    'alertas_invalidadas' => $invalidadas,
                ]),
            ]);

            return $renovacion;
        });
    }

    private function autorizar(Documento $documento, User $usuario): void
    {
        $permitido = $usuario->estaActivo() && match ($usuario->rol) {
            User::ROL_ADM => true,
            User::ROL_SEG => $documento->responsable_id === $usuario->id,
            default => false,
        };

        if (! $permitido) {
            throw ReglaNegocioException::sinPermiso();
        }
    }
}
