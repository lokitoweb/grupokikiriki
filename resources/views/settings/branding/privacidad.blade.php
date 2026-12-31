{{-- Página /privacidad y pantalla de la app; vacía o igual a la heredada = hereda --}}
@php
    $privacy = new \App\Modules\Core\Support\PrivacyPolicy(\App\Modules\Core\Models\TenantSetting::forTenant($isGlobal ? null : $tenant));
    $privacyOwn = filled($stored('privacy_policy'));
@endphp
<x-settings.section title="Política de privacidad" help="Se ve en la página pública de privacidad (la que pide Google Play y App Store) y dentro de la app, en Mi perfil › Privacidad y datos.">
    <x-slot:action>
        <a href="{{ route('legal.privacy') }}" target="_blank" rel="noopener" class="btn btn-outline-secondary cfg-btn text-nowrap"><i class="bi bi-box-arrow-up-right me-1"></i>Ver la página</a>
    </x-slot:action>
    <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
        <span class="status-pill tone-{{ $privacyOwn ? 'brand' : 'neutral' }}">{{ $privacyOwn ? 'Texto propio de ' . $ownerName : ($isGlobal ? 'Texto predeterminado' : 'Heredado de la plataforma') }}</span>
        <span class="cfg-help m-0">Última actualización: {{ $privacy->updatedOn()->format('d/m/Y') }}</span>
    </div>
    <label for="privacy_policy" class="visually-hidden">Texto de la política de privacidad</label>
    <textarea id="privacy_policy" name="privacy_policy" rows="16" maxlength="30000" spellcheck="true"
              class="form-control cfg-longtext @error('privacy_policy') is-invalid @enderror">{{ old('privacy_policy', $privacy->source()) }}</textarea>
    @error('privacy_policy')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
    <small class="cfg-help mt-2">
        Formato: <code>## Título</code> para cada sección, <code>- texto</code> para viñetas, <code>**negrita**</code> y <code>[texto](https://…)</code> para enlaces.
        <code>{app}</code> se reemplaza por el nombre comercial y <code>{eliminar_cuenta}</code> por la página para pedir eliminar la cuenta.
        Al cambiar el texto se actualiza la fecha. {{ $isGlobal ? 'Si lo borras, vuelve el texto predeterminado.' : 'Si lo borras o lo dejas igual al de la plataforma, se hereda.' }}
    </small>
</x-settings.section>
