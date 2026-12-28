<?php

namespace App\Filament\Esquemas;

use App\Enums\TipoCorredora;
use App\Rules\Rut;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\TextInput;

/**
 * Campos de una corredora, compartidos por ambos paneles.
 * Relacionado con: tabla `corredoras`, CorredoraResource (admin),
 * RegistrarCorredora y EditarCorredora (cliente).
 */
class FormularioCorredora
{
    /** @return array<int, Radio|TextInput> */
    public static function campos(): array
    {
        return [
            Radio::make('tipo')
                ->label('¿Qué vas a administrar?')
                ->options([
                    TipoCorredora::Corredora->value => 'Propiedades de una corredora',
                    TipoCorredora::Particular->value => 'Mis propias propiedades (soy dueño)',
                ])
                ->default(TipoCorredora::Corredora->value)
                ->required()
                ->columnSpanFull(),
            TextInput::make('nombre')
                ->placeholder('Corredora Los Robles, o Mis propiedades')
                ->maxLength(150)
                ->required()
                ->columnSpanFull(),
            TextInput::make('rut')
                ->label('RUT')
                ->placeholder('76.543.210-3')
                ->maxLength(12)
                ->rule(new Rut)
                ->dehydrateStateUsing(fn (?string $state): ?string => filled($state) ? Rut::normalizar($state) : null),
            TextInput::make('telefono')->label('Teléfono')->tel()->maxLength(30),
            TextInput::make('email')->label('Correo de contacto')->email()->maxLength(255),
            TextInput::make('direccion')->label('Dirección comercial')->maxLength(255),
        ];
    }
}
