{{--
    Fondo del inicio de sesión (se alternan con fundido): cambiar, eliminar y ordenar arrastrando.
    El script de settings/branding arma «login_backgrounds_order» solo si se toca algo; sin tocar, la fila sigue heredando.
--}}
@php
    $service = \App\Modules\Core\Models\TenantSetting::class;
    $savedBackgrounds = $effective->loginBackgroundPaths();
    // Tras un error se conserva el orden y lo eliminado (los archivos nuevos hay que volver a elegirlos: así funciona el navegador)
    $oldBackgrounds = old('login_backgrounds_order');
    $shownBackgrounds = is_array($oldBackgrounds) ? array_values(array_intersect($oldBackgrounds, $savedBackgrounds)) : $savedBackgrounds;
    $bgError = $errors->first('login_backgrounds_add') ?: $errors->first('login_backgrounds_add.*');
    $bgOrigin = $isGlobal ? 'las incluidas en el sistema' : 'las de la plataforma';
@endphp
<x-settings.section grow>
    <div class="cfg-photos" data-photos data-max="{{ $service::MAX_LOGIN_BACKGROUNDS }}" @if(is_array($oldBackgrounds)) data-touched @endif>
        @foreach($shownBackgrounds as $path)
            @include('settings.branding.foto', ['path' => $path, 'url' => $service::backgroundUrl($path)])
        @endforeach
        <x-settings.drop name="" id="login_backgrounds_add" accept="image/jpeg,image/png,image/webp" label="Agregar imágenes" multiple class="is-photo" :invalid="(bool) $bgError"
            hint="JPG, PNG o WebP de al menos 1024 px de ancho, máx. 6 MB. Hasta {{ $service::MAX_LOGIN_BACKGROUNDS }} en total; se optimizan solas." />
    </div>
    <template id="photoTemplate">@include('settings.branding.foto', ['path' => '', 'url' => ''])</template>
    <input type="file" name="login_backgrounds_add[]" id="loginPhotosFiles" multiple hidden>
    <div id="loginPhotosOrder" hidden></div>
    @if($bgError)<div class="invalid-feedback d-block">{{ $bgError }}</div>@endif
    <p class="cfg-hint mt-3"><i class="bi bi-arrows-move" aria-hidden="true"></i><span>Arrastra una foto para cambiarla de lugar, o suelta un archivo encima para reemplazarla. Los cambios se aplican al guardar.</span>
        <button type="button" class="cfg-file-undo ms-auto text-nowrap" id="loginPhotosUndo" hidden>Deshacer cambios</button></p>
</x-settings.section>

<x-settings.section title="Ritmo del cambio">
    <div class="cfg-fields">
        <x-settings.field type="number" name="login_slide_seconds" label="Segundos por imagen" icon="stopwatch" min="4" max="30" step="1" suffix="s" :value="$stored('login_slide_seconds')"
            :placeholder="$isGlobal ? $service::DEFAULTS['login_slide_seconds'] : $inherited->loginSlideSeconds()" :help="'De 4 a 30. ' . ($isGlobal ? 'Vacío: 8.' : 'Vacío: el de la plataforma.')" />
        <p class="cfg-hint"><i class="bi bi-info-circle" aria-hidden="true"></i><span>{{ $row->login_backgrounds ? 'Son fotos propias' : 'Ahora se usan ' . $bgOrigin }}{{ $row->login_backgrounds ? ' de ' . rtrim($ownerName, '.') : '' }}. Si eliminas todas, {{ $row->login_backgrounds ? 'vuelven' : 'se siguen usando' }} {{ $bgOrigin }}.</span></p>
    </div>
</x-settings.section>
