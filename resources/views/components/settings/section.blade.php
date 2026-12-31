{{-- Bloque dentro de una tarjeta de Ajustes: título y explicación opcionales y su contenido. grow = ocupa el alto que sobra --}}
@props(['title' => null, 'help' => null, 'grow' => false])
<section {{ $attributes->class(['cfg-section', 'is-grow' => $grow]) }}>
    @if($title)
        <header class="cfg-section-head">
            <h3 class="cfg-section-title">{{ $title }}</h3>
            @if($help)<p class="cfg-help mt-0 mb-0">{{ $help }}</p>@endif
        </header>
    @endif
    {{ $slot }}
</section>
