<?php

namespace App\Filament\Admin\Resources\Usuarios\Pages;

use App\Filament\Admin\Resources\Usuarios\UsuarioResource;
use App\Filament\Concerns\GuardaPermisosUsuario;
use Filament\Resources\Pages\CreateRecord;

/** Crea un usuario con su rol. Luego redirige a la edición para agregar corredoras. */
class CrearUsuario extends CreateRecord
{
    use GuardaPermisosUsuario;

    protected static string $resource = UsuarioResource::class;

    protected static bool $canCreateAnother = false;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        return $this->separarPermisos($data);
    }

    protected function afterCreate(): void
    {
        $this->guardarPermisos();
    }
}
