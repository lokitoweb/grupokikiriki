@extends('layouts.app')

@section('title', 'Marca y app')

@section('content')
@php
    // Campos que dependen de columnas nuevas de tenant_settings: solo se muestran si existen
    $has = fn (string $column) => in_array($column, $columns, true);
    $isRoot = auth()->user()->isSuperAdmin();

    // Pestañas: grupo => [clave => [etiqueta, ícono, ¿se muestra?, campos (para abrirla si traen error), pantalla de la vista previa]]
    // Cada una es settings/branding/{clave}.blade.php; las claves están en BrandingWebController::TABS
    $groups = [
        'Marca' => [
            'marca'     => ['Identidad y contacto', 'building', true, ['trade_name', 'contact_email', 'contact_phone', 'website', 'address', 'login_email_domain'], 'panel'],
            'logos'     => ['Logos e imágenes', 'image', true, ['logo', 'logo_dark', 'favicon', 'app_logo', 'splash'], 'panel'],
            'colores'   => ['Colores', 'palette', true, ['primary_color', 'secondary_color', 'accent_color', 'navbar_color', 'login_color'], 'panel'],
        ],
        'Inicio de sesión' => [
            'textos'    => ['Textos', 'fonts', $isRoot && $isGlobal && $has('login_texts'), ['login_texts'], 'login'],
            'fondos'    => ['Fotos de fondo', 'images', $has('login_backgrounds'), ['login_backgrounds_add', 'login_slide_seconds', 'remove_login_backgrounds'], 'login'],
            'login-app' => ['Diseño en la app', 'phone', $isGlobal && $has('login_design'), ['login_design'], null],
        ],
        'App móvil' => [
            'plantilla' => ['Diseño por dentro', 'layout-text-window', $isGlobal && $has('app_design'), ['app_design'], null],
            'marcacion' => ['Marcación y seguridad', 'fingerprint', true, ['selfie_required', 'face_detection_required', 'offline_mode_enabled', 'offline_max_hours', 'max_gps_accuracy_meters', 'self_password_change'], null],
            'app'       => ['Versiones y servidor', 'cloud-arrow-down', true, ['api_base_url', 'min_supported_version', 'latest_version', 'force_update', 'update_url', 'update_deadline_hours', 'update_notes'], null],
            'privacidad' => ['Privacidad', 'shield-check', $has('privacy_policy'), ['privacy_policy'], null],
        ],
        'Asistencia' => [
            'reglas'    => ['Reglas de asistencia', 'sliders', true, ['default_grace_minutes', 'lunch_minutes', 'lunch_paid', 'vacation_days_per_year', 'punch_requires_schedule', 'punch_time_limits', 'clock_in_early_minutes', 'break_end_early_minutes', 'clock_out_early_minutes', 'trip_work_days', 'trip_rest_days'], null],
            'geocerca'  => ['Geocerca y antifraude', 'geo-alt', true, ['default_geofence_radius', 'geofence_policy', 'mock_location_policy', 'max_time_drift_seconds'], null],
            'avisos'    => ['Recordatorios', 'bell', true, ['entry_reminder_minutes', 'entry_reminder_timing', 'exit_reminder_minutes', 'exit_reminder_timing'], null],
        ],
        'Sistema' => [
            'creditos'  => ['Créditos', 'award', $isRoot && $has('credit_name'), ['credit_label', 'credit_name', 'credit_url', 'credit_on_login', 'credit_on_panel'], null],
        ],
    ];
    $groups = array_filter(array_map(fn ($items) => array_filter($items, fn ($s) => $s[2]), $groups));
    $sections = array_merge(...array_values($groups));

    // Pestaña a abrir: la del primer campo con error, o la pedida
    $errorFields = array_unique(array_map(fn ($k) => \Illuminate\Support\Str::before($k, '.'), array_keys($errors->messages())));
    $tabsWithError = array_keys(array_filter($sections, fn ($s) => array_intersect($s[3], $errorFields)));
    $tab = $tabsWithError[0] ?? (isset($sections[$tab]) ? $tab : 'marca');

    $stored = fn (string $key) => old($key, $row->{$key});
    $val = fn (string $key) => old($key, $values[$key] ?? null);
    $inh = fn (string $key) => $inherited->{$key};
    $ownerName = $isGlobal ? 'la plataforma' : $tenant->company_name;
    $raster = 'image/png,image/jpeg,image/webp,image/svg+xml,.svg';
    $images = [
        // [etiqueta, url, accept, ayuda, lado mayor al convertir un SVG a PNG (panel.js, data-svg-to-png), formatos]
        'logo'      => ['Logo (fondo claro)', $values['logo_url'], $raster, 'Se usa en el panel y dentro de la app.', 1200, 'PNG, JPG, WebP o SVG · máx. 2 MB'],
        'logo_dark' => ['Logo (fondo oscuro)', $values['logo_dark_url'], $raster, 'Versión clara para el tema oscuro. Si no lo subes se usa el logo normal.', 1200, 'PNG, JPG, WebP o SVG · máx. 2 MB'],
        'favicon'   => ['Favicon', $values['favicon_url'], 'image/png,image/x-icon,.ico,image/svg+xml,.svg', 'El ícono de la pestaña del navegador. Cuadrado, 32×32 o 64×64.', 256, 'PNG, ICO o SVG · máx. 2 MB'],
        'app_logo'  => ['Logo del inicio de sesión', $values['app_logo_url'], $raster, 'Sale al iniciar sesión en la web y en la app; no cambia el del panel. Se ve al volver a abrir la app. Sin imagen: el que trae el sistema.', 1200, 'PNG, JPG, WebP o SVG · máx. 2 MB'],
        'splash'    => ['Ícono de la app (celular)', $values['splash_url'], $raster, 'Ícono que queda en el celular y pantalla de arranque; cambia también el de la pestaña. Cuadrado, mejor 512×512. Al cambiarlo se prepara sola una versión nueva de la app en unas horas y los celulares la reciben como actualización.', 1024, 'PNG, JPG, WebP o SVG · 512×512'],
    ];
    // La app instalada es una sola para todas las empresas: su ícono y su logo se cambian en la plataforma
    if (! $isGlobal) {
        unset($images['splash'], $images['app_logo']);
    }
    $colors = [
        'primary_color'   => ['Primario', 'Botones, enlaces y elementos activos.'],
        'secondary_color' => ['Secundario', 'Detalles y acentos de la marca.'],
        'accent_color'    => ['Acento', 'Estados positivos y resaltados en la app.'],
        'navbar_color'    => ['Barra de navegación', 'Barra superior de la app.'],
    ];
    if ($isGlobal && $has('login_color')) {
        $colors['login_color'] = ['Login de la app', 'Rojo de la app del celular: inicio de sesión y pantallas por dentro. Los dorados usan el color Secundario.'];
    }
    $colorOf = fn ($settings, string $key) => match ($key) {
        'primary_color'   => $settings->primaryColor(),
        'secondary_color' => $settings->secondaryColor(),
        'accent_color'    => $settings->accentColor(),
        'login_color'     => $settings->loginColor(),
        default           => $settings->navbarColor(),
    };
    $previewColor = fn (string $key) => $colorOf($effective, $key);
    // El que queda al vaciar el campo: el de la plataforma y, en la plataforma, el de fábrica
    $emptyColor = fn (string $key) => $colorOf($isGlobal ? new \App\Modules\Core\Models\TenantSetting() : $inherited, $key);
    $colorKeys = ['primary_color', 'secondary_color', 'accent_color', 'navbar_color', 'login_color'];
