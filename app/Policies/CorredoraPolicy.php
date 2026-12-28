<?php

namespace App\Policies;

use App\Models\Corredora;
use App\Models\User;
use Filament\Facades\Filament;

/**
 * Reglas sobre la tabla `corredoras` para ambos paneles.
 *
 * En el panel de administrador se usan los permisos admin.corredoras.*.
 * En el panel de clientes se usan cliente.corredoras.* y además la corredora
 * debe pertenecer al usuario.
 *
 * Relacionado con: CorredoraResource (admin), RegistrarCorredora y
 * EditarCorredora (cliente).
 */
class CorredoraPolicy
{
    public function viewAny(User $usuario): bool
    {
        return $this->enAdmin() && $usuario->puede('admin.corredoras.ver');
    }

    public function view(User $usuario, Corredora $corredora): bool
    {
        return $this->viewAny($usuario);
    }

    public function create(User $usuario): bool
    {
        return $usuario->puede($this->enAdmin() ? 'admin.corredoras.crear' : 'cliente.corredoras.crear');
    }

    public function update(User $usuario, Corredora $corredora): bool
    {
        if ($this->enAdmin()) {
            return $usuario->puede('admin.corredoras.editar');
        }

        return $corredora->user_id === $usuario->getKey() && $usuario->puede('cliente.corredoras.editar');
    }

    /** Eliminar una corredora es exclusivo del administrador. */
    public function delete(User $usuario, Corredora $corredora): bool
    {
        return $this->enAdmin() && $usuario->puede('admin.corredoras.eliminar');
    }

    public function restore(User $usuario, Corredora $corredora): bool
    {
        return $this->delete($usuario, $corredora);
    }

    public function forceDelete(User $usuario, Corredora $corredora): bool
    {
        return $this->delete($usuario, $corredora);
    }

    public function bloquear(User $usuario, Corredora $corredora): bool
    {
        return $this->enAdmin() && $usuario->puede('admin.corredoras.bloquear');
    }

    /** Cambiar la relación entre la corredora (tenant) y su usuario. */
    public function reasignar(User $usuario, Corredora $corredora): bool
    {
        return $this->enAdmin() && $usuario->puede('admin.corredoras.reasignar');
    }

    private function enAdmin(): bool
    {
        return Filament::getCurrentPanel()?->getId() === 'admin';
    }
}
