{{-- Cambia la apariencia, no lo que cada rol ve --}}
@php $chosen = old('app_design', $effective->appDesign()); @endphp
<div class="cfg-designer">
    <figure class="cfg-design-big">
        <div><img src="{{ asset("img/app-design/{$chosen}.webp") }}?v=1" alt="" width="240" height="474" data-design-image></div>
        <figcaption>Elegido<strong data-design-name>{{ \App\Modules\Core\Models\TenantSetting::APP_DESIGNS[$chosen][0] ?? '' }}</strong></figcaption>
    </figure>
    <div class="cfg-designs">
        @foreach(\App\Modules\Core\Models\TenantSetting::APP_DESIGNS as $design => [$name, $about])
            <label class="cfg-design" for="app_design_{{ $design }}">
                <input type="radio" name="app_design" id="app_design_{{ $design }}" value="{{ $design }}" @checked($chosen === $design)>
                <img src="{{ asset("img/app-design/{$design}.webp") }}?v=1" alt="" width="240" height="474" loading="lazy">
                <span class="cfg-design-text"><span class="cfg-design-name">{{ $name }}</span><span class="cfg-help mt-1">{{ $about }}</span></span>
            </label>
        @endforeach
        <p class="cfg-hint"><i class="bi bi-shield-check" aria-hidden="true"></i><span>Cambia la apariencia, no lo que cada rol ve.</span></p>
    </div>
</div>
@error('app_design')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
