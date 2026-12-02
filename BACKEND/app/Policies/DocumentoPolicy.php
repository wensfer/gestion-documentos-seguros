<?php

namespace App\Policies;

use App\Models\Documento;
use App\Models\User;

/**
 * Matriz RBAC 3.2 aplicada a un documento concreto (SOL-01): el SEG solo
 * consulta, modifica y renueva sus documentos asignados actualmente.
 */
class DocumentoPolicy
{
    public function view(User $usuario, Documento $documento): bool
    {
        return $usuario->esRol(User::ROL_ADM, User::ROL_SUPER)
            || ($usuario->rol === User::ROL_SEG && $documento->responsable_id === $usuario->id);
    }

    public function create(User $usuario): bool
    {
        return $usuario->esRol(User::ROL_ADM, User::ROL_SEG);
    }

    public function update(User $usuario, Documento $documento): bool
    {
        return $usuario->rol === User::ROL_ADM
            || ($usuario->rol === User::ROL_SEG && $documento->responsable_id === $usuario->id);
    }

    public function renovar(User $usuario, Documento $documento): bool
    {
        return $this->update($usuario, $documento);
    }

    /** HU-017: digitalizar (subir copias) — ADM o SEG responsable, como modificar. */
    public function digitalizar(User $usuario, Documento $documento): bool
    {
        return $this->update($usuario, $documento);
    }

    public function reasignar(User $usuario, Documento $documento): bool
    {
        return $usuario->rol === User::ROL_ADM;
    }
}
