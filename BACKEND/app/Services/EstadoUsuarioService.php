<?php

namespace App\Services;

use App\Exceptions\ReglaNegocioException;
use App\Models\User;

/**
 * Activación, desactivación y cambio de rol de usuarios (HU-016; PRD RN-11,
 * SOL-02, SOL-06).
 *
 * - No se completa la desactivación ordinaria de un SEG mientras tenga
 *   documentos asignados: el Administrador debe reasignarlos antes (HU-013).
 * - SOL-06 (H-09): el Administrador no puede desactivarse a sí mismo y no se
 *   puede dejar el sistema sin ningún Administrador activo.
 * - Un SEG con documentos asignados tampoco puede cambiar de rol: los
 *   documentos quedarían con un responsable que no es SEG (RN-07).
 */
class EstadoUsuarioService
{
    public function desactivar(User $usuario, User $administrador): User
    {
        $this->autorizar($administrador);

        if (! $usuario->estaActivo()) {
            return $usuario;
        }

        if ($usuario->id === $administrador->id) {
            throw new ReglaNegocioException(
                ReglaNegocioException::AUTODESACTIVACION,
                'No puede desactivar su propio usuario.',
            );
        }

        if ($usuario->rol === User::ROL_ADM) {
            $this->exigirOtroAdministrador($usuario, 'No se puede desactivar al último Administrador activo.');
        }

        if ($usuario->rol === User::ROL_SEG) {
            $this->exigirSinDocumentos($usuario, 'desactivarlo');
        }

        $usuario->forceFill(['estado' => User::ESTADO_INACTIVO])->save();
        // Un usuario inactivo no puede seguir usando una sesión abierta (RN-11).
        $usuario->tokens()->delete();

        return $usuario;
    }

    public function activar(User $usuario, User $administrador): User
    {
        $this->autorizar($administrador);
        $usuario->forceFill(['estado' => User::ESTADO_ACTIVO])->save();

        return $usuario;
    }

    /** Valida un cambio de rol antes de guardarlo (HU-016 RN-03, SOL-06). */
    public function validarCambioRol(User $usuario, string $rolNuevo): void
    {
        if ($usuario->rol === $rolNuevo) {
            return;
        }

        if ($usuario->rol === User::ROL_ADM && $usuario->estaActivo()) {
            $this->exigirOtroAdministrador($usuario, 'No se puede quitar el rol de Administrador al último Administrador activo.');
        }

        if ($usuario->rol === User::ROL_SEG) {
            $this->exigirSinDocumentos($usuario, 'cambiar su rol');
        }
    }

    private function exigirOtroAdministrador(User $usuario, string $mensaje): void
    {
        $otros = User::query()
            ->where('rol', User::ROL_ADM)
            ->where('estado', User::ESTADO_ACTIVO)
            ->whereKeyNot($usuario->id)
            ->exists();

        if (! $otros) {
            throw new ReglaNegocioException(ReglaNegocioException::ULTIMO_ADMINISTRADOR, $mensaje);
        }
    }

    private function exigirSinDocumentos(User $usuario, string $accion): void
    {
        $asignados = $usuario->documentosAsignados()->count();

        if ($asignados > 0) {
            throw new ReglaNegocioException(
                ReglaNegocioException::DOCUMENTOS_ASIGNADOS,
                "El usuario tiene {$asignados} documentos asignados que deben reasignarse antes de {$accion}.",
                ['documentos_asignados' => $asignados],
            );
        }
    }

    private function autorizar(User $administrador): void
    {
        if ($administrador->rol !== User::ROL_ADM || ! $administrador->estaActivo()) {
            throw ReglaNegocioException::sinPermiso('Solo el Administrador puede activar o desactivar usuarios.');
        }
    }
}