@endphp

@include('settings.partials.header', [
    'title' => 'Marca y personalización',
    'subtitle' => 'Logotipos, colores, políticas de la app y reglas de asistencia de ' . rtrim($ownerName, '.') . '.',
    'pill' => $isGlobal ? null : ['blue', $tenant->company_name],
    'active' => 'branding',
])

@if($isGlobal)
    <div class="cfg-scope" role="status">
        <i class="bi bi-globe-americas" aria-hidden="true"></i>
        <span><strong>Valores por defecto de la plataforma.</strong> Los usan todas las empresas que no definieron los suyos. Para personalizar una sola, elígela en el selector de arriba.</span>
    </div>
@endif

<form method="POST" action="{{ route('settings.branding.update') }}" enctype="multipart/form-data" id="brandingForm" class="cfg-layout" novalidate>
    @csrf @method('PUT')
    <input type="hidden" name="tab" value="{{ $tab }}">

    @include('settings.partials.nav')

    <div class="cfg-content">
        <div class="cfg-columns">
            <div class="tab-content cfg-panes">
                @foreach($sections as $key => $section)
                    <div class="tab-pane {{ $tab === $key ? 'show active' : '' }}" id="pane-{{ $key }}" role="tabpanel" aria-labelledby="tab-{{ $key }}" tabindex="-1">
                        @include('settings.branding.' . $key)
                    </div>
                @endforeach
            </div>
            @include('settings.branding.preview')
        </div>

        <div class="cfg-savebar">
            <span class="cfg-help m-0" id="saveState" data-dirty="Hay cambios sin guardar">
                @if($row->updated_at)
                    <strong>Último cambio:</strong> {{ $row->updated_at->setTimezone(tenant_timezone())->format('d/m/Y h:i a') }}
                @endif
            </span>
            <button type="submit" class="btn btn-primary cfg-btn"><i class="bi bi-floppy2-fill me-2"></i>Guardar configuración</button>
        </div>
    </div>
