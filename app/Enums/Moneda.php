<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * Moneda del valor de arriendo o venta.
 * Relacionado con: columna propiedades.moneda.
 */
enum Moneda: string implements HasLabel
{
    case Peso = 'CLP';
    case Uf = 'UF';

    public function getLabel(): string
    {
        return match ($this) {
            self::Peso => 'Pesos (CLP)',
            self::Uf => 'UF',
        };
    }

    /**
     * Da formato chileno a un monto: $450.000 o UF 3.500,50.
     * Relacionado con: Propiedad::valorFormateado() y las tablas y fichas.
     */
    public function formatear(float|string|null $monto): string
    {
        if ($monto === null || $monto === '') {
            return '—';
        }

        $monto = (float) $monto;
        $decimales = floor($monto) === $monto ? 0 : 2;
        $numero = number_format($monto, $decimales, ',', '.');

        return $this === self::Uf ? "UF {$numero}" : "\${$numero}";
    }
}
