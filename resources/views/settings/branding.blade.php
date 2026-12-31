@extends('layouts.app')

@section('title', 'Marca y app')

@section('content')
@php
    // Campos que dependen de columnas nuevas de tenant_settings: solo se muestran si existen
    $has = fn (string $column) => in_array($column, $columns, true);
    $isRoot = auth()->user()->isSuperAdmin();

    // Grupo (pestaña) => [ícono, [clave => [título, ayuda, ¿se muestra?, campos (para abrir su grupo si traen error), columnas de 12, vista previa al costado]]]
    // Cada clave es una tarjeta: settings/branding/{clave}.blade.php; las claves están en BrandingWebController::TABS
    $platform = $isRoot && $isGlobal;
    $groups = [
        'Marca' => ['award', [
            'marca' => ['Identidad y contacto', 'El nombre y los datos con los que se presenta el sistema.', true, ['trade_name', 'contact_email', 'contact_phone', 'website', 'address', 'login_email_domain'], 7, ['panel']],
            'logos' => ['Logos e imágenes', 'Arrastra cada archivo a su recuadro o haz clic. Se aplican al guardar.', true, ['logo', 'logo_dark', 'favicon', 'app_logo', 'splash'], 7, ['app']],
            'colores' => ['Colores', 'Toca el cuadro para elegir o escribe el código. El texto sobre cada color se ajusta solo.', true, ['primary_color', 'secondary_color', 'accent_color', 'navbar_color', 'login_color'], 12, []],
        ]],
        'Inicio de sesión' => ['box-arrow-in-right', [
            'textos' => ['Textos', 'Lo que dejes vacío no aparece en la pantalla.', $platform && $has('login_texts'), ['login_texts'], 7, ['login', 'app']],
            'fondos' => ['Fotos de fondo', 'Se alternan con un fundido suave. Usa fotos horizontales (1920×1080), sin texto.', $has('login_backgrounds'), ['login_backgrounds_add', 'login_backgrounds_order', 'login_slide_seconds', 'remove_login_backgrounds'], $platform && $has('login_texts') ? 12 : 7, $platform && $has('login_texts') ? [] : ['login']],
            'login-app' => ['Diseño del inicio de sesión de la app', 'Se ve al volver a abrir la app, sin instalar nada. Usa los colores «Login de la app» y «Secundario»; «Restaurante» y «Diagonal» llevan de fondo la primera foto.', $isGlobal && $has('login_design'), ['login_design'], 12, []],
        ]],
        'App móvil' => ['phone', [
            'plantilla' => ['Diseño de la app por dentro', 'Se ve al volver a abrir la app, sin instalar nada. Usa los colores «Login de la app» y «Secundario»; «Clásico azul» usa el «Primario».', $isGlobal && $has('app_design'), ['app_design'], 12, []],
            'marcacion' => ['Marcación y seguridad', 'Lo que la app exige al registrar una entrada o salida.', true, ['selfie_required', 'face_detection_required', 'offline_mode_enabled', 'offline_max_hours', 'max_gps_accuracy_meters', 'self_password_change'], 7, ['app']],
            'app' => ['Versiones y servidor', 'La conexión y las actualizaciones de la app.', true, ['api_base_url', 'min_supported_version', 'latest_version', 'force_update', 'update_url', 'update_deadline_hours', 'update_notes'], 12, []],
            'privacidad' => ['Política de privacidad', 'Se ve en la página pública de privacidad (la que pide Google Play y App Store) y dentro de la app, en Mi perfil › Privacidad y datos.', $has('privacy_policy'), ['privacy_policy'], 12, []],
        ]],
        'Asistencia' => ['clock-history', [
            'reglas' => ['Reglas de asistencia', 'Valores base propuestos al crear turnos y sucursales, y cuándo se puede marcar.', true, ['default_grace_minutes', 'lunch_minutes', 'lunch_paid', 'vacation_days_per_year', 'punch_requires_schedule', 'punch_time_limits', 'clock_in_early_minutes', 'break_end_early_minutes', 'clock_out_early_minutes', 'trip_work_days', 'trip_rest_days'], 7, []],
            'geocerca' => ['Geocerca y antifraude', 'Qué hace el sistema al marcar fuera del radio o con GPS falso.', true, ['default_geofence_radius', 'geofence_policy', 'mock_location_policy', 'max_time_drift_seconds'], 5, []],
            'avisos' => ['Recordatorios', 'Notificaciones al celular para no olvidar la marcación. Llegan en Android y en iPhone.', true, ['entry_reminder_minutes', 'entry_reminder_timing', 'exit_reminder_minutes', 'exit_reminder_timing'], 12, []],
        ]],
        'Sistema' => ['gear', [
            'creditos' => ['Créditos del desarrollador', ($isGlobal ? 'Quién desarrolló el sistema. Se ve igual en todas las empresas.' : 'Son iguales en todas las empresas: se editan aquí con «Todas las empresas» elegida en el selector superior.'), $isRoot && $has('credit_name'), ['credit_label', 'credit_name', 'credit_url', 'credit_on_login', 'credit_on_panel'], $isGlobal ? 7 : 12, $isGlobal ? ['login'] : []],
        ]],
    ];
    $groups = array_filter(array_map(fn ($g) => [$g[0], array_filter($g[1], fn ($s) => $s[2])], $groups), fn ($g) => $g[1]);
    $sections = array_merge(...array_column($groups, 1));

    // Tarjeta a mostrar (y su grupo): la del primer campo con error, o la pedida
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
        'splash'    => ['Ícono de la app (celular)', $values['splash_url'], $raster, 'El que queda en el celular y al arrancar; cambia también el de la pestaña. Cuadrado, 512×512. Al cambiarlo, los celulares reciben sola una versión nueva en unas horas.', 1024, 'PNG, JPG, WebP o SVG · 512×512'],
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
    'subtitle' => $isGlobal
        ? 'Valores por defecto de la plataforma: los usan las empresas que no definieron los suyos. Para personalizar una sola, elígela arriba.'
        : 'Logotipos, colores, políticas de la app y reglas de asistencia de ' . rtrim($ownerName, '.') . '.',
    'pill' => $isGlobal ? null : ['blue', $tenant->company_name],
    'active' => 'branding',
])

