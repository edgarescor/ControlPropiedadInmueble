<?php

namespace App\Filament\Esquemas;

use App\Enums\Moneda;
use App\Models\Propiedad;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;

/**
 * Ficha de solo lectura de una propiedad, usada en ambos paneles.
 * Relacionado con: las páginas VerPropiedad y las vistas
 * galeria-fotos.blade.php y mapa.blade.php.
 */
class FichaPropiedad
{
    public static function configurar(Schema $schema, bool $mostrarCorredora = false): Schema
    {
        return $schema->columns(1)->components([
            Section::make('Fotos')
                ->schema([
                    View::make('filament.galeria-fotos')
                        ->viewData(fn (Propiedad $record): array => ['fotos' => $record->fotos, 'titulo' => $record->titulo]),
                ])
                ->visible(fn (Propiedad $record): bool => $record->fotos->isNotEmpty()),

            Section::make('Datos principales')
                ->columns(['default' => 2, 'md' => 4])
                ->schema([
                    TextEntry::make('codigo')->label('Código')->copyable(),
                    TextEntry::make('operacion')->label('Calificación')->badge(),
                    TextEntry::make('estado')->badge(),
                    TextEntry::make('tipo'),
                    TextEntry::make('corredora.nombre')->label('Corredora')->visible($mostrarCorredora),
                    TextEntry::make('usuario.name')->label('Usuario')->visible($mostrarCorredora),
                    TextEntry::make('descripcion')->label('Descripción')->placeholder('Sin descripción')->columnSpanFull(),
                ]),

            Section::make('Valores')
                ->columns(['default' => 1, 'sm' => 2, 'md' => 4])
                ->schema([
                    TextEntry::make('valor')->weight('bold')->size('lg')
                        ->state(fn (Propiedad $record): string => $record->valorFormateado()),
                    TextEntry::make('valor_gastos_comunes')->label('Gastos comunes')->placeholder('No tiene')
                        ->formatStateUsing(fn ($state): string => Moneda::Peso->formatear($state).' al mes'),
                    TextEntry::make('valor_contribuciones')->label('Contribuciones')->placeholder('No aplica')
                        ->formatStateUsing(fn ($state): string => Moneda::Peso->formatear($state).' por trimestre'),
                    TextEntry::make('rol_avaluo')->label('Rol de avalúo')->placeholder('—'),
                ]),

            Section::make('Características')
                ->columns(['default' => 2, 'md' => 5])
                ->schema([
                    TextEntry::make('dormitorios')->placeholder('—'),
                    TextEntry::make('banos')->label('Baños')->placeholder('—'),
                    TextEntry::make('estacionamientos')->placeholder('—'),
                    TextEntry::make('superficie_util')->label('Superficie útil')->placeholder('—')
                        ->formatStateUsing(fn ($state): string => CampoDecimal::mostrar($state).' m²'),
                    TextEntry::make('superficie_total')->label('Superficie total')->placeholder('—')
                        ->formatStateUsing(fn ($state): string => CampoDecimal::mostrar($state).' m²'),
                ]),

            Section::make('Ubicación')->schema([
                TextEntry::make('direccion')->hiddenLabel()->icon('heroicon-o-map-pin')
                    ->state(fn (Propiedad $record): string => $record->direccionCompleta().', '.$record->comuna->region->nombre),
                View::make('filament.mapa')
                    ->viewData(fn (Propiedad $record): array => ['puntos' => [self::punto($record)]])
                    ->visible(fn (Propiedad $record): bool => $record->latitud !== null && $record->longitud !== null),
            ]),
        ]);
    }

    /**
     * Datos de un marcador del mapa. Relacionado con: public/js/mapas.js.
     *
     * @return array<string, mixed>
     */
    public static function punto(Propiedad $propiedad, ?string $enlace = null): array
    {
        return [
            'latitud' => $propiedad->latitud,
            'longitud' => $propiedad->longitud,
            'titulo' => $propiedad->titulo,
            'detalle' => $propiedad->operacion->getLabel().' · '.$propiedad->valorFormateado(),
            'direccion' => $propiedad->direccionCompleta(),
            'enlace' => $enlace,
        ];
    }
}
