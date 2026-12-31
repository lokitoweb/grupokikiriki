<div class="cfg-colors">
    @foreach($colors as $key => [$label, $help])
        @php $required = ! $isGlobal && in_array($key, ['primary_color', 'secondary_color'], true); @endphp
        <div class="cfg-color">
            <label class="cfg-swatch"><input type="color" value="{{ $previewColor($key) }}" data-color-picker="{{ $key }}" aria-label="Elegir color {{ strtolower($label) }}"></label>
            <div class="cfg-color-info">
                <label for="{{ $key }}" class="cfg-item-title">{{ $label }}</label>
                <span class="cfg-help mt-0">{{ $help }}</span>
            </div>
            <div class="cfg-color-code">
                <div class="modern-input-wrapper">
                    <input type="text" id="{{ $key }}" name="{{ $key }}" value="{{ $val($key) }}" maxlength="7" pattern="#[0-9A-Fa-f]{6}" data-color-text="{{ $key }}"
                           class="modern-input-control ps-3 text-uppercase @error($key) is-invalid @enderror" placeholder="{{ $emptyColor($key) }}" {{ $required ? 'required' : '' }}>
                </div>
                @error($key)<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                <span class="cfg-help">{{ $required ? 'Obligatorio' : 'Vacío: hereda ' . $emptyColor($key) }}</span>
            </div>
        </div>
    @endforeach
</div>
