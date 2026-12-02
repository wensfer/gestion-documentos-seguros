<?php

namespace App\Services;

use App\Exceptions\ReglaNegocioException;
use App\Models\Cliente;
use App\Models\Documento;
use App\Models\HistorialDocumento;
use App\Models\TipoDocumento;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Registro de documentos (HU-003, HU-004; PRD FR-003, FR-004, RN-02, RN-07, RN-09).
 *
 * - Registran el ADM y el SEG (activos). Si registra un SEG, él es el
 *   responsable; si registra un ADM, debe elegir un SEG activo.
 * - Tipo y cliente activos; número de póliza si el tipo lo exige.
 * - El estado se calcula con la fecha de vencimiento (nunca "Vigente" fijo).
 * - Documento y evento REGISTRO se guardan en la misma transacción.
 */
class RegistroDocumentoService
{
    /**
     * @param  array<string, mixed>  $datos
     */
    public function registrar(array $datos, User $usuario, ?CarbonInterface $hoy = null): Documento
    {
        if (! $usuario->estaActivo() || ! $usuario->esRol(User::ROL_ADM, User::ROL_SEG)) {
            throw ReglaNegocioException::sinPermiso();
        }

        $hoy = ($hoy ?? now())->copy()->startOfDay();
        $responsableId = $usuario->rol === User::ROL_SEG ? $usuario->id : ($datos['responsable_id'] ?? null);
        $this->validarResponsable($responsableId);

        $tipo = TipoDocumento::query()->find($datos['tipo_documento_id'] ?? null);
        if (! $tipo || $tipo->estado !== 'ACTIVO') {
            throw new ReglaNegocioException(ReglaNegocioException::TIPO_INACTIVO, 'El tipo de documento no está disponible.');
        }

        $cliente = Cliente::query()->find($datos['cliente_id'] ?? null);
        if (! $cliente || $cliente->estado !== 'ACTIVO') {
            throw new ReglaNegocioException(ReglaNegocioException::CLIENTE_INACTIVO, 'El cliente no está disponible.');
        }

        if ($tipo->requiere_numero_poliza && blank($datos['numero_poliza'] ?? null)) {
            throw new ReglaNegocioException(
                ReglaNegocioException::NUMERO_POLIZA_REQUERIDO,
                'El número de póliza es obligatorio para este tipo de documento.',
            );
        }

        $vigencia = Carbon::parse($datos['fecha_vigencia'])->startOfDay();
        $vencimiento = Carbon::parse($datos['fecha_vencimiento'])->startOfDay();
        if ($vencimiento->lte($vigencia)) {
            throw new ReglaNegocioException(
                ReglaNegocioException::FECHAS_INCOHERENTES,
                'La fecha de vencimiento debe ser posterior a la de vigencia.',
            );
        }

        if (Documento::existeDuplicado($tipo->id, $cliente->id, $vigencia, $vencimiento)) {
            throw new ReglaNegocioException(
                ReglaNegocioException::DOCUMENTO_DUPLICADO,
                'Ya existe un documento del mismo tipo, cliente y fechas.',
            );
        }

        return DB::transaction(function () use ($datos, $usuario, $responsableId, $vencimiento, $hoy) {
            $documento = new Documento;
            $documento->fill($datos);
            $documento->forceFill([
                'estado' => Documento::calcularEstado($vencimiento, $hoy),
                'responsable_id' => $responsableId,
                'registrado_por_id' => $usuario->id,
            ])->save();

            HistorialDocumento::create([
                'documento_id' => $documento->id,
                'evento' => HistorialDocumento::EVENTO_REGISTRO,
                'estado_anterior' => null,
                'estado_nuevo' => $documento->estado,
                'usuario_id' => $usuario->id,
            ]);

            return $documento;
        });
    }

    private function validarResponsable(mixed $responsableId): void
    {
        if (blank($responsableId)) {
            throw new ReglaNegocioException(
                ReglaNegocioException::RESPONSABLE_INVALIDO,
                'El responsable es obligatorio.',
            );
        }

        $responsable = User::query()->find($responsableId);
        if (! $responsable || $responsable->rol !== User::ROL_SEG || ! $responsable->estaActivo()) {
            throw new ReglaNegocioException(
                ReglaNegocioException::RESPONSABLE_INVALIDO,
                'El responsable debe ser Personal de seguros activo.',
            );
        }
    }
}
