<?php

namespace App\Filament\Admin\Resources\Roles\Pages;

use App\Filament\Admin\Resources\Roles\RolResource;
use App\Filament\Esquemas\MatrizPermisos;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Spatie\Permission\Models\Role;

/** Edita un rol. Los cambios rigen de inmediato para todos sus usuarios. */
class EditarRol extends EditRecord
{
    protected static string $resource = RolResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        /** @var Role $rol */
        $rol = $this->getRecord();

        return [...$data, 'matriz' => MatrizPermisos::aFormulario($rol->permissions->pluck('name'))];
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        /** @var Role $record */
        $record->update(['name' => $data['name']]);

        return $record->syncPermissions(MatrizPermisos::aPermisos($data['matriz'] ?? []));
    }
}
