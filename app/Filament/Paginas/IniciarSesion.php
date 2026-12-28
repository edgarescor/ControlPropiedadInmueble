<?php

namespace App\Filament\Paginas;

use App\Models\User;
use Filament\Auth\Pages\Login;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Validation\ValidationException;

/**
 * Inicio de sesión de ambos paneles.
 * Agrega un mensaje claro cuando la cuenta está bloqueada.
 */
class IniciarSesion extends Login
{
    /**
     * Filament llama a este método solo después de validar la contraseña, así
     * que el aviso no revela a extraños si un correo existe.
     */
    protected function isUserAllowedToAccessPanel(Authenticatable $user): bool
    {
        if ($user instanceof User && $user->estaBloqueado()) {
            throw ValidationException::withMessages([
                'data.email' => 'Tu cuenta está bloqueada. Contacta al administrador.',
            ]);
        }

        return parent::isUserAllowedToAccessPanel($user);
    }
}
