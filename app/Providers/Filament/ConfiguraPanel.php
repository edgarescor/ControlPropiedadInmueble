<?php

namespace App\Providers\Filament;

use App\Filament\Paginas\IniciarSesion;
use App\Http\Middleware\ExpulsarUsuarioBloqueado;
use App\Support\AvatarIniciales;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Panel;
use Filament\Support\Colors\Color;
use Filament\View\PanelsRenderHook;
use Illuminate\Contracts\View\View;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

/**
 * Configuración común de los dos paneles: marca, colores y seguridad.
 * Relacionado con: ClientePanelProvider y AdminPanelProvider.
 */
trait ConfiguraPanel
{
    protected function configuracionComun(Panel $panel): Panel
    {
        return $panel
            ->login(IniciarSesion::class)
            ->passwordReset()
            ->profile(isSimple: false)
            ->brandName('Control Inmueble')
            ->brandLogo(asset('images/logo.svg'))
            ->brandLogoHeight('2.5rem')
            ->favicon(asset('images/icono.svg'))
            // Azul cielo como color principal; el resto de la paleta está en public/css/control-inmueble.css.
            ->colors(['primary' => Color::Sky, 'info' => Color::Sky, 'gray' => Color::Slate])
            ->defaultAvatarProvider(AvatarIniciales::class)
            // Modo oscuro deshabilitado.
            ->darkMode(false)
            ->sidebarCollapsibleOnDesktop()
            // Hojas de estilo y mapas (Leaflet) en todas las páginas del panel.
            ->renderHook(PanelsRenderHook::HEAD_END, fn (): View => view('filament.recursos'))
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                // Debe ir antes de Authenticate, que respondería con un error 403 sin explicación.
                ExpulsarUsuarioBloqueado::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                VerifyCsrfToken::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}
