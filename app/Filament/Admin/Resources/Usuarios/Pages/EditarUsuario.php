<?php

namespace App\Filament\Admin\Resources\Usuarios\Pages;

use App\Filament\Acciones\AccionesUsuario;
use App\Filament\Admin\Resources\Usuarios\UsuarioResource;
use App\Filament\Concerns\GuardaPermisosUsuario;
use App\Filament\Esquemas\MatrizPermisos;
use App\Models\User;
use Filament\Resources\Pages\EditRecord;

/** Edita los datos, roles, permisos y corredoras de un usuario. */
class EditarUsuario extends EditRecord
{
    use GuardaPermisosUsuario;

    protected static string $resource = UsuarioResource::class;

    protected function getHeaderActions(): array
    {
        return [
            AccionesUsuario::bloquear(),
            AccionesUsuario::desbloquear(),
            ...UsuarioResource::accionesEliminar(),
        ];
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        /** @var User $usuario */
        $usuario = $this->getRecord();

        return [
            ...$data,
            'rol_ids' => $usuario->roles->pluck('id')->all(),
            'matriz' => MatrizPermisos::aFormulario($usuario->permissions->pluck('name')),
        ];
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        return $this->separarPermisos($data);
    }

    protected function afterSave(): void
    {
        $this->guardarPermisos();
    }
}
