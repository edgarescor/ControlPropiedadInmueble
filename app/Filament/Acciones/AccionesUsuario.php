<?php

namespace App\Filament\Acciones;

use App\Models\User;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;

/**
 * Botones para bloquear y desbloquear usuarios.
 * Relacionado con: UserPolicy::bloquear(), User::bloquear() y UsuarioResource.
 */
class AccionesUsuario
{
    public static function bloquear(): Action
    {
        return Action::make('bloquear')
            ->label('Bloquear')
            ->icon('heroicon-o-lock-closed')
            ->color('danger')
            ->authorize('bloquear')
            ->visible(fn (User $record): bool => ! $record->estaBloqueado() && ! $record->trashed())
            ->requiresConfirmation()
            ->modalDescription('El usuario se desconectará de inmediato y no podrá volver a entrar.')
            ->schema([TextInput::make('motivo')->label('Motivo (opcional)')->maxLength(255)])
            ->action(fn (User $record, array $data) => $record->bloquear($data['motivo'] ?? null, auth()->user()))
            ->successNotificationTitle('Usuario bloqueado');
    }

    public static function desbloquear(): Action
    {
        return Action::make('desbloquear')
            ->label('Desbloquear')
            ->icon('heroicon-o-lock-open')
            ->color('success')
            ->authorize('bloquear')
            ->visible(fn (User $record): bool => $record->estaBloqueado() && ! $record->trashed())
            ->requiresConfirmation()
            ->action(fn (User $record) => $record->desbloquear())
            ->successNotificationTitle('Usuario desbloqueado');
    }
}
