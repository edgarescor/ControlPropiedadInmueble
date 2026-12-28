<?php

namespace App\Filament\Admin\Resources\Corredoras\Pages;

use App\Filament\Admin\Resources\Corredoras\CorredoraResource;
use App\Models\Corredora;
use App\Models\User;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

/** Crea una corredora para el usuario elegido. */
class CrearCorredora extends CreateRecord
{
    protected static string $resource = CorredoraResource::class;

    protected static bool $canCreateAnother = false;

    /** user_id no se asigna en masa, por eso se guarda desde la relación. */
    protected function handleRecordCreation(array $data): Model
    {
        return User::findOrFail($data['user_id'])->corredoras()->save(new Corredora($data));
    }
}
