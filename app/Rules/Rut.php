<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Valida un RUT chileno con su dígito verificador (módulo 11).
 * Relacionado con: el campo RUT de FormularioCorredora.
 */
class Rut implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $rut = self::normalizar((string) $value);

        if (! preg_match('/^(\d{1,8})-([\dK])$/', $rut, $partes) || self::digito($partes[1]) !== $partes[2]) {
            $fail('El RUT ingresado no es válido.');
        }
    }

    /** Deja el RUT sin puntos y con guion: "76.543.210-3" => "76543210-3". */
    public static function normalizar(string $rut): string
    {
        $limpio = preg_replace('/[^0-9K]/', '', strtoupper($rut));

        return strlen($limpio) < 2 ? $limpio : substr($limpio, 0, -1).'-'.substr($limpio, -1);
    }

    /** Calcula el dígito verificador. */
    private static function digito(string $numero): string
    {
        $suma = 0;

        foreach (str_split(strrev($numero)) as $i => $cifra) {
            $suma += (int) $cifra * (2 + $i % 6);
        }

        $resto = 11 - $suma % 11;

        return match ($resto) {
            11 => '0',
            10 => 'K',
            default => (string) $resto,
        };
    }
}
