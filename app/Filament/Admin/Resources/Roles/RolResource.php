<?php

namespace App\Filament\Admin\Resources\Roles;

use App\Filament\Admin\Resources\Roles\Pages\CrearRol;
use App\Filament\Admin\Resources\Roles\Pages\EditarRol;
use App\Filament\Admin\Resources\Roles\Pages\ListarRoles;
use App\Filament\Esquemas\MatrizPermisos;
use App\Support\CatalogoPermisos;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Spatie\Permission\Models\Role;

/**
 * Roles y sus permisos por sección.
 * Permisos: admin.roles.* (ver RolPolicy). Tablas: `roles` y `role_has_permissions`.
 */
class RolResource extends Resource
{
    protected static ?string $model = Role::class;

    protected static ?string $slug = 'roles';

    protected static ?string $modelLabel = 'rol';

    protected static ?string $pluralModelLabel = 'roles';

    protected static ?string $navigationLabel = 'Roles y permisos';

    protected static ?string $recordTitleAttribute = 'name';

    protected static string|\UnitEnum|null $navigationGroup = 'Accesos';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-shield-check';

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            Section::make()->schema([
                TextInput::make('name')->label('Nombre del rol')->maxLength(125)->unique(ignoreRecord: true)->required(),
            ]),
            ...MatrizPermisos::componentes(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->withCount(['permissions', 'users']))
            ->stackedOnMobile()
            ->defaultSort('name')
            ->columns([
                TextColumn::make('name')->label('Rol')->weight('bold')->searchable(),
                TextColumn::make('permissions_count')->label('Permisos')
                    ->formatStateUsing(fn (Role $record, int $state): string => $record->name === CatalogoPermisos::ROL_SUPER_ADMIN ? 'Todos' : (string) $state),
                TextColumn::make('users_count')->label('Usuarios'),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()->modalDescription('Los usuarios con este rol perderán los permisos que les daba.'),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListarRoles::route('/'),
            'create' => CrearRol::route('/crear'),
            'edit' => EditarRol::route('/{record}/editar'),
        ];
    }
}
