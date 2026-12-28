<?php

namespace App\Filament\Cliente\Resources\Propiedades\Pages;

use App\Filament\Cliente\Resources\Propiedades\PropiedadResource;
use App\Filament\Concerns\GuardaFotosPropiedad;
use App\Models\Propiedad;
use Filament\Facades\Filament;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

/** Registra una propiedad en la corredora activa. */
class CrearPropiedad extends CreateRecord
{
    use GuardaFotosPropiedad;

    protected static string $resource = PropiedadResource::class;

    protected static bool $canCreateAnother = false;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        return $this->separarFotos($data);
    }

    /**
     * Asocia la corredora antes de guardar, porque Propiedad::saving() la
     * necesita para copiar el usuario.
     */
    protected function handleRecordCreation(array $data): Model
    {
        $propiedad = new Propiedad($data);
        $propiedad->corredora()->associate(Filament::getTenant());
        $propiedad->save();

        return $propiedad;
    }

    protected function afterCreate(): void
    {
        $this->guardarFotos();
    }
}
