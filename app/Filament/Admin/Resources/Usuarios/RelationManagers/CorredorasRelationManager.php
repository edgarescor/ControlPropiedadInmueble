<?php

namespace App\Filament\Admin\Resources\Usuarios\RelationManagers;

use App\Filament\Acciones\AccionesCorredora;
use App\Filament\Admin\Resources\Corredoras\CorredoraResource;
use App\Filament\Esquemas\FormularioCorredora;
use App\Models\Corredora;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\Select;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/**
 * Corredoras (tenants) de un usuario, dentro de la página "Editar usuario".
 * Desde aquí se crean, se traen desde otro usuario, se bloquean o se reasignan.
 */
class CorredorasRelationManager extends RelationManager
{
    protected static string $relationship = 'corredoras';

    protected static ?string $title = 'Corredoras del usuario';

    protected static ?string $modelLabel = 'corredora';

    protected static bool $isLazy = false;

    public function form(Schema $schema): Schema
    {
        return $schema->components(FormularioCorredora::campos());
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('nombre')
            ->stackedOnMobile()
            ->modifyQueryUsing(fn ($query) => $query->withCount('propiedades'))
            ->columns([
                TextColumn::make('nombre')->weight('bold'),
                TextColumn::make('tipo')->badge(),
                TextColumn::make('propiedades_count')->label('Propiedades'),
                IconColumn::make('activa')->label('Acceso')->boolean(),
            ])
            ->headerActions([CreateAction::make(), $this->accionAsignarExistente()])
            ->recordUrl(fn (Corredora $record): ?string => auth()->user()->can('update', $record)
                ? CorredoraResource::getUrl('edit', ['record' => $record]) : null)
            ->recordActions([
                AccionesCorredora::reasignar(),
                AccionesCorredora::bloquear(),
                AccionesCorredora::desbloquear(),
            ])
            ->emptyStateHeading('Sin corredoras')
            ->emptyStateDescription('Al entrar por primera vez, el usuario podrá crear la suya.');
    }

    /** Trae a este usuario una corredora que hoy tiene otro. */
    private function accionAsignarExistente(): Action
    {
        return Action::make('asignarExistente')
            ->label('Asignar existente')
            ->icon('heroicon-o-link')
            ->color('gray')
            ->visible(fn (): bool => auth()->user()->puede('admin.corredoras.reasignar'))
            ->modalDescription('La corredora y todas sus propiedades pasarán a este usuario. El usuario actual perderá el acceso.')
            ->schema([
                Select::make('corredora_id')
                    ->label('Corredora')
                    ->options(fn (): array => Corredora::with('usuario')
                        ->where('user_id', '!=', $this->getOwnerRecord()->getKey())
                        ->orderBy('nombre')->get()
                        ->mapWithKeys(fn (Corredora $c): array => [$c->id => "{$c->nombre} · {$c->usuario?->name}"])->all())
                    ->searchable()
                    ->required(),
            ])
            ->action(function (array $data): void {
                /** @var User $usuario */
                $usuario = $this->getOwnerRecord();
                Corredora::findOrFail($data['corredora_id'])->reasignarA($usuario);
            })
            ->successNotificationTitle('Corredora asignada');
    }
}
