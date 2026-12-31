<x-settings.section title="Logos e imágenes" help="Arrastra cada archivo a su recuadro. Se aplican al guardar." flush>
    @foreach($images as $input => [$label, $url, $accept, $help, $svgSide, $hint])
        @php $shown = $url ?: ($input === 'app_logo' ? $effective->appLogoUrl() : null); @endphp
        <div class="cfg-image-row">
            <x-settings.drop :name="$input" :accept="$accept" :label="$label" :hint="$hint" :invalid="$errors->has($input)" :data-preview-input="$input" :data-svg-to-png="$svgSide" class="{{ $input === 'logo_dark' ? 'is-dark' : '' }}">
                <img src="{{ $shown }}" alt="Vista previa: {{ $label }}" data-preview="{{ $input }}" class="{{ $shown ? '' : 'd-none' }}">
            </x-settings.drop>
            <div class="cfg-image-info">
                <div class="cfg-item-title">{{ $label }}</div>
                <p class="cfg-help mb-0">{{ $help }}</p>
                <div class="cfg-file-chosen" data-drop-files="{{ $input }}" hidden></div>
                @error($input)<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                @if($url)
                    <label class="cfg-remove" for="remove_{{ $input }}">
                        <input class="form-check-input" type="checkbox" name="remove_{{ $input }}" value="1" id="remove_{{ $input }}">
                        <i class="bi bi-trash3"></i> Quitar imagen al guardar
                    </label>
                @endif
            </div>
        </div>
    @endforeach
</x-settings.section>
