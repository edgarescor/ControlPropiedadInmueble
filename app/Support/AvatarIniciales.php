<?php

namespace App\Support;

use Filament\AvatarProviders\Contracts\AvatarProvider;
use Filament\Facades\Filament;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;

/**
 * Dibuja las iniciales de usuarios y corredoras dentro del propio sistema.
 *
 * Reemplaza al servicio externo ui-avatars.com, que Filament usa por defecto y
 * que recibiría los nombres de los clientes. Relacionado con: ConfiguraPanel.
 */
class AvatarIniciales implements AvatarProvider
{
    public function get(Model|Authenticatable $record): string
    {
        $iniciales = str(Filament::getNameForDefaultAvatar($record))
            ->trim()
            ->explode(' ')
            ->filter()
            ->map(fn (string $palabra): string => mb_strtoupper(mb_substr($palabra, 0, 1)))
            ->pipe(fn ($letras) => $letras->count() > 1 ? $letras->first().$letras->last() : $letras->first());

        $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64"><rect width="64" height="64" fill="#7dd3fc"/>'
            .'<text x="32" y="33" fill="#0b1220" font-family="sans-serif" font-size="26" font-weight="700" text-anchor="middle" dominant-baseline="central">'
            .e($iniciales).'</text></svg>';

        return 'data:image/svg+xml;base64,'.base64_encode($svg);
    }
}
