{{-- Opciones excluyentes en tarjetas: $options = [valor => [título, explicación]]. La elegida se marca por CSS (:has) --}}
@props(['name', 'options', 'current', 'prefix', 'legend' => null])
<fieldset class="cfg-field">
    @if($legend)<legend class="cfg-label">{{ $legend }}</legend>@endif
    <div class="cfg-choices">
        @foreach($options as $value => [$title, $desc])
            @php $id = $prefix . '_' . ($value === '' ? 'inherit' : $value); @endphp
            <label class="cfg-choice" for="{{ $id }}">
                <input class="form-check-input @error($name) is-invalid @enderror" type="radio" name="{{ $name }}" value="{{ $value }}" id="{{ $id }}" @checked((string) $current === (string) $value)>
                <span><span class="cfg-choice-title">{{ $title }}</span><span class="cfg-help">{{ $desc }}</span></span>
            </label>
        @endforeach
    </div>
    @error($name)<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
</fieldset>
