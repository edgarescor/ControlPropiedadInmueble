<?php

namespace App\Http\Middleware;

use Closure;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Cierra la sesión de un usuario bloqueado que seguía conectado.
 *
 * Es una segunda barrera: User::bloquear() ya borra sus sesiones cuando
 * SESSION_DRIVER=database. Relacionado con: los proveedores de ambos paneles.
 */
class ExpulsarUsuarioBloqueado
{
    public function handle(Request $request, Closure $next): Response
    {
        if (Filament::auth()->user()?->estaBloqueado()) {
            Filament::auth()->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            Notification::make()->title('Tu cuenta está bloqueada')->body('Contacta al administrador.')->danger()->send();

            return redirect()->to(Filament::getLoginUrl());
        }

        return $next($request);
    }
}
