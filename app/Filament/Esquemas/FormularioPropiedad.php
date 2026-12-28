<?php

namespace App\Filament\Esquemas;

use App\Enums\EstadoPropiedad;
use App\Enums\Moneda;
use App\Enums\Operacion;
use App\Enums\TipoPropiedad;
use App\Models\Comuna;
use App\Models\Corredora;
use App\Models\Propiedad;
use App\Models\Region;
use App\Services\Geocodificador;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ToggleButtons;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Illuminate\Validation\Rules\Unique;

/**
 * Formulario de propiedades compartido por el panel de clientes y el de
 * administrador, para que ambos tengan siempre los mismos campos.
 *
 * RELACIONADO CON:
 *  - Tabla `propiedades` (los campos llevan el nombre de su columna).
 *  - GuardaFotosPropiedad, que guarda el campo "fotos_rutas".
 *  - resources/views/filament/selector-mapa.blade.php y public/js/mapas.js.
 */
class FormularioPropiedad
{
    /**
     * @param  bool  $elegirCorredora  true en el panel admin, donde no hay una corredora activa.
     */
    public static function configurar(Schema $schema, bool $elegirCorredora = false): Schema
    {
        return $schema->columns(1)->components([
            self::seccionCorredora()->visible($elegirCorredora),
            self::seccionDatos(),
            self::seccionValores(),
            self::seccionUbicacion(),
            self::seccionCaracteristicas(),
            self::seccionFotos(),
        ]);
    }

    /** Solo para el administrador: a qué corredora (y por lo tanto usuario) pertenece. */
    private static function seccionCorredora(): Section
    {
        return Section::make('Pertenece a')->schema([
            Select::make('corredora_id')
                ->label('Corredora')
                ->helperText('La propiedad queda asociada al usuario de esta corredora.')
                ->options(fn (): array => Corredora::with('usuario')->orderBy('nombre')->get()
                    ->mapWithKeys(fn (Corredora $c): array => [$c->id => "{$c->nombre} · {$c->usuario?->name}"])->all())
                ->searchable()
                ->required(),
        ]);
    }

    private static function seccionDatos(): Section
    {
        return Section::make('Datos principales')
            ->columns(['default' => 1, 'md' => 2])
            ->schema([
                ToggleButtons::make('operacion')
                    ->label('Calificación')
                    ->options(Operacion::class)
                    ->icons(['arriendo' => 'heroicon-o-key', 'venta' => 'heroicon-o-banknotes'])
                    ->colors(['arriendo' => 'primary', 'venta' => 'primary'])
                    ->default(Operacion::Arriendo)
                    ->inline()
                    ->live()
                    ->required(),
                Select::make('estado')
                    ->options(EstadoPropiedad::class)
                    ->default(EstadoPropiedad::Disponible)
                    ->selectablePlaceholder(false)
                    ->required(),
                TextInput::make('titulo')
                    ->label('Título')
                    ->placeholder('Departamento luminoso cerca del metro')
                    ->maxLength(150)
                    ->required()
                    ->columnSpanFull(),
                Select::make('tipo')
                    ->label('Tipo de propiedad')
                    ->options(TipoPropiedad::class)
                    ->required(),
                TextInput::make('codigo')
                    ->label('Código interno')
                    ->helperText('Si lo dejas vacío se genera uno.')
                    ->maxLength(30)
                    // El código no se repite dentro de la misma corredora.
                    ->unique(ignoreRecord: true, modifyRuleUsing: fn (Unique $rule, Get $get): Unique => $rule
                        ->where('corredora_id', Filament::getTenant()?->getKey() ?? $get('corredora_id'))),
                Textarea::make('descripcion')
                    ->label('Descripción')
                    ->rows(4)
                    ->maxLength(5000)
                    ->columnSpanFull(),
            ]);
    }

    private static function seccionValores(): Section
    {
        return Section::make('Valores')
            ->columns(['default' => 1, 'md' => 2])
            ->schema([
                Select::make('moneda')
                    ->options(Moneda::class)
                    ->default(Moneda::Peso)
                    ->selectablePlaceholder(false)
                    ->live()
                    ->required(),
                CampoDecimal::make('valor', 'Valor')
                    ->label(fn (Get $get): string => self::esVenta($get) ? 'Precio de venta' : 'Arriendo mensual')
                    ->prefix(fn (Get $get): string => self::esUf($get) ? 'UF' : '$')
                    ->required(),
                CampoDecimal::make('valor_gastos_comunes', 'Gastos comunes')
                    ->prefix('$')
                    ->helperText('Valor mensual en pesos. Déjalo vacío si no tiene.'),
                Toggle::make('aplica_contribuciones')
                    ->label('Paga contribuciones')
                    ->inline(false)
                    ->live(),
                CampoDecimal::make('valor_contribuciones', 'Contribuciones')
                    ->prefix('$')
                    ->helperText('Valor de cada cuota trimestral en pesos.')
                    ->visible(fn (Get $get): bool => (bool) $get('aplica_contribuciones'))
                    ->required(),
                TextInput::make('rol_avaluo')
                    ->label('Rol de avalúo (SII)')
                    ->placeholder('1234-56')
                    ->maxLength(20)
                    ->visible(fn (Get $get): bool => (bool) $get('aplica_contribuciones')),
            ]);
    }

