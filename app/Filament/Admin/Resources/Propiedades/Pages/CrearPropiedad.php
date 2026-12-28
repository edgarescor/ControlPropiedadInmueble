<?php

namespace App\Filament\Admin\Resources\Propiedades\Pages;

use App\Filament\Admin\Resources\Propiedades\PropiedadResource;
use App\Filament\Concerns\GuardaFotosPropiedad;
use App\Models\Propiedad;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

/** Registra una propiedad en la corredora que elija el administrador. */
class CrearPropiedad extends CreateRecord
{
    use GuardaFotosPropiedad;

    protected static string $resource = PropiedadResource::class;

    protected static bool $canCreateAnother = false;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        return $this->separarFotos($data);
    }

    /** corredora_id no se asigna en masa; el usuario lo copia Propiedad::saving(). */
    protected function handleRecordCreation(array $data): Model
    {
        $propiedad = new Propiedad($data);
        $propiedad->corredora()->associate($data['corredora_id']);
        $propiedad->save();

        return $propiedad;
    }

    protected function afterCreate(): void
    {
        $this->guardarFotos();
    }
}
