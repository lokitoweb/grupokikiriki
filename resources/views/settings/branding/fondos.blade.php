{{-- Fondo del inicio de sesión (se alternan con fundido) --}}
@php
    $ownBackgrounds = $values['login_backgrounds'] ?? [];
    $shownBackgrounds = $ownBackgrounds ? array_column($ownBackgrounds, 'url') : $effective->loginBackgroundUrls();
    $bgError = $errors->first('login_backgrounds_add') ?: $errors->first('login_backgrounds_add.*');
@endphp
<x-settings.section grow>
    <div class="cfg-photos">
        @foreach($shownBackgrounds as $i => $bgUrl)
            <figure class="cfg-photo">
                <img src="{{ $bgUrl }}" alt="Fondo {{ $i + 1 }}" loading="lazy">
                <span class="cfg-photo-num">{{ $i + 1 }}</span>
                @if($ownBackgrounds)
                    <label class="cfg-remove" for="remove_bg_{{ $i }}">
                        <input class="form-check-input" type="checkbox" name="remove_login_backgrounds[]" value="{{ $ownBackgrounds[$i]['path'] }}" id="remove_bg_{{ $i }}">
                        <i class="bi bi-trash3"></i> Quitar al guardar
                    </label>
                @endif
            </figure>
        @endforeach
        <x-settings.drop name="login_backgrounds_add[]" id="login_backgrounds_add" accept="image/jpeg,image/png,image/webp" label="Agregar imágenes" multiple class="is-photo" :invalid="(bool) $bgError"
            hint="JPG, PNG o WebP de al menos 1024 px de ancho, máx. 6 MB. Hasta {{ \App\Modules\Core\Models\TenantSetting::MAX_LOGIN_BACKGROUNDS }} en total; se optimizan solas." />
    </div>
    <div class="cfg-file-chosen" data-drop-files="login_backgrounds_add" hidden></div>
    @if($bgError)<div class="invalid-feedback d-block">{{ $bgError }}</div>@endif
</x-settings.section>

<x-settings.section title="Ritmo del cambio">
    <div class="cfg-fields">
        <x-settings.field type="number" name="login_slide_seconds" label="Segundos por imagen" icon="stopwatch" min="4" max="30" step="1" suffix="s" :value="$stored('login_slide_seconds')"
        :placeholder="$isGlobal ? \App\Modules\Core\Models\TenantSetting::DEFAULTS['login_slide_seconds'] : $inherited->loginSlideSeconds()" :help="'De 4 a 30. ' . ($isGlobal ? 'Vacío: 8.' : 'Vacío: el de la plataforma.')" />
        <p class="cfg-hint"><i class="bi bi-info-circle" aria-hidden="true"></i><span>@if($ownBackgrounds)Hay {{ count($shownBackgrounds) }} fotos propias.@else{{ $isGlobal ? 'Se usan las imágenes incluidas.' : 'Se usan las de la plataforma.' }} Al subir las tuyas, las reemplazan.@endif</span></p>
    </div>
</x-settings.section>
