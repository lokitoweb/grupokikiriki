{{-- Dos columnas: servidor y versiones · actualizaciones --}}
<div class="cfg-split">
<div class="cfg-col">
<x-settings.section title="Versión publicada" help="La que descargan los celulares Android.">
    <div id="appReleaseStatus" class="cfg-note">
        @if($release)
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
                <div>
                    <span class="cfg-item-title"><i class="bi bi-check-circle-fill text-success me-1"></i>Versión {{ $release->version }} lista para descargar</span>
                    <span class="cfg-help">Publicada el {{ $release->published_at->timezone(tenant_timezone())->format('d/m/Y H:i') }}</span>
                </div>
                <a href="{{ route('app.download') }}" class="btn btn-outline-secondary cfg-btn"><i class="bi bi-download me-1"></i>Descargar APK</a>
            </div>
            @if($adoption['total'] > 0)
                @php $adoptionPct = (int) floor($adoption['updated'] * 100 / $adoption['total']); @endphp
                <div class="progress mt-3" role="progressbar" aria-label="Colaboradores con la última versión" aria-valuenow="{{ $adoptionPct }}" aria-valuemin="0" aria-valuemax="100" style="height: 6px;">
                    <div class="progress-bar bg-success" style="width: {{ $adoptionPct }}%"></div>
                </div>
                <span class="cfg-help">{{ $adoption['updated'] }} de {{ $adoption['total'] }} colaboradores ya la tienen ({{ $adoptionPct }} %)</span>
            @endif
        @else
            <span class="cfg-help"><i class="bi bi-hourglass-split me-1"></i>Aún no hay una versión descargada. La próxima que se compile aparecerá aquí sola.</span>
        @endif
    </div>
</x-settings.section>

<x-settings.section title="Conexión de servidor (API)" help="La dirección a la que se conecta la app.">
    @php
        // Dominio actual: el de esta página (https) o APP_URL. Vacío = automático.
        $requestOrigin = request()->getSchemeAndHttpHost();
        $detectedApi = str_starts_with($requestOrigin, 'https://') ? $requestOrigin : \App\Modules\Core\Support\PlatformUrl::detected();
        $storedApi = $stored('api_base_url');
        $apiValue = old('api_base_url', $storedApi ?: ($isGlobal ? $detectedApi : ($inh('api_base_url') ?: $detectedApi)));
    @endphp
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-1">
        <label for="api_base_url" class="cfg-label mb-0">URL base de la API</label>
        <span id="apiAutoBadge" class="badge rounded-pill bg-success-subtle text-success-emphasis border border-success-subtle {{ $apiValue && $detectedApi && rtrim($apiValue, '/') === $detectedApi ? '' : 'd-none' }}">
            <i class="bi bi-magic me-1"></i>Dominio detectado automáticamente
        </span>
        <span id="apiCustomBadge" class="badge rounded-pill bg-warning-subtle text-warning-emphasis border border-warning-subtle {{ $apiValue && $detectedApi && rtrim($apiValue, '/') !== $detectedApi ? '' : 'd-none' }}">
            <i class="bi bi-pencil me-1"></i>Personalizada (túnel u otro dominio)
        </span>
    </div>
    <div class="d-flex flex-wrap gap-2 mb-1">
        <div class="modern-input-wrapper cfg-grow">
            <span class="modern-input-icon"><i class="bi bi-link-45deg"></i></span>
            <input type="url" id="api_base_url" name="api_base_url" maxlength="255" value="{{ $apiValue }}"
                   data-detected="{{ $detectedApi }}"
                   class="modern-input-control font-monospace @error('api_base_url') is-invalid @enderror"
                   placeholder="{{ $detectedApi ?: 'https://xxxx.trycloudflare.com' }}">
        </div>
        @if($detectedApi)
            <button type="button" class="btn btn-outline-secondary cfg-btn flex-shrink-0" id="apiResetBtn" title="Usar el dominio de este servidor">
                <i class="bi bi-arrow-counterclockwise me-1"></i>Restablecer a dominio actual
            </button>
        @endif
    </div>
    @error('api_base_url')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
    <small class="cfg-help">Se completa sola con el dominio de este servidor y la app lo usa automáticamente. Cámbiala solo si la app debe conectarse por otra dirección (por ejemplo un Cloudflare Tunnel de pruebas). <code>https://</code>, sin <code>/api</code> al final.</small>
    <script>
        (function () {
            var input = document.getElementById('api_base_url');
            var reset = document.getElementById('apiResetBtn');
            var auto = document.getElementById('apiAutoBadge');
            var custom = document.getElementById('apiCustomBadge');
            if (!input) return;
            function paint() {
                var detected = input.dataset.detected;
                var value = input.value.trim().replace(/\/+$/, '');
                auto.classList.toggle('d-none', !detected || value !== detected);
                custom.classList.toggle('d-none', !detected || !value || value === detected);
            }
            input.addEventListener('input', paint);
            if (reset) reset.addEventListener('click', function () { input.value = input.dataset.detected; paint(); input.focus(); });
        })();
    </script>
