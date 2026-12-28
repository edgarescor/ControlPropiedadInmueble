<?php

namespace App\Filament\Cliente\Pages;

use App\Filament\Esquemas\FormularioCorredora;
use App\Models\Corredora;
use App\Models\User;
use Filament\Pages\Tenancy\RegisterTenant;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Model;

/**
 * Crea una corredora (tenant) para el usuario conectado.
 *
 * Aparece sola la primera vez que un cliente entra sin tener corredoras, y
 * después desde el selector de empresas. El permiso necesario es
 * cliente.corredoras.crear (ver CorredoraPolicy::create).
 */
class RegistrarCorredora extends RegisterTenant
{
    public static function getLabel(): string
    {
        return 'Agregar corredora';
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components(FormularioCorredora::campos());
    }

    /** El usuario dueño siempre es quien está conectado, nunca un dato del formulario. */
    protected function handleRegistration(array $data): Model
    {
        /** @var User $usuario */
        $usuario = auth()->user();

        return $usuario->corredoras()->save(new Corredora($data));
    }
}
