{{-- Una sola para todas las empresas --}}
<x-settings.section title="Diseño del inicio de sesión de la app" help="Elige uno y guarda: se ve al volver a abrir la app, sin instalar nada. Usa los colores «Login de la app» y «Secundario»; «Restaurante» y «Diagonal» llevan de fondo la primera foto del inicio de sesión.">
    <div class="cfg-designs">
        @foreach(\App\Modules\Core\Models\TenantSetting::LOGIN_DESIGNS as $design => $name)
            <label class="cfg-design" for="login_design_{{ $design }}">
                <input type="radio" name="login_design" id="login_design_{{ $design }}" value="{{ $design }}" @checked(old('login_design', $effective->loginDesign()) === $design)>
                <img src="{{ asset("img/app-login/{$design}.webp") }}?v=2" alt="" width="240" height="520" loading="lazy">
                <span class="cfg-design-name">{{ $name }}</span>
            </label>
        @endforeach
    </div>
    @error('login_design')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
</x-settings.section>