</x-settings.section>

<x-settings.section title="Control de versiones">
    <div class="cfg-fields">
        <x-settings.field name="min_supported_version" label="Versión mínima soportada" icon="shield-check" mono maxlength="40" :value="$val('min_supported_version')" :placeholder="$inh('min_supported_version')" />
        <x-settings.field name="latest_version" label="Última versión publicada" icon="stars" mono maxlength="40" :value="$val('latest_version')" :placeholder="$inh('latest_version') ?: '1.4.0'" />
        <x-settings.field type="url" name="update_url" label="Enlace de Google Play (opcional)" icon="box-arrow-up-right" wide maxlength="500" :value="$val('update_url')" :placeholder="$inh('update_url') ?: 'https://play.google.com/store/apps/details?id=…'"
            help="Complétalo cuando la app esté en Google Play. La app instalada con el APK se actualiza sola desde este servidor y no lo necesita." />
    </div>
</x-settings.section>
</div>
<div class="cfg-col">
<x-settings.section title="Actualizaciones" help="Qué pasa en el celular cuando sale una versión nueva." grow>
    <div class="cfg-stack">
        <div class="cfg-field">
            <label for="update_deadline_hours" class="cfg-label">¿Bloquear la app hasta que instalen la versión nueva?</label>
            <select id="update_deadline_hours" name="update_deadline_hours" class="form-select @error('update_deadline_hours') is-invalid @enderror">
                @php $deadline = (string) ($val('update_deadline_hours') ?? ''); $deadlines = \App\Modules\Core\Models\TenantSetting::UPDATE_DEADLINES; @endphp
                @unless($isGlobal)
                    <option value="" @selected($deadline === '')>Heredar de la plataforma (actual: {{ $deadlines[$inh('update_deadline_hours')] ?? $deadlines[-1] }})</option>
                @endunless
                @foreach($deadlines as $hours => $label)
                    <option value="{{ $hours }}" @selected($deadline === (string) $hours || ($isGlobal && $deadline === '' && $hours === -1))>{{ $label }}</option>
                @endforeach
            </select>
            @error('update_deadline_hours')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
            <small class="cfg-help">Mientras corre el plazo la app solo avisa. Al vencer, no se puede usar ni marcar hasta actualizar. Vale para Android instalado con el APK.</small>
        </div>
        <div class="cfg-field is-grow">
            <label for="update_notes" class="cfg-label">Novedades (opcional)</label>
            <textarea id="update_notes" name="update_notes" rows="3" maxlength="600" class="form-control @error('update_notes') is-invalid @enderror" placeholder="{{ $inh('update_notes') ?: 'Una novedad por línea' }}">{{ $val('update_notes') }}</textarea>
            @error('update_notes')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
            <small class="cfg-help">Se muestran en la pantalla de actualizar.</small>
        </div>
        @include('settings.partials.bool-setting', ['flag' => 'force_update', 'icon' => 'arrow-up-circle',
            'label' => 'Obligar a actualizar',
            'desc'  => 'Las versiones de app inferiores a la mínima no podrán registrar marcaciones hasta que se actualicen.'])
    </div>
</x-settings.section>
</div>
</div>
