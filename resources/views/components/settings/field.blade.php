{{-- Campo de Ajustes con etiqueta, ícono o prefijo, unidad, ayuda y su error. Lo demás (min, max, maxlength…) pasa al input --}}
@props(['name', 'label', 'value' => null, 'type' => 'text', 'icon' => null, 'prefix' => null, 'suffix' => null, 'placeholder' => null, 'help' => null, 'mono' => false, 'id' => null, 'error' => null, 'wide' => false])
@php $id ??= $name; $error ??= $name; @endphp
<div class="cfg-field {{ $wide ? 'cfg-span' : '' }}">
    <label for="{{ $id }}" class="cfg-label">{{ $label }}</label>
    <div class="modern-input-wrapper @error($error) is-invalid @enderror">
        @if($icon)<span class="modern-input-icon"><i class="bi bi-{{ $icon }}"></i></span>@endif
        @if($prefix)<span class="cfg-prefix">{{ $prefix }}</span>@endif
        <input type="{{ $type }}" id="{{ $id }}" name="{{ $name }}" {{ $attributes }} value="{{ $value }}" placeholder="{{ $placeholder }}"
               class="modern-input-control {{ $icon ? '' : 'ps-3' }} {{ $mono ? 'font-monospace' : '' }} @error($error) is-invalid @enderror" @if($help) aria-describedby="{{ $id }}_help" @endif>
        @if($suffix)<span class="modern-input-suffix">{{ $suffix }}</span>@endif
    </div>
    @error($error)<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
    @if($help)<small id="{{ $id }}_help" class="cfg-help">{{ $help }}</small>@endif
</div>
