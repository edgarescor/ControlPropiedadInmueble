<?php

namespace App\Http\Middleware;

use App\Models\Corredora;
use Closure;
use Filament\Facades\Filament;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Muestra un mensaje claro cuando un cliente entra a /app sin corredoras
 * disponibles y tampoco puede crear una. Sin esto vería un error 404.
 * Relacionado con: ClientePanelProvider y User::getTenants().
 */
class AvisarSinCorredoras
{
    public function handle(Request $request, Closure $next): Response
    {
        $usuario = $request->user();

        if ($request->routeIs('filament.cliente.tenant')
            && $usuario->getTenants(Filament::getCurrentPanel())->isEmpty()
            && $usuario->cannot('create', Corredora::class)) {
            abort(403, 'No tienes corredoras disponibles. Contacta al administrador.');
        }

        return $next($request);
    }
}
