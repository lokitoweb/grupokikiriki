{{-- Una sola para todas las empresas --}}
@php $chosen = old('login_design', $effective->loginDesign()); @endphp
<div class="cfg-designer">
    <figure class="cfg-design-big">
        <div><img src="{{ asset("img/app-login/{$chosen}.webp") }}?v=2" alt="" width="240" height="520" data-design-image></div>
        <figcaption>Elegido<strong data-design-name>{{ \App\Modules\Core\Models\TenantSetting::LOGIN_DESIGNS[$chosen] ?? '' }}</strong></figcaption>
    </figure>
    <div class="cfg-designs">
        @foreach(\App\Modules\Core\Models\TenantSetting::LOGIN_DESIGNS as $design => $name)
            <label class="cfg-design" for="login_design_{{ $design }}">
                <input type="radio" name="login_design" id="login_design_{{ $design }}" value="{{ $design }}" @checked($chosen === $design)>
                <img src="{{ asset("img/app-login/{$design}.webp") }}?v=2" alt="" width="240" height="520" loading="lazy">
                <span class="cfg-design-text"><span class="cfg-design-name">{{ $name }}</span></span>
            </label>
        @endforeach
    </div>
</div>
@error('login_design')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
