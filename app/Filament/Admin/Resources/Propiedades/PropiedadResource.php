<?php

namespace App\Filament\Admin\Resources\Propiedades;

use App\Enums\EstadoPropiedad;
use App\Enums\Operacion;
use App\Enums\TipoPropiedad;
use App\Filament\Admin\Resources\Propiedades\Pages\CrearPropiedad;
use App\Filament\Admin\Resources\Propiedades\Pages\EditarPropiedad;
use App\Filament\Admin\Resources\Propiedades\Pages\ListarPropiedades;
use App\Filament\Admin\Resources\Propiedades\Pages\VerPropiedad;
use App\Filament\Esquemas\FichaPropiedad;
use App\Filament\Esquemas\FormularioPropiedad;
use App\Models\Propiedad;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

/**
 * Propiedades de todas las corredoras.
 * Permisos: admin.propiedades.* (ver PropiedadPolicy).
 */
class PropiedadResource extends Resource
{
    protected static ?string $model = Propiedad::class;

    protected static ?string $slug = 'propiedades';

    protected static ?string $modelLabel = 'propiedad';

    protected static ?string $pluralModelLabel = 'propiedades';

    protected static ?string $recordTitleAttribute = 'titulo';

    protected static string|\UnitEnum|null $navigationGroup = 'Inmuebles';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-home-modern';

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return FormularioPropiedad::configurar($schema, elegirCorredora: true);
    }

    public static function infolist(Schema $schema): Schema
    {
        return FichaPropiedad::configurar($schema, mostrarCorredora: true);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['portada', 'comuna', 'corredora', 'usuario']))
            ->stackedOnMobile()
            ->defaultSort('created_at', 'desc')
            ->columns([
                ImageColumn::make('portada.ruta')->label('Foto')->disk('public')->defaultImageUrl(asset('images/sin-foto.svg'))
                    ->imageHeight(48)->imageWidth(72)->extraImgAttributes(['style' => 'border-radius:.5rem;object-fit:cover']),
                TextColumn::make('titulo')->label('Propiedad')->weight('bold')->searchable(['titulo', 'direccion', 'codigo'])->wrap()
                    ->description(fn (Propiedad $record): string => $record->direccionCompleta()),
                TextColumn::make('corredora.nombre')->label('Corredora')->searchable()
                    ->description(fn (Propiedad $record): ?string => $record->usuario?->name),
                TextColumn::make('operacion')->label('Calificación')->badge(),
                TextColumn::make('valor')->sortable()->formatStateUsing(fn (Propiedad $record): string => $record->valorFormateado()),
                TextColumn::make('estado')->badge(),
                TextColumn::make('created_at')->label('Ingreso')->date('d-m-Y')->sortable()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('corredora_id')->label('Corredora')->relationship('corredora', 'nombre')->searchable()->preload(),
                SelectFilter::make('operacion')->label('Calificación')->options(Operacion::class),
                SelectFilter::make('estado')->options(EstadoPropiedad::class),
                SelectFilter::make('tipo')->options(TipoPropiedad::class),
                TrashedFilter::make(),
            ])
            ->recordActions([
                ViewAction::make(),
                ActionGroup::make([EditAction::make(), ...self::accionesEliminar()]),
            ]);
    }

    /** @return array<int, DeleteAction|RestoreAction|ForceDeleteAction> */
    public static function accionesEliminar(): array
    {
        return [
            DeleteAction::make(),
            RestoreAction::make(),
            ForceDeleteAction::make()->modalDescription('Se borrarán para siempre la propiedad y sus fotos.'),
        ];
    }

    /** Permite abrir también propiedades eliminadas para restaurarlas. */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->withoutGlobalScope(SoftDeletingScope::class);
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
