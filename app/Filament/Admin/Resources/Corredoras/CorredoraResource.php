<?php

namespace App\Filament\Admin\Resources\Corredoras;

use App\Enums\TipoCorredora;
use App\Filament\Acciones\AccionesCorredora;
use App\Filament\Admin\Resources\Corredoras\Pages\CrearCorredora;
use App\Filament\Admin\Resources\Corredoras\Pages\EditarCorredora;
use App\Filament\Admin\Resources\Corredoras\Pages\ListarCorredoras;
use App\Filament\Esquemas\FormularioCorredora;
use App\Models\Corredora;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

/**
 * Corredoras (tenants) de todos los usuarios.
 * Permisos: admin.corredoras.* (ver CorredoraPolicy).
 */
class CorredoraResource extends Resource
{
    protected static ?string $model = Corredora::class;

    protected static ?string $slug = 'corredoras';

    protected static ?string $modelLabel = 'corredora';

    protected static ?string $pluralModelLabel = 'corredoras';

    protected static ?string $recordTitleAttribute = 'nombre';

    protected static string|\UnitEnum|null $navigationGroup = 'Inmuebles';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-building-office-2';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            Section::make('Usuario que la administra')
                // Después de creada se cambia con el botón "Cambiar usuario".
                ->visibleOn('create')
                ->schema([AccionesCorredora::campoUsuario()]),
            Section::make('Datos de la corredora')
                ->columns(['default' => 1, 'md' => 2])
                ->schema(FormularioCorredora::campos()),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with('usuario')->withCount('propiedades'))
            ->stackedOnMobile()
            ->defaultSort('nombre')
            ->columns([
                TextColumn::make('nombre')->weight('bold')->searchable()->sortable(),
                TextColumn::make('tipo')->badge(),
                TextColumn::make('usuario.name')->label('Usuario')->description(fn (Corredora $record): ?string => $record->usuario?->email)->searchable(),
                TextColumn::make('propiedades_count')->label('Propiedades')->sortable(),
                IconColumn::make('activa')->label('Acceso')->boolean(),
            ])
            ->filters([
                SelectFilter::make('tipo')->options(TipoCorredora::class),
                SelectFilter::make('user_id')->label('Usuario')->relationship('usuario', 'name')->searchable()->preload(),
                TernaryFilter::make('activa')->label('Acceso')->trueLabel('Activas')->falseLabel('Bloqueadas')->placeholder('Todas'),
                TrashedFilter::make(),
            ])
            ->recordActions([
                EditAction::make(),
                ActionGroup::make([
                    AccionesCorredora::reasignar(),
                    AccionesCorredora::bloquear(),
                    AccionesCorredora::desbloquear(),
                    ...self::accionesEliminar(),
                ]),
            ]);
    }

    /** @return array<int, DeleteAction|RestoreAction|ForceDeleteAction> */
    public static function accionesEliminar(): array
    {
        return [
            DeleteAction::make()->modalDescription('El usuario ya no verá esta corredora. Puedes restaurarla después.'),
            RestoreAction::make(),
            ForceDeleteAction::make()->modalDescription('Se borrarán para siempre la corredora, sus propiedades y sus fotos.'),
        ];
    }

    /** Permite abrir también corredoras eliminadas para restaurarlas. */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->withoutGlobalScope(SoftDeletingScope::class);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListarCorredoras::route('/'),
            'create' => CrearCorredora::route('/crear'),
            'edit' => EditarCorredora::route('/{record}/editar'),
        ];
    }
}
