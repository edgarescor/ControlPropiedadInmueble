<?php

namespace App\Filament\Admin\Resources\Propiedades\Pages;

use App\Filament\Admin\Resources\Propiedades\PropiedadResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

/** Ficha de una propiedad. */
class VerPropiedad extends ViewRecord
{
    protected static string $resource = PropiedadResource::class;

    protected function getHeaderActions(): array
    {
        return [EditAction::make()];
    }
}
