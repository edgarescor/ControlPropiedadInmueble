{{-- Galería de la ficha. Se desliza con el dedo; cada foto abre su tamaño completo. --}}
<div class="ci-galeria">
    @foreach ($fotos as $foto)
        <a href="{{ $foto->url() }}" target="_blank" rel="noopener">
            <img src="{{ $foto->url() }}" alt="{{ $titulo }}, foto {{ $loop->iteration }}" loading="lazy">
        </a>
    @endforeach
</div>