</form>
@endsection

@section('scripts')
<script>
(function () {
    const form = document.getElementById('brandingForm');
    const preview = document.getElementById('brandPreview');
    const HEX = /^#[0-9A-Fa-f]{6}$/;
    const $$ = (sel) => [...document.querySelectorAll(sel)];

    function contrastText(hex) {
        const c = [1, 3, 5].map((i) => parseInt(hex.substr(i, 2), 16) / 255)
            .map((v) => v <= 0.03928 ? v / 12.92 : Math.pow((v + 0.055) / 1.055, 2.4));
        const l = 0.2126 * c[0] + 0.7152 * c[1] + 0.0722 * c[2];
        return 1.05 / (l + 0.05) >= (l + 0.05) / 0.0589 ? '#FFFFFF' : '#0F172A';
    }

    {{-- ── Vista previa: colores ── --}}
    const vars = { primary_color: 'primary', secondary_color: 'secondary', accent_color: 'accent', navbar_color: 'navbar', login_color: 'login' };
    const current = {{ Js::from(array_combine($colorKeys, array_map($previewColor, $colorKeys))) }};
    {{-- Sin color de barra elegido la app usa el de su plantilla (app_design.dart, _Palette); el Primario solo manda en la clásica --}}
    let customNavbar = @json($effective->hasCustomNavbar());
    let appDesign = {{ Js::from(old('app_design', $effective->appDesign())) }};
    const designBar = { dorado: () => current.secondary_color, carbon: () => '#1E1A19', casa: () => '#FBF4E9' };
    const put = (name, hex) => {
        preview.style.setProperty('--p-' + name, hex);
        preview.style.setProperty('--p-' + name + '-text', contrastText(hex));
    };
    function paintAll() {
        Object.entries(current).forEach(([key, hex]) => put(vars[key], hex));
        const app = appDesign === 'clasico' ? current.primary_color : current.login_color;
        put('app', app);
        put('appbar', customNavbar ? current.navbar_color : (designBar[appDesign]?.() ?? '#FFFFFF'));
    }
    function paint(key, hex) {
        if (!HEX.test(hex)) return;
        current[key] = hex;
        paintAll();
    }

    {{-- Selector de color ↔ texto hexadecimal --}}
    $$('[data-color-picker]').forEach((picker) => {
        const key = picker.dataset.colorPicker;
        const text = document.querySelector('[data-color-text="' + key + '"]');
        const sync = () => {
            const v = text.value.trim();
            const hex = v === '' ? text.placeholder : v;
            if (key === 'navbar_color' && v !== '') customNavbar = true;
            if (HEX.test(hex)) { picker.value = hex.toLowerCase(); paint(key, hex); }
        };
        picker.addEventListener('input', () => { text.value = picker.value.toUpperCase(); sync(); });
        text.addEventListener('input', sync);
        if (text.value.trim() !== '') sync();
    });
    $$('[name="app_design"]').forEach((r) => r.addEventListener('change', () => { appDesign = r.value; paintAll(); }));
    paintAll();

    {{-- ── Vista previa: imágenes (al deshacer vuelve la guardada) ── --}}
    $$('[data-preview]').forEach((img) => { img.dataset.saved = img.getAttribute('src'); });
    $$('[data-preview-input]').forEach((input) => {
        let url = null;
        input.addEventListener('change', () => {
            if (url) URL.revokeObjectURL(url);
            const file = input.files[0];
            url = file ? URL.createObjectURL(file) : null;
            $$('[data-preview="' + input.dataset.previewInput + '"]').forEach((img) => {
                const src = url || img.dataset.saved;
                if (src) img.src = src;
                img.classList.toggle('d-none', !src);
            });
        });
    });
    const photo = document.querySelector('[data-preview-photo]');
    const photoInput = document.getElementById('login_backgrounds_add');
    if (photo && photoInput) {
        const saved = photo.style.backgroundImage;
        let url = null;
        photoInput.addEventListener('change', () => {
            if (url) URL.revokeObjectURL(url);
            url = photoInput.files[0] ? URL.createObjectURL(photoInput.files[0]) : null;
            photo.style.backgroundImage = url ? 'url("' + url + '")' : saved;
        });
    }

    {{-- ── Vista previa: nombre y textos ── --}}
    const tradeName = document.getElementById('trade_name');
    const footer = document.getElementById('login_texts_footer');
    const name = () => tradeName.value.trim() || tradeName.placeholder;
    function writeText(key, value) {
        if (key === 'footer') value = value.replaceAll('{empresa}', name()).replaceAll('{año}', @json(date('Y')));
        $$('[data-preview-text="' + key + '"]').forEach((el) => { el.textContent = value; el.hidden = value.trim() === ''; });
        $$('[data-preview-metrics] > div').forEach((cell) => { cell.hidden = [...cell.children].every((c) => c.textContent.trim() === ''); });
        $$('[data-preview-metrics]').forEach((box) => { box.hidden = [...box.children].every((c) => c.hidden); });
    }
    $$('[data-login-text]').forEach((input) => {
        const write = () => writeText(input.dataset.loginText, input.value);
        input.addEventListener('input', write);
        write();
    });
    const writeName = () => {
        $$('[data-preview-name]').forEach((el) => { el.textContent = name(); });
        if (footer) writeText('footer', footer.value);
    };
    tradeName.addEventListener('input', writeName);
    if (tradeName.value.trim() !== '') writeName();

    {{-- ── Vista previa: pantalla que se mira ── --}}
    function showView(view) {
        $$('[data-preview-view]').forEach((b) => { const on = b.dataset.previewView === view; b.classList.toggle('is-active', on); b.setAttribute('aria-pressed', on); });
        $$('[data-preview-pane]').forEach((p) => { p.hidden = p.dataset.previewPane !== view; });
    }
    $$('[data-preview-view]').forEach((b) => b.addEventListener('click', () => showView(b.dataset.previewView)));
    {{-- Al editar algo que solo se ve en otra pantalla, la vista previa pasa a esa pantalla --}}
    const viewOf = { app_logo: 'login', login_color: 'app', navbar_color: 'app', app_title: 'app', app_subtitle: 'app', title: 'login', subtitle: 'login', footer: 'login' };
    form.addEventListener('focusin', (e) => {
        const d = e.target.dataset;
        const key = d.previewInput || d.colorPicker || d.colorText || d.loginText;
        if (key) showView(viewOf[key] || (d.loginText ? 'login' : 'panel'));
    });

    {{-- ── La vista previa solo sale en las pestañas de marca y muestra la pantalla que toca ── --}}
    function onTab(btn) {
        preview.hidden = !btn.dataset.view;
        if (btn.dataset.view) showView(btn.dataset.view);
    }
    $$('.cfg-nav [data-tab]').forEach((btn) => btn.addEventListener('shown.bs.tab', () => onTab(btn)));
    onTab(document.querySelector('.cfg-nav .active'));

    {{-- ── Cambios sin guardar ── --}}
    const state = document.getElementById('saveState');
    const markDirty = (e) => {
        if (e.target.matches('[data-cfg-picker]')) return;
        state.textContent = state.dataset.dirty;
        state.classList.add('is-dirty');
    };
    form.addEventListener('input', markDirty);
    form.addEventListener('change', markDirty);

    {{-- Las horas sin conexión solo aplican si la marcación sin conexión está activa --}}
    const offline = document.getElementById('offline_mode_enabled');
    const hoursRow = document.getElementById('offlineHoursRow');
    if (offline && hoursRow) {
        const offlineOn = () => offline.type === 'checkbox'
            ? offline.checked
            : (offline.value === '' ? offline.dataset.inherited === '1' : offline.value === '1');
        const syncOffline = () => hoursRow.classList.toggle('opacity-50', !offlineOn());
        offline.addEventListener('change', syncOffline);
        syncOffline();
    }
})();
</script>
@endsection
