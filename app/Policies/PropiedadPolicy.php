<?php

namespace App\Policies;

use App\Models\Propiedad;
use App\Models\User;
use Filament\Facades\Filament;

/**
 * Reglas sobre la tabla `propiedades` para ambos paneles.
 *
 * En el panel de clientes exige además que la propiedad sea del usuario.
 * El filtro por corredora lo aplica Filament (multitenancy).
 *
 * Relacionado con: PropiedadResource del panel admin y del panel cliente.
 */
class PropiedadPolicy
{
    public function viewAny(User $usuario): bool
    {
        return $this->permitido($usuario, 'ver');
    }

    public function view(User $usuario, Propiedad $propiedad): bool
    {
        return $this->permitido($usuario, 'ver', $propiedad);
    }

    public function create(User $usuario): bool
    {
        return $this->permitido($usuario, 'crear');
    }

    public function update(User $usuario, Propiedad $propiedad): bool
    {
        return $this->permitido($usuario, 'editar', $propiedad);
    }

    public function delete(User $usuario, Propiedad $propiedad): bool
    {
        return $this->permitido($usuario, 'eliminar', $propiedad);
    }

    /** Restaurar y borrar definitivamente es exclusivo del administrador. */
    public function restore(User $usuario, Propiedad $propiedad): bool
    {
        return $this->enAdmin() && $this->permitido($usuario, 'eliminar');
    }

    public function forceDelete(User $usuario, Propiedad $propiedad): bool
    {
        return $this->enAdmin() && $this->permitido($usuario, 'eliminar');
    }

    private function permitido(User $usuario, string $accion, ?Propiedad $propiedad = null): bool
    {
        if ($this->enAdmin()) {
            return $usuario->puede("admin.propiedades.{$accion}");
        }

        return $usuario->puede("cliente.propiedades.{$accion}")
            && ($propiedad === null || $propiedad->user_id === $usuario->getKey());
    }

    private function enAdmin(): bool
    {
        return Filament::getCurrentPanel()?->getId() === 'admin';
    }
}
