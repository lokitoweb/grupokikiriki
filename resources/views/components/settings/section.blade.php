{{-- Bloque de Ajustes: título, explicación, acción opcional a la derecha y contenido --}}
@props(['title', 'help' => null, 'flush' => false])
<section {{ $attributes->class('cfg-section') }}>
    <header class="cfg-section-head">
        <div class="cfg-section-text">
            <h2 class="cfg-section-title">{{ $title }}</h2>
            @if($help)<p class="cfg-help mb-0">{{ $help }}</p>@endif
        </div>
        {{ $action ?? '' }}
    </header>
    <div class="{{ $flush ? 'cfg-rows' : 'cfg-section-body' }}">{{ $slot }}</div>
</section>
