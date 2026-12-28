<?php

namespace App\Policies;

use App\Models\User;

/**
 * Reglas del panel de administrador sobre la tabla `users`.
 * Relacionado con: UsuarioResource, que consulta esta clase automáticamente.
 *
 * $actor es quien ejecuta la acción; $usuario es quien la recibe.
 */
class UserPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->puede('admin.usuarios.ver');
    }

    public function view(User $actor, User $usuario): bool
    {
        return $actor->puede('admin.usuarios.ver');
    }

    public function create(User $actor): bool
    {
        return $actor->puede('admin.usuarios.crear');
    }

    public function update(User $actor, User $usuario): bool
    {
        return $actor->puede('admin.usuarios.editar') && $this->puedeGestionar($actor, $usuario);
    }

    /** Nadie puede eliminarse a sí mismo; así siempre queda un administrador. */
    public function delete(User $actor, User $usuario): bool
    {
        return $actor->puede('admin.usuarios.eliminar')
            && ! $actor->is($usuario)
            && $this->puedeGestionar($actor, $usuario);
    }

    public function restore(User $actor, User $usuario): bool
    {
        return $this->delete($actor, $usuario);
    }

    public function forceDelete(User $actor, User $usuario): bool
    {
        return $this->delete($actor, $usuario);
    }

    /** Bloquear y desbloquear el acceso. */
    public function bloquear(User $actor, User $usuario): bool
    {
        return $actor->puede('admin.usuarios.bloquear')
            && ! $actor->is($usuario)
            && $this->puedeGestionar($actor, $usuario);
    }

    /** Cambiar roles y permisos. Nadie puede cambiar los suyos. */
    public function asignarPermisos(User $actor, User $usuario): bool
    {
        return $actor->puede('admin.permisos.asignar')
            && ! $actor->is($usuario)
            && $this->puedeGestionar($actor, $usuario);
    }

    /**
     * Protege a los administradores: solo un Super Administrador gestiona a
     * otro, y para gestionar a un administrador común hay que poder asignar
     * permisos. Evita que alguien suba de nivel cambiando una contraseña ajena.
     */
    private function puedeGestionar(User $actor, User $usuario): bool
    {
        if ($actor->esSuperAdmin() || $actor->is($usuario)) {
            return true;
        }

        if ($usuario->esSuperAdmin()) {
            return false;
        }

        return ! $usuario->puede('admin.panel.acceder') || $actor->puede('admin.permisos.asignar');
    }
}
