<?php

namespace App\Filament\Cliente\Resources\Propiedades\Pages;

use App\Filament\Cliente\Resources\Propiedades\PropiedadResource;
use App\Filament\Concerns\GuardaFotosPropiedad;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

/** Edita una propiedad de la corredora activa. */
class EditarPropiedad extends EditRecord
{
    use GuardaFotosPropiedad;

    protected static string $resource = PropiedadResource::class;

    protected function getHeaderActions(): array
    {
        return [ViewAction::make(), DeleteAction::make()];
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        return [...$data, 'fotos_rutas' => $this->getRecord()->fotos_rutas];
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        return $this->separarFotos($data);
    }

    protected function afterSave(): void
    {
        $this->guardarFotos();
    }
}
