<?php

namespace App\Services;

use App\Exceptions\ReglaNegocioException;
use App\Models\Alerta;
use App\Models\Cliente;
use App\Models\Documento;
use App\Models\HistorialDocumento;
use App\Models\TipoDocumento;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * Modificación (corrección) de un documento (HU-015; PRD RN-02, RN-04, RN-12, SOL-03).
 *
 * - Solo el ADM o el SEG responsable modifican; el SUPER no (matriz RBAC 3.2).
 * - Solo se aplican los campos editables ($fillable); estado y responsable se ignoran.
 * - Si cambia la fecha de vencimiento: invalida las alertas pendientes del ciclo
 *   anterior (se conservan como histórico) y recalcula el estado. Las alertas de
 *   la nueva fecha las genera la revisión diaria (programación reiniciada).
 *   Guardar la misma fecha no cambia nada. No crea un registro de renovación.
 * - Registra MODIFICACION con los campos modificados y las alertas invalidadas.
 *
 * Unicidad de código y de tipo/cliente/fechas: la garantizan las restricciones
 * de la base de datos; los mensajes amigables corresponden al FormRequest.
 */
class ModificacionDocumentoService
{
    /**
     * @param  array<string, mixed>  $datos
     */
    public function modificar(Documento $documento, array $datos, User $usuario, ?CarbonInterface $hoy = null): Documento
    {
        $this->autorizar($documento, $usuario);
        $hoy = ($hoy ?? now())->copy()->startOfDay();

        return DB::transaction(function () use ($documento, $datos, $usuario, $hoy) {
            $documento = Documento::query()->lockForUpdate()->findOrFail($documento->id);
            $documento->fill(array_intersect_key($datos, array_flip($documento->getFillable())));

            if (! $documento->isDirty()) {
                return $documento;
            }

            $this->validar($documento);

            $campos = [];
            foreach (array_keys($documento->getDirty()) as $campo) {
                $campos[] = [
                    'campo' => $campo,
                    'anterior' => $this->valorLegible($documento->getOriginal($campo)),
                    'nuevo' => $this->valorLegible($documento->getAttribute($campo)),
                ];
            }

            $invalidadas = [];
            if ($documento->isDirty('fecha_vencimiento')) {
                // Pendientes respecto de la fecha aún guardada (ciclo anterior).
                $invalidadas = $documento->alertas()->pendientes()->pluck('id')->all();
                if ($invalidadas !== []) {
                    Alerta::query()->whereKey($invalidadas)->update([
                        'estado' => Alerta::ESTADO_INVALIDADA,
                        'updated_at' => now(),
                    ]);
                }
            }

            $estadoAnterior = $documento->estado;
            $estadoNuevo = Documento::calcularEstado($documento->fecha_vencimiento, $hoy);
            $documento->forceFill(['estado' => $estadoNuevo])->save();

            HistorialDocumento::create([
                'documento_id' => $documento->id,
                'evento' => HistorialDocumento::EVENTO_MODIFICACION,
                'estado_anterior' => $estadoAnterior,
                'estado_nuevo' => $estadoNuevo,
                'usuario_id' => $usuario->id,
                'detalle' => array_filter([
                    'campos' => $campos,
                    'alertas_invalidadas' => $invalidadas,
                ]),
            ]);

            return $documento;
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

    private function validar(Documento $documento): void
    {
        if ($documento->fecha_vencimiento->lte($documento->fecha_vigencia)) {
            throw new ReglaNegocioException(
                ReglaNegocioException::FECHAS_INCOHERENTES,
                'La fecha de vencimiento debe ser posterior a la de vigencia.',
            );
        }

        $tipo = TipoDocumento::query()->find($documento->tipo_documento_id);
        if ($documento->isDirty('tipo_documento_id') && (! $tipo || $tipo->estado !== 'ACTIVO')) {
            throw new ReglaNegocioException(ReglaNegocioException::TIPO_INACTIVO, 'El tipo de documento no está disponible.');
        }

        if ($documento->isDirty('cliente_id')
            && ! Cliente::query()->whereKey($documento->cliente_id)->where('estado', 'ACTIVO')->exists()) {
            throw new ReglaNegocioException(ReglaNegocioException::CLIENTE_INACTIVO, 'El cliente no está disponible.');
        }

        if ($documento->isDirty(['tipo_documento_id', 'cliente_id', 'fecha_vigencia', 'fecha_vencimiento'])
            && Documento::existeDuplicado(
                $documento->tipo_documento_id,
                $documento->cliente_id,
                $documento->fecha_vigencia,
                $documento->fecha_vencimiento,
                $documento->id,
            )) {
            throw new ReglaNegocioException(
                ReglaNegocioException::DOCUMENTO_DUPLICADO,
                'Ya existe un documento del mismo tipo, cliente y fechas.',
            );
        }

        $requierePoliza = $tipo?->requiere_numero_poliza;

        if ($requierePoliza && blank($documento->numero_poliza)) {
            throw new ReglaNegocioException(
                ReglaNegocioException::NUMERO_POLIZA_REQUERIDO,
                'El número de póliza es obligatorio para este tipo de documento.',
            );
        }
    }

    private function valorLegible(mixed $valor): mixed
    {
        return $valor instanceof CarbonInterface ? $valor->format('Y-m-d') : $valor;
    }
}
