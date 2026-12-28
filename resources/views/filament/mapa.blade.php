{{--
    Mapa de solo lectura con uno o varios marcadores.
    $puntos se arma con FichaPropiedad::punto(). $alto es opcional.
    Relacionado con: mapaPropiedades en public/js/mapas.js.
--}}
<div wire:ignore x-data="mapaPropiedades({ puntos: @js($puntos) })">
    <div x-ref="mapa" @class(['ci-mapa', 'ci-mapa-alto' => $alto ?? false]) role="application" aria-label="Mapa de propiedades"></div>
</div>
