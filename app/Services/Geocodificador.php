<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Convierte una dirección en coordenadas con Nominatim (OpenStreetMap).
 *
 * Es gratuito y no necesita clave, pero su política de uso permite como máximo
 * una consulta por segundo, así que solo se llama al pulsar el botón
 * "Buscar dirección en el mapa". Relacionado con: FormularioPropiedad.
 */
class Geocodificador
{
    /**
     * @return array{latitud: float, longitud: float}|null null si no hay resultado o el servicio falla.
     */
    public function buscar(string $direccion): ?array
    {
        $clave = 'geocodificador:'.md5(mb_strtolower($direccion));

        if ($guardado = Cache::get($clave)) {
            return $guardado;
        }

        try {
            $resultado = Http::timeout(8)
                ->withUserAgent(config('app.name').' ('.config('app.url').')')
                ->get('https://nominatim.openstreetmap.org/search', [
                    'q' => $direccion,
                    'format' => 'jsonv2',
                    'limit' => 1,
                    'countrycodes' => 'cl',
                ])
                ->throw()
                ->json('0');
        } catch (Throwable $error) {
            report($error);

            return null;
        }

        if (! isset($resultado['lat'], $resultado['lon'])) {
            return null;
        }

        $punto = [
            'latitud' => round((float) $resultado['lat'], 7),
            'longitud' => round((float) $resultado['lon'], 7),
        ];

        Cache::put($clave, $punto, now()->addDays(7));

        return $punto;
    }
}
