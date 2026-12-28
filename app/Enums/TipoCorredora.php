<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * Distingue una empresa de corretaje de la cartera propia de un dueño.
 * Relacionado con: columna corredoras.tipo.
 */
enum TipoCorredora: string implements HasColor, HasLabel
{
    case Corredora = 'corredora';
    case Particular = 'particular';

    public function getLabel(): string
    {
        return match ($this) {
            self::Corredora => 'Corredora de propiedades',
            self::Particular => 'Propiedades propias',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Corredora => 'primary',
            self::Particular => 'gray',
        };
    }
}
