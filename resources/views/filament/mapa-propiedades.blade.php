{{-- Página "Mapa" del panel de clientes. Relacionado con: MapaPropiedades.php. --}}
<x-filament-panels::page>
    @if ($puntos === [])
        <x-filament::section>
            Ninguna propiedad tiene su ubicación marcada. Edita una propiedad y marca el punto en el mapa.
        </x-filament::section>
    @else
        @include('filament.mapa', ['alto' => true])
        @if ($sinUbicacion > 0)
            <p class="ci-nota">
                {{ $sinUbicacion === 1 ? 'Hay 1 propiedad' : "Hay {$sinUbicacion} propiedades" }} sin ubicación marcada.
            </p>
        @endif
    @endif
</x-filament-panels::page>
