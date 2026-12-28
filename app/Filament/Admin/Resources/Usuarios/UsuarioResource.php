<?php

namespace App\Filament\Admin\Resources\Usuarios;

use App\Filament\Acciones\AccionesUsuario;
use App\Filament\Admin\Resources\Usuarios\Pages\CrearUsuario;
use App\Filament\Admin\Resources\Usuarios\Pages\EditarUsuario;
use App\Filament\Admin\Resources\Usuarios\Pages\ListarUsuarios;
use App\Filament\Admin\Resources\Usuarios\RelationManagers\CorredorasRelationManager;
use App\Filament\Esquemas\MatrizPermisos;
use App\Models\User;
use App\Support\RolesAsignables;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Validation\Rules\Password;

/**
 * Usuarios del sistema: crear, editar, bloquear, eliminar y dar permisos.
 *
 * Permisos: admin.usuarios.* y admin.permisos.asignar (ver UserPolicy).
 * Las corredoras del usuario se manejan en CorredorasRelationManager.
 */
class UsuarioResource extends Resource
{
    protected static ?string $model = User::class;

    protected static ?string $slug = 'usuarios';

    protected static ?string $modelLabel = 'usuario';

    protected static ?string $pluralModelLabel = 'usuarios';

    protected static ?string $recordTitleAttribute = 'name';

    protected static string|\UnitEnum|null $navigationGroup = 'Accesos';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-users';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            Section::make('Datos del usuario')->columns(['default' => 1, 'md' => 2])->schema([
                TextInput::make('name')->label('Nombre completo')->maxLength(255)->required(),
                TextInput::make('email')->label('Correo electrónico')->email()->maxLength(255)->unique(ignoreRecord: true)->required(),
                TextInput::make('telefono')->label('Teléfono')->tel()->maxLength(30),
                TextInput::make('password')->label('Contraseña')->password()->revealable()
                    ->autocomplete('new-password')
                    ->rule(Password::min(8))
                    ->required(fn (string $operation): bool => $operation === 'create')
                    ->helperText(fn (string $operation): ?string => $operation === 'edit' ? 'Déjala vacía para no cambiarla.' : null)
                    // En edición, una contraseña vacía no se guarda. El cifrado lo hace el modelo User.
                    ->dehydrated(fn (?string $state): bool => filled($state)),
            ]),

            Section::make('Rol')
                ->description('El rol define los permisos base del usuario.')
                ->visible(fn (?User $record): bool => self::puedeCambiarPermisos($record, soloRol: true))
                ->schema([
                    Select::make('rol_ids')
                        ->label('Roles')
                        ->multiple()
                        ->options(fn (): array => RolesAsignables::para(auth()->user()))
                        ->required(),
                ]),

            Section::make('Permisos adicionales')
                ->description('Se suman a los del rol, solo para este usuario. Para quitarle un permiso que viene del rol, asígnale otro rol.')
                ->collapsible()
                ->collapsed()
                ->visible(fn (?User $record): bool => self::puedeCambiarPermisos($record))
                ->schema(MatrizPermisos::componentes()),
        ]);
    }

    /**
     * Al crear, basta poder crear usuarios para elegir un rol de cliente.
     * Al editar, o para dar permisos sueltos, se exige admin.permisos.asignar.
     */
    private static function puedeCambiarPermisos(?User $usuario, bool $soloRol = false): bool
    {
        $actor = auth()->user();

        if (! $usuario?->exists) {
            return $soloRol || $actor->puede('admin.permisos.asignar');
        }

        return $actor->can('asignarPermisos', $usuario);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with('roles')->withCount(['corredoras', 'propiedades']))
            ->stackedOnMobile()
            ->defaultSort('name')
            ->columns([
                TextColumn::make('name')->label('Nombre')->description(fn (User $record): string => $record->email)
                    ->searchable(['name', 'email'])->sortable(),
                TextColumn::make('roles.name')->label('Rol')->badge()->placeholder('Sin rol'),
                TextColumn::make('corredoras_count')->label('Corredoras')->numeric()->sortable(),
                TextColumn::make('propiedades_count')->label('Propiedades')->numeric()->sortable(),
                TextColumn::make('acceso')->label('Acceso')->badge()
                    ->state(fn (User $record): string => match (true) {
                        $record->trashed() => 'Eliminado',
                        $record->estaBloqueado() => 'Bloqueado',
                        default => 'Activo',
                    })
                    ->color(fn (string $state): string => $state === 'Activo' ? 'success' : 'danger')
                    ->tooltip(fn (User $record): ?string => $record->motivo_bloqueo),
                TextColumn::make('ultimo_acceso_en')->label('Último acceso')->since()->placeholder('Nunca')->sortable(),
            ])
            ->filters([
                SelectFilter::make('roles')->label('Rol')->relationship('roles', 'name'),
                TernaryFilter::make('bloqueado_en')->label('Acceso')->nullable()
                    ->trueLabel('Bloqueados')->falseLabel('Activos')->placeholder('Todos'),
                TrashedFilter::make(),
            ])
            ->recordActions([
                EditAction::make(),
                ActionGroup::make([
                    AccionesUsuario::bloquear(),
                    AccionesUsuario::desbloquear(),
                    ...self::accionesEliminar(),
                ]),
            ]);
    }

    /**
     * Eliminar oculta al usuario y se puede deshacer. "Eliminar definitivamente"
     * borra también sus corredoras, propiedades y fotos (ver User::booted).
     *
     * @return array<int, DeleteAction|RestoreAction|ForceDeleteAction>
     */
    public static function accionesEliminar(): array
    {
        return [
            DeleteAction::make()->modalDescription('El usuario no podrá entrar. Sus datos se conservan y puedes restaurarlo después.'),
            RestoreAction::make(),
            ForceDeleteAction::make()->modalDescription('Se borrarán para siempre el usuario, sus corredoras, sus propiedades y sus fotos.'),
        ];
    }

    public static function getRelations(): array
    {
        return [CorredorasRelationManager::class];
    }

    /** Permite abrir también usuarios eliminados para restaurarlos. */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->withoutGlobalScope(SoftDeletingScope::class);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListarUsuarios::route('/'),
            'create' => CrearUsuario::route('/crear'),
            'edit' => EditarUsuario::route('/{record}/editar'),
        ];
    }
}
