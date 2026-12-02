<?php

namespace App\Services;

use App\Exceptions\ReglaNegocioException;
use App\Models\Alerta;
use App\Models\Documento;
use App\Models\HistorialDocumento;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Reasignación del responsable de un documento (HU-013; PRD RN-05, RN-07, SOL-02).
 *
 * En una sola transacción: cambia el responsable, transfiere las alertas
 * pendientes (ACTIVAS del ciclo actual) al nuevo responsable y registra el
 * evento REASIGNACION con los id de las alertas transferidas. Las alertas de
 * ciclos anteriores conservan su destinatario.
 */
class ReasignacionResponsableService
{
    public function reasignar(Documento $documento, User $nuevoResponsable, User $administrador, ?string $motivo = null): Documento
    {
        if ($administrador->rol !== User::ROL_ADM || ! $administrador->estaActivo()) {
            throw ReglaNegocioException::sinPermiso('Solo el Administrador puede reasignar responsables.');
        }

        if ($nuevoResponsable->rol !== User::ROL_SEG || ! $nuevoResponsable->estaActivo()) {
            throw new ReglaNegocioException(
                ReglaNegocioException::RESPONSABLE_INVALIDO,
                'El nuevo responsable debe ser Personal de seguros activo.',
            );
        }

        return DB::transaction(function () use ($documento, $nuevoResponsable, $administrador, $motivo) {
            $documento = Documento::query()->lockForUpdate()->findOrFail($documento->id);
            $anteriorId = $documento->responsable_id;

            if ($anteriorId === $nuevoResponsable->id) {
                throw new ReglaNegocioException(
                    ReglaNegocioException::MISMO_RESPONSABLE,
                    'El documento ya está asignado a ese responsable.',
                );
            }

            $transferidas = $documento->alertas()->pendientes()->pluck('id')->all();
            if ($transferidas !== []) {
                Alerta::query()->whereKey($transferidas)->update([
                    'destinatario_id' => $nuevoResponsable->id,
                    'updated_at' => now(),
                ]);
            }

            $documento->forceFill(['responsable_id' => $nuevoResponsable->id])->save();

            HistorialDocumento::create([
                'documento_id' => $documento->id,
                'evento' => HistorialDocumento::EVENTO_REASIGNACION,
                'responsable_anterior_id' => $anteriorId,
                'responsable_nuevo_id' => $nuevoResponsable->id,
                'usuario_id' => $administrador->id,
                'detalle' => array_filter([
                    'alertas_transferidas' => $transferidas,
                    'motivo' => $motivo,
                ], fn ($valor) => $valor !== null),
            ]);

            return $documento;
        });
    }

    /**
     * Reasignación masiva (SOL-13, N-05): pasa todos los documentos de un SEG a
     * otro SEG activo. Todo o nada: si un documento falla, no se reasigna ninguno.
     * Cada documento registra su propio evento REASIGNACION y transfiere sus
     * alertas pendientes, igual que la reasignación individual.
     *
     * @return int documentos reasignados
     */
    public function reasignarTodos(User $origen, User $nuevoResponsable, User $administrador, ?string $motivo = null): int
    {
        if ($origen->id === $nuevoResponsable->id) {
            throw new ReglaNegocioException(
                ReglaNegocioException::MISMO_RESPONSABLE,
                'El responsable de origen y el de destino deben ser distintos.',
            );
        }

        return DB::transaction(function () use ($origen, $nuevoResponsable, $administrador, $motivo) {
            $documentos = $origen->documentosAsignados()->orderBy('id')->get();

            foreach ($documentos as $documento) {
                $this->reasignar($documento, $nuevoResponsable, $administrador, $motivo);
            }

            return $documentos->count();
        });
    }
}
