<?php

namespace App\Filament\Cliente\Resources\Propiedades;

use App\Enums\EstadoPropiedad;
use App\Enums\Operacion;
use App\Enums\TipoPropiedad;
use App\Filament\Cliente\Resources\Propiedades\Pages\CrearPropiedad;
use App\Filament\Cliente\Resources\Propiedades\Pages\EditarPropiedad;
use App\Filament\Cliente\Resources\Propiedades\Pages\ListarPropiedades;
use App\Filament\Cliente\Resources\Propiedades\Pages\VerPropiedad;
use App\Filament\Esquemas\FichaPropiedad;
use App\Filament\Esquemas\FormularioPropiedad;
use App\Models\Propiedad;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\Layout\Split;
use Filament\Tables\Columns\Layout\Stack;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * Propiedades del cliente, mostradas como tarjetas (cómodas en teléfonos).
 *
 * Filament agrega solo el filtro "corredora_id = corredora activa".
 * Permisos: cliente.propiedades.* (ver PropiedadPolicy).
 */
class PropiedadResource extends Resource
{
    protected static ?string $model = Propiedad::class;

    protected static ?string $slug = 'propiedades';

    protected static ?string $modelLabel = 'propiedad';

    protected static ?string $pluralModelLabel = 'propiedades';

    protected static ?string $recordTitleAttribute = 'titulo';

    protected static ?string $tenantOwnershipRelationshipName = 'corredora';

    protected static ?string $tenantRelationshipName = 'propiedades';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-home-modern';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return FormularioPropiedad::configurar($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return FichaPropiedad::configurar($schema);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['portada', 'comuna']))
            ->contentGrid(['sm' => 2, 'xl' => 3])
            ->defaultSort('created_at', 'desc')
            ->columns([
                Stack::make([
                    ImageColumn::make('portada.ruta')
                        ->disk('public')
                        ->defaultImageUrl(asset('images/sin-foto.svg'))
                        ->extraAttributes(['class' => 'ci-portada'])
                        ->imageHeight('11rem')
                        ->imageWidth('100%'),
                    Split::make([
                        TextColumn::make('operacion')->badge()->grow(false),
                        TextColumn::make('estado')->badge()->grow(false),
                    ])->extraAttributes(['class' => 'ci-etiquetas']),
                    TextColumn::make('valor')->size('lg')->weight(FontWeight::Bold)->sortable()
                        ->formatStateUsing(fn (Propiedad $record): string => $record->valorFormateado()),
                    TextColumn::make('titulo')->label('Título')->weight(FontWeight::Medium)->searchable()->wrap(),
                    TextColumn::make('direccion')->label('Dirección')->color('gray')->icon('heroicon-m-map-pin')->searchable()->wrap()
                        ->formatStateUsing(fn (Propiedad $record): string => $record->direccionCompleta()),
                    TextColumn::make('codigo')->label('Código')->color('gray')->size('xs')->searchable(),
                    TextColumn::make('created_at')->label('Fecha de ingreso')->sortable()->hidden(),
                ])->space(2),
            ])
            ->filters([
                SelectFilter::make('operacion')->label('Calificación')->options(Operacion::class),
                SelectFilter::make('estado')->options(EstadoPropiedad::class),
                SelectFilter::make('tipo')->options(TipoPropiedad::class),
            ])
            ->recordActions([ViewAction::make(), EditAction::make()])
            ->emptyStateHeading('Aún no hay propiedades')
            ->emptyStateDescription('Agrega la primera propiedad de esta corredora.');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListarPropiedades::route('/'),
            'create' => CrearPropiedad::route('/crear'),
            'view' => VerPropiedad::route('/{record}'),
            'edit' => EditarPropiedad::route('/{record}/editar'),
        ];
    }
}
