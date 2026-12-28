<?php

namespace App\Filament\Concerns;

use App\Filament\Esquemas\MatrizPermisos;
use App\Models\User;

/**
 * Guarda roles y permisos adicionales al crear o editar un usuario.
 *
 * Los campos "rol_ids" y "matriz" no son columnas de `users`: se separan antes
 * de guardar y se escriben en `model_has_roles` y `model_has_permissions`.
 * Si un campo está oculto por falta de permiso, no llega y no se modifica nada.
 */
trait GuardaPermisosUsuario
{
    /** @var array<int|string>|null */
    private ?array $rolIds = null;

    /** @var array<string, array<string>|null>|null */
    private ?array $matriz = null;

    /**
     * @param  array<string, mixed>  $datos
     * @return array<string, mixed>
     */
    protected function separarPermisos(array $datos): array
    {
        $this->rolIds = $datos['rol_ids'] ?? null;
        $this->matriz = $datos['matriz'] ?? null;
        unset($datos['rol_ids'], $datos['matriz']);

        return $datos;
    }

    protected function guardarPermisos(): void
    {
        /** @var User $usuario */
        $usuario = $this->getRecord();

        if ($this->rolIds !== null) {
            $usuario->syncRoles(array_map('intval', $this->rolIds));
        }

        if ($this->matriz !== null) {
            $usuario->syncPermissions(MatrizPermisos::aPermisos($this->matriz));
        }
    }
}