<form method="POST" action="{{ route('settings.branding.update') }}" enctype="multipart/form-data" id="brandingForm" class="cfg-page" novalidate
      style="@foreach(['primary_color' => 'primary', 'secondary_color' => 'secondary', 'accent_color' => 'accent', 'navbar_color' => 'navbar', 'login_color' => 'login'] as $key => $var) --p-{{ $var }}: {{ $previewColor($key) }}; @endforeach">
    @csrf @method('PUT')
    <input type="hidden" name="tab" value="{{ $tab }}">

    <div class="cfg-groups" role="tablist" aria-label="Secciones">
        @foreach($groups as $group => [$icon, $cards])
            @php $slug = \Illuminate\Support\Str::slug($group); $open = isset($cards[$tab]); @endphp
            <button type="button" class="cfg-group {{ $open ? 'active' : '' }}" id="tab-{{ $slug }}" role="tab" data-bs-toggle="tab" data-bs-target="#pane-{{ $slug }}" data-tab="{{ array_key_first($cards) }}" aria-controls="pane-{{ $slug }}" aria-selected="{{ $open ? 'true' : 'false' }}">
                <i class="bi bi-{{ $icon }}" aria-hidden="true"></i>
                <span><strong>{{ $group }}</strong><small>{{ count($cards) === 1 ? '1 sección' : count($cards) . ' secciones' }}</small></span>
                @if(array_intersect(array_keys($cards), $tabsWithError))<i class="bi bi-exclamation-circle-fill cfg-group-error" title="Tiene datos por corregir"></i>@endif
            </button>
        @endforeach
    </div>

    <div class="tab-content">
        @foreach($groups as $group => [$icon, $cards])
            @php $slug = \Illuminate\Support\Str::slug($group); @endphp
            <div class="tab-pane {{ isset($cards[$tab]) ? 'show active' : '' }}" id="pane-{{ $slug }}" role="tabpanel" aria-labelledby="tab-{{ $slug }}" tabindex="-1">
                <div class="cfg-cards">
                    @foreach($cards as $key => [$title, $help, , , $span, $views])
                        <x-settings.card :key="$key" :title="$title" :help="$help" :span="$span" :error="in_array($key, $tabsWithError, true)">
                            @include('settings.branding.' . $key)
                        </x-settings.card>
                        @includeWhen($views, 'settings.branding.preview', ['views' => $views])
                    @endforeach
                </div>
            </div>
        @endforeach
    </div>

    <div class="cfg-savebar">
        <span class="cfg-help m-0" id="saveState" data-dirty="Hay cambios sin guardar">
            @if($row->updated_at)
                <strong>Último cambio:</strong> {{ $row->updated_at->setTimezone(tenant_timezone())->format('d/m/Y h:i a') }}
            @endif
        </span>
        <button type="submit" class="btn btn-primary cfg-btn"><i class="bi bi-check-lg me-2"></i>Guardar configuración</button>
    </div>
