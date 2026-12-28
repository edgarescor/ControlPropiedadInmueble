<?php

namespace App\Policies;

use App\Models\User;
use App\Support\CatalogoPermisos;
use Spatie\Permission\Models\Role;

/**
 * Reglas sobre la tabla `roles`. Se registra en AppServiceProvider porque el
 * modelo pertenece al paquete spatie/laravel-permission.
 * El rol Super Administrador está protegido: no se edita ni se elimina.
 */
class RolPolicy
{
    public function viewAny(User $usuario): bool
    {
        return $usuario->puede('admin.roles.ver');
    }

    public function view(User $usuario, Role $rol): bool
    {
        return $usuario->puede('admin.roles.ver');
    }

    public function create(User $usuario): bool
    {
        return $usuario->puede('admin.roles.crear');
    }

    public function update(User $usuario, Role $rol): bool
    {
        return $usuario->puede('admin.roles.editar') && ! $this->esProtegido($rol);
    }

    public function delete(User $usuario, Role $rol): bool
    {
        return $usuario->puede('admin.roles.eliminar') && ! $this->esProtegido($rol);
    }

    private function esProtegido(Role $rol): bool
    {
        return $rol->name === CatalogoPermisos::ROL_SUPER_ADMIN;
    }
}
