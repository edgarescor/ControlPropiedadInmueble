<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Spatie\Permission\Models\Role;

/**
 * Decide qué roles puede entregar cada administrador.
 *
 *  - Super Administrador: todos.
 *  - Con admin.permisos.asignar: todos menos Super Administrador.
 *  - Sin ese permiso: solo roles sin permisos del panel de administrador,
 *    para que pueda crear clientes pero no otros administradores.
 *
 * Relacionado con: el campo "roles" de UsuarioResource.
 */
final class RolesAsignables
{
    /** @return array<int, string> id => nombre */
    public static function para(User $administrador): array
    {
        return Role::query()
            ->when(! $administrador->esSuperAdmin(), fn (Builder $q) => $q->where('name', '!=', CatalogoPermisos::ROL_SUPER_ADMIN))
            ->when(! $administrador->puede('admin.permisos.asignar'), fn (Builder $q) => $q
                ->whereDoesntHave('permissions', fn (Builder $p) => $p->where('name', 'like', 'admin.%')))
            ->orderBy('name')
            ->pluck('name', 'id')
            ->all();
    }
}
