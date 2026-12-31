<x-settings.section title="Paleta de colores" help="Toca el cuadro para elegir o escribe el código. El texto sobre cada color se ajusta solo para que se lea bien." flush>
    @foreach($colors as $key => [$label, $help])
        @php $required = ! $isGlobal && in_array($key, ['primary_color', 'secondary_color'], true); @endphp
        <div class="cfg-color-row">
            <label class="cfg-swatch"><input type="color" value="{{ $previewColor($key) }}" data-color-picker="{{ $key }}" aria-label="Elegir color {{ strtolower($label) }}"></label>
            <div class="cfg-color-info">
                <label for="{{ $key }}" class="cfg-item-title">{{ $label }}</label>
                <span class="cfg-help">{{ $help }}</span>
            </div>
            <div class="cfg-color-code">
                <div class="modern-input-wrapper">
                    <input type="text" id="{{ $key }}" name="{{ $key }}" value="{{ $val($key) }}" maxlength="7" pattern="#[0-9A-Fa-f]{6}" data-color-text="{{ $key }}"
                           class="modern-input-control ps-3 font-monospace text-uppercase @error($key) is-invalid @enderror" placeholder="{{ $emptyColor($key) }}" {{ $required ? 'required' : '' }}>
                </div>
                @error($key)<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                @unless($required)<span class="cfg-help">Vacío: hereda <span class="font-monospace">{{ $emptyColor($key) }}</span></span>@endunless
            </div>
        </div>
    @endforeach
</x-settings.section>
