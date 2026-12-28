<?php

namespace App\Filament\Admin\Resources\Roles\Pages;

use App\Filament\Admin\Resources\Roles\RolResource;
use App\Filament\Esquemas\MatrizPermisos;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Spatie\Permission\Models\Role;

/** Crea un rol con sus permisos. */
class CrearRol extends CreateRecord
{
    protected static string $resource = RolResource::class;

    protected static bool $canCreateAnother = false;

    protected function handleRecordCreation(array $data): Model
    {
        return Role::create(['name' => $data['name'], 'guard_name' => 'web'])
            ->syncPermissions(MatrizPermisos::aPermisos($data['matriz'] ?? []));
    }
}
