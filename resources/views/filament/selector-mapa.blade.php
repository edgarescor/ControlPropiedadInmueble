{{--
    Mapa del formulario para marcar la ubicación.
    Lee y escribe los campos "latitud" y "longitud" de FormularioPropiedad.
    Relacionado con: selectorMapa en public/js/mapas.js.
--}}
<div
    wire:ignore
    x-data="selectorMapa({ latitud: $wire.$entangle('data.latitud'), longitud: $wire.$entangle('data.longitud') })"
    class="ci-selector-mapa"
>
    <div class="ci-selector-mapa-barra">
        <span>Toca el mapa o arrastra el marcador para ajustar el punto.</span>
        <button type="button" x-on:click="usarMiUbicacion()" x-bind:disabled="ubicando" class="ci-boton-mapa">
            <span x-text="ubicando ? 'Buscando…' : 'Usar mi ubicación'"></span>
        </button>
        <button type="button" x-on:click="quitar()" x-show="tienePunto()" x-cloak class="ci-boton-mapa">Quitar punto</button>
    </div>
    <p x-show="error" x-text="error" x-cloak role="alert" class="ci-mapa-error"></p>
    <div x-ref="mapa" class="ci-mapa" role="application" aria-label="Mapa para marcar la ubicación"></div>
</div>
