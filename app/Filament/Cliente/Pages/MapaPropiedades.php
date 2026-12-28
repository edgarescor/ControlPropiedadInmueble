<?php

namespace App\Filament\Cliente\Pages;

use App\Filament\Cliente\Resources\Propiedades\PropiedadResource;
use App\Filament\Esquemas\FichaPropiedad;
use App\Models\Corredora;
use App\Models\Propiedad;
use Filament\Facades\Filament;
use Filament\Pages\Page;

/**
 * Mapa con todas las propiedades de la corredora activa.
 * Permiso: cliente.mapa.ver. Vista: filament/mapa-propiedades.blade.php.
 */
class MapaPropiedades extends Page
{
    protected static ?string $title = 'Mapa';

    protected static ?string $slug = 'mapa';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-map';

    protected static ?int $navigationSort = 2;

    protected string $view = 'filament.mapa-propiedades';

    public static function canAccess(): bool
    {
        return auth()->user()->puede('cliente.mapa.ver');
    }

    protected function getViewData(): array
    {
        /** @var Corredora $corredora */
        $corredora = Filament::getTenant();
        $puedeVer = auth()->user()->puede('cliente.propiedades.ver');

        return [
            'sinUbicacion' => $corredora->propiedades()->whereNull('latitud')->count(),
            'puntos' => $corredora->propiedades()->with('comuna')->whereNotNull('latitud')->whereNotNull('longitud')->get()
                ->map(fn (Propiedad $p): array => FichaPropiedad::punto(
                    $p,
                    $puedeVer ? PropiedadResource::getUrl('view', ['record' => $p]) : null,
                ))->all(),
        ];
    }
}
