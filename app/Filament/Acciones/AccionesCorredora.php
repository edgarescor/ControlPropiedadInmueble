<?php

namespace App\Filament\Acciones;

use App\Models\Corredora;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;

/**
 * Botones para controlar la relación entre corredoras (tenants) y usuarios.
 * Relacionado con: CorredoraPolicy, CorredoraResource y
 * CorredorasRelationManager.
 */
class AccionesCorredora
{
    /** Cambia el usuario de la corredora; sus propiedades se mueven con ella. */
    public static function reasignar(): Action
    {
        return Action::make('reasignar')
            ->label('Cambiar usuario')
            ->icon('heroicon-o-arrows-right-left')
            ->color('gray')
            ->authorize('reasignar')
            ->modalHeading(fn (Corredora $record): string => "Cambiar el usuario de {$record->nombre}")
            ->modalDescription('El usuario actual perderá el acceso. Todas las propiedades de esta corredora pasarán al nuevo usuario.')
            ->schema([self::campoUsuario()])
            ->action(fn (Corredora $record, array $data) => $record->reasignarA(User::findOrFail($data['user_id'])))
            ->successNotificationTitle('Usuario cambiado');
    }

    public static function bloquear(): Action
    {
        return Action::make('bloquearCorredora')
            ->label('Bloquear')
            ->icon('heroicon-o-lock-closed')
            ->color('danger')
            ->authorize('bloquear')
            ->visible(fn (Corredora $record): bool => $record->activa && ! $record->trashed())
            ->requiresConfirmation()
            ->modalDescription('El usuario ya no podrá entrar a esta corredora. Conserva el acceso a las demás.')
            ->action(fn (Corredora $record) => $record->bloquear())
            ->successNotificationTitle('Corredora bloqueada');
    }

    public static function desbloquear(): Action
    {
        return Action::make('desbloquearCorredora')
            ->label('Desbloquear')
            ->icon('heroicon-o-lock-open')
            ->color('success')
            ->authorize('bloquear')
            ->visible(fn (Corredora $record): bool => ! $record->activa && ! $record->trashed())
            ->requiresConfirmation()
            ->action(fn (Corredora $record) => $record->desbloquear())
            ->successNotificationTitle('Corredora desbloqueada');
    }

    /** Selector del usuario que administra la corredora. */
    public static function campoUsuario(): Select
    {
        return Select::make('user_id')
            ->label('Usuario')
            ->options(fn (): array => User::orderBy('name')->get()
                ->mapWithKeys(fn (User $u): array => [$u->id => "{$u->name} ({$u->email})"])->all())
            ->searchable()
            ->required();
    }
}
