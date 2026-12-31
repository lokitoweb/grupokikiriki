{{-- Tarjeta de Ajustes: una por tema, con sus bloques (x-settings.section) dentro. $span = columnas de 12 en pantallas anchas --}}
@props(['title', 'help' => null, 'span' => 12, 'key' => null, 'error' => false])
<article {{ $attributes->class('cfg-card') }} style="--span: {{ $span }}" @if($key) id="sec-{{ $key }}" data-section="{{ $key }}" @endif>
    <header class="cfg-card-head">
        <div>
            <h2 class="cfg-card-title">{{ $title }}@if($error)<i class="bi bi-exclamation-circle-fill text-danger ms-2" title="Tiene datos por corregir"></i>@endif</h2>
            @if($help)<p class="cfg-help mt-0 mb-0">{{ $help }}</p>@endif
        </div>
        {{ $action ?? '' }}
    </header>
    <div class="cfg-card-body">{{ $slot }}</div>
</article>