    private static function seccionUbicacion(): Section
    {
        return Section::make('Ubicación')
            ->columns(['default' => 1, 'md' => 2])
            ->schema([
                // La región no se guarda: solo filtra las comunas.
                Select::make('region_id')
                    ->label('Región')
                    ->options(fn (): array => Region::orderBy('orden')->pluck('nombre', 'id')->all())
                    ->afterStateHydrated(fn (Select $component, ?Propiedad $record) => $component->state($record?->comuna?->region_id))
                    ->afterStateUpdated(fn (Set $set) => $set('comuna_id', null))
                    ->live()
                    ->dehydrated(false)
                    ->required(),
                Select::make('comuna_id')
                    ->label('Comuna')
                    ->options(fn (Get $get): array => Comuna::where('region_id', $get('region_id'))->orderBy('nombre')->pluck('nombre', 'id')->all())
                    ->disabled(fn (Get $get): bool => blank($get('region_id')))
                    ->searchable()
                    ->required(),
                TextInput::make('direccion')
                    ->label('Calle y número')
                    ->maxLength(255)
                    ->required(),
                TextInput::make('complemento')
                    ->label('Depto., oficina o referencia')
                    ->maxLength(100),
                Actions::make([self::accionBuscarDireccion()])->columnSpanFull(),
                View::make('filament.selector-mapa')->columnSpanFull(),
                TextInput::make('latitud')->numeric()->minValue(-90)->maxValue(90)->requiredWith('longitud'),
                TextInput::make('longitud')->numeric()->minValue(-180)->maxValue(180)->requiredWith('latitud'),
            ]);
    }

    private static function seccionCaracteristicas(): Section
    {
        return Section::make('Características')
            ->columns(['default' => 2, 'md' => 3])
            ->collapsible()
            ->schema([
                self::cantidad('dormitorios', 'Dormitorios'),
                self::cantidad('banos', 'Baños'),
                self::cantidad('estacionamientos', 'Estacionamientos'),
                CampoDecimal::make('superficie_util', 'Superficie útil', 99_999_999)->suffix('m²'),
                CampoDecimal::make('superficie_total', 'Superficie total', 9_999_999_999)->suffix('m²'),
            ]);
    }

    private static function seccionFotos(): Section
    {
        return Section::make('Fotos')
            ->description('La primera foto es la portada. Arrástralas para cambiar el orden.')
            ->schema([
                FileUpload::make('fotos_rutas')
                    ->hiddenLabel()
                    ->multiple()
                    ->image()
                    ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                    ->disk('public')
                    ->directory('propiedades')
                    ->visibility('public')
                    ->reorderable()
                    ->appendFiles()
                    ->openable()
                    ->panelLayout('grid')
                    ->maxFiles(20)
                    ->maxSize(8192)
                    // Reduce la foto en el teléfono antes de subirla para ahorrar datos.
                    ->automaticallyResizeImagesMode('contain')
                    ->automaticallyResizeImagesToWidth('1600')
                    ->automaticallyResizeImagesToHeight('1600')
                    ->automaticallyUpscaleImagesWhenResizing(false)
                    // Rechaza rutas que no sean de esta propiedad (ver Propiedad::fotosRutas).
                    ->preventFilePathTampering(),
            ]);
    }

    /** Ubica el marcador según la dirección escrita. Relacionado con: Geocodificador. */
    private static function accionBuscarDireccion(): Action
    {
        return Action::make('buscarDireccion')
            ->label('Buscar dirección en el mapa')
            ->icon('heroicon-o-magnifying-glass')
            ->color('gray')
            ->action(function (Get $get, Set $set, Geocodificador $geocodificador): void {
                $comuna = Comuna::with('region')->find($get('comuna_id'));

                if (blank($get('direccion')) || ! $comuna) {
                    Notification::make()->title('Completa la comuna y la calle primero')->warning()->send();

                    return;
                }

                $punto = $geocodificador->buscar("{$get('direccion')}, {$comuna->nombre}, {$comuna->region->nombre}, Chile");

                if (! $punto) {
                    Notification::make()
                        ->title('No encontramos esa dirección')
                        ->body('Toca el mapa para marcar el punto a mano.')
                        ->warning()
                        ->send();

                    return;
                }

                $set('latitud', $punto['latitud']);
                $set('longitud', $punto['longitud']);
            });
    }

    private static function cantidad(string $nombre, string $etiqueta): TextInput
    {
        return TextInput::make($nombre)->label($etiqueta)->integer()->minValue(0)->maxValue(99);
    }

    private static function esVenta(Get $get): bool
    {
        return in_array($get('operacion'), [Operacion::Venta, Operacion::Venta->value], true);
    }

    private static function esUf(Get $get): bool
    {
        return in_array($get('moneda'), [Moneda::Uf, Moneda::Uf->value], true);
    }
}
