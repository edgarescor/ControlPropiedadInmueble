{{--
    Hojas de estilo y scripts propios de ambos paneles.
    Se incluye desde App\Providers\Filament\ConfiguraPanel (HEAD_END).
    El parámetro ?v= obliga al navegador a descargar la versión nueva al cambiar un archivo.
--}}
@php($version = fn (string $archivo): string => asset($archivo).'?v='.@filemtime(public_path($archivo)))
<meta name="theme-color" content="#0b1220">
<link rel="stylesheet" href="{{ $version('vendor/leaflet/leaflet.css') }}">
<link rel="stylesheet" href="{{ $version('css/control-inmueble.css') }}">
<script src="{{ $version('vendor/leaflet/leaflet.js') }}"></script>
<script src="{{ $version('js/mapas.js') }}"></script>