</form>
@endsection

@section('scripts')
<script>
(function () {
    const form = document.getElementById('brandingForm');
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
        form.style.setProperty('--p-' + name, hex);
        form.style.setProperty('--p-' + name + '-text', contrastText(hex));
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

    {{-- ── Fotos de fondo: cambiar, eliminar y ordenar. Lo que se ve en la rejilla es lo que se guarda ── --}}
    const grid = document.querySelector('[data-photos]');
    if (grid) {
        const add = document.getElementById('login_backgrounds_add');
        const zone = add.closest('.cfg-drop');
        const files = document.getElementById('loginPhotosFiles');
        const order = document.getElementById('loginPhotosOrder');
        const undo = document.getElementById('loginPhotosUndo');
        const max = Number(grid.dataset.max);
        const cards = () => [...grid.querySelectorAll('.cfg-photo')];
        const picked = new Map(); {{-- foto → archivo nuevo --}}
        const saved = cards().map((card) => [card, card.querySelector('img').src]);

        function draw() {
            const list = cards();
            list.forEach((card, i) => {
                card.querySelector('.cfg-photo-num').textContent = i + 1;
                card.querySelector('[data-photo-move="-1"]').disabled = i === 0;
                card.querySelector('[data-photo-move="1"]').disabled = i === list.length - 1;
            });
            zone.hidden = list.length >= max;
            if (list[0]) $$('[data-preview-photo]').forEach((el) => { el.style.backgroundImage = 'url("' + list[0].querySelector('img').src + '")'; });
        }
        function commit() {
            draw();
            const upload = new DataTransfer();
            const items = cards().map((card) => picked.has(card) ? 'new:' + (upload.items.add(picked.get(card)), upload.files.length - 1) : card.dataset.path);
            files.files = upload.files;
            {{-- El primero va vacío: así también llega la lista cuando se eliminan todas --}}
            order.replaceChildren(...['', ...items].map((value) => Object.assign(document.createElement('input'), { type: 'hidden', name: 'login_backgrounds_order[]', value })));
            undo.hidden = false;
            files.dispatchEvent(new Event('change', { bubbles: true }));
        }
        {{-- Los mismos límites del servidor, avisados antes de guardar --}}
        async function usable(file) {
            if (!add.accept.split(',').includes(file.type)) return false; {{-- panel.js ya avisa del tipo --}}
            const image = await createImageBitmap(file).catch(() => null);
            const problem = !image ? 'no se pudo leer' : file.size > 6144 * 1024 ? 'pesa más de 6 MB' : image.width < 1024 || image.height < 576 ? 'es muy chica: mínimo 1024 × 576 px' : null;
            if (problem) window.Panel.toast('«' + file.name + '» ' + problem + '.', 'warning');
            return !problem;
        }
        function put(card, file) {
            const img = card.querySelector('img');
            if (picked.has(card)) URL.revokeObjectURL(img.src);
            picked.set(card, file);
            img.src = URL.createObjectURL(file);
        }

        grid.addEventListener('change', async (e) => {
            const input = e.target;
            const chosen = [...input.files];
            if (!chosen.length) return;
            const good = [];
            for (const file of chosen) if (await usable(file)) good.push(file);
            input.value = '';
            const card = input.closest('.cfg-photo');
            if (!good.length) return;
            if (card) {
                put(card, good[0]);
            } else {
                const room = max - cards().length;
                if (good.length > room) window.Panel.toast('Puedes tener hasta ' + max + ' fotos: se agregaron ' + room + '.', 'warning');
                good.slice(0, room).forEach((file) => {
                    const fresh = document.getElementById('photoTemplate').content.firstElementChild.cloneNode(true);
                    put(fresh, file);
                    zone.before(fresh);
                });
            }
            commit();
        });
        grid.addEventListener('click', (e) => {
            const button = e.target.closest('button');
            const card = button?.closest('.cfg-photo');
            if (!card) return;
            if ('photoChange' in button.dataset) return card.querySelector('input[type="file"]').click();
            if ('photoRemove' in button.dataset) {
                const next = card.nextElementSibling.querySelector('[data-photo-remove], input') || undo;
                card.remove();
                picked.delete(card);
                commit();
                return next.focus();
            }
            const list = cards();
            const other = list[list.indexOf(card) + Number(button.dataset.photoMove)];
            Number(button.dataset.photoMove) < 0 ? other.before(card) : other.after(card);
            commit();
            (button.disabled ? card.querySelector('[data-photo-move]:not(:disabled)') : button)?.focus();
        });

        {{-- Arrastrar para ordenar --}}
        let moving = null;
        let before = '';
        const sequence = () => cards().map((card) => saved.findIndex(([c]) => c === card) + ':' + card.querySelector('img').src).join('|');
        grid.addEventListener('dragstart', (e) => {
            moving = e.target.closest?.('.cfg-photo');
            if (!moving) return;
            before = sequence();
            e.dataTransfer.effectAllowed = 'move';
            e.dataTransfer.setData('text/plain', '');
            requestAnimationFrame(() => moving?.classList.add('is-moving'));
        });
        grid.addEventListener('dragover', (e) => {
            if (!moving) return;
            e.preventDefault();
            e.dataTransfer.dropEffect = 'move';
            const over = e.target.closest('.cfg-photo');
            if (!over || over === moving) return;
            const list = cards();
            list.indexOf(over) > list.indexOf(moving) ? over.after(moving) : over.before(moving);
        });
        grid.addEventListener('drop', (e) => { if (moving) e.preventDefault(); });
        grid.addEventListener('dragend', () => {
            if (!moving) return;
            moving.classList.remove('is-moving');
            moving = null;
            if (sequence() !== before) commit();
        });

        undo.addEventListener('click', () => {
            cards().forEach((card) => card.remove());
            picked.clear();
            saved.forEach(([card, src]) => { card.querySelector('img').src = src; zone.before(card); });
            files.value = '';
            order.replaceChildren();
            undo.hidden = true;
            draw();
        });
        'touched' in grid.dataset ? commit() : draw();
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

    {{-- ── Vista previa: créditos del acceso ── --}}
    const credit = ['credit_label', 'credit_name', 'credit_on_login'].map((id) => document.getElementById(id));
    if (credit.every(Boolean)) credit.forEach((input) => input.addEventListener('input', () => $$('[data-preview-credit]').forEach((el) => {
        el.children[0].textContent = credit[0].value;
        el.children[1].textContent = credit[1].value;
        el.hidden = !credit[2].checked;
    })));

    {{-- ── Diseños de la app: el elegido se ve en grande ── --}}
    $$('.cfg-designer').forEach((box) => box.addEventListener('change', (e) => {
        const card = e.target.closest('.cfg-design');
        box.querySelector('[data-design-image]').src = card.querySelector('img').src;
        box.querySelector('[data-design-name]').textContent = card.querySelector('.cfg-design-name').textContent;
    }));

    {{-- ── Jornada de ejemplo con el refrigerio escrito ── --}}
    const lunch = document.getElementById('lunch_minutes');
    const day = document.querySelector('[data-day]');
    if (lunch && day) lunch.addEventListener('input', () => {
        const min = Math.min(240, Math.max(0, parseInt(lunch.value || lunch.placeholder, 10) || 0));
        day.style.setProperty('--l', min);
        day.querySelector('[data-day-lunch]').textContent = min + ' min';
        day.querySelector('[data-day-back]').textContent = (12 + Math.floor(min / 60)) + ':' + String(min % 60).padStart(2, '0');
    });

    {{-- ── Al guardar se vuelve a la tarjeta que se estaba editando (campo oculto «tab») ── --}}
    const tab = form.querySelector('input[name="tab"]');
    const box = form.closest('.panel-content');
    const distance = (el) => el.getBoundingClientRect().top - box.getBoundingClientRect().top - 16;
    form.addEventListener('focusin', (e) => { const card = e.target.closest('[data-section]'); if (card) tab.value = card.dataset.section; });
    {{-- En el celular la barra de grupos se desliza: el abierto queda a la vista --}}
    const reveal = (b) => { b.parentElement.scrollLeft = b.offsetLeft - b.parentElement.offsetLeft - 40; };
    $$('.cfg-group').forEach((b) => b.addEventListener('shown.bs.tab', () => {
        reveal(b);
        tab.value = b.dataset.tab;
        if (distance(form) < 0) box.scrollTop += distance(form);
    }));
    reveal(document.querySelector('.cfg-group.active'));
    if (document.querySelector('.cfg-group.active').dataset.tab !== tab.value) box.scrollTop += distance(document.getElementById('sec-' + tab.value));

    {{-- ── Cambios sin guardar ── --}}
    const state = document.getElementById('saveState');
    const markDirty = () => {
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
