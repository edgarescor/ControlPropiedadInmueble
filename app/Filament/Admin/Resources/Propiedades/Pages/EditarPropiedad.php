<?php

namespace App\Filament\Admin\Resources\Propiedades\Pages;

use App\Filament\Admin\Resources\Propiedades\PropiedadResource;
use App\Filament\Concerns\GuardaFotosPropiedad;
use App\Models\Propiedad;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

/** Edita cualquier propiedad y permite moverla a otra corredora. */
class EditarPropiedad extends EditRecord
{
    use GuardaFotosPropiedad;

    protected static string $resource = PropiedadResource::class;

    protected function getHeaderActions(): array
    {
        return [ViewAction::make(), ...PropiedadResource::accionesEliminar()];
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        return [...$data, 'fotos_rutas' => $this->getRecord()->fotos_rutas];
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        return $this->separarFotos($data);
    }

    /** Si cambia la corredora, Propiedad::saving() actualiza también el usuario. */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        /** @var Propiedad $record */
        $record->fill($data);
        $record->corredora()->associate($data['corredora_id']);
        $record->save();

        return $record;
    }

    protected function afterSave(): void
    {
        $this->guardarFotos();
    }
}
