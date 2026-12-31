{{-- Cambia la apariencia, no lo que cada rol ve --}}
<x-settings.section title="Diseño de la app por dentro" help="Elige uno y guarda: se ve al volver a abrir la app, sin instalar nada. Usa los colores «Login de la app» y «Secundario»; «Clásico azul» usa el «Primario».">
    <div class="cfg-designs">
        @foreach(\App\Modules\Core\Models\TenantSetting::APP_DESIGNS as $design => [$name, $about])
            <label class="cfg-design" for="app_design_{{ $design }}">
                <input type="radio" name="app_design" id="app_design_{{ $design }}" value="{{ $design }}" @checked(old('app_design', $effective->appDesign()) === $design)>
                <img src="{{ asset("img/app-design/{$design}.webp") }}?v=1" alt="" width="240" height="474" loading="lazy">
                <span class="cfg-design-name">{{ $name }}</span>
                <span class="cfg-help">{{ $about }}</span>
            </label>
        @endforeach
    </div>
    @error('app_design')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
</x-settings.section>
