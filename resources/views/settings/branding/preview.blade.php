{{--
    Vista previa en vivo: repite el nombre, los logos, los colores, los textos y la foto que se están editando,
    antes de guardar. Tres pantallas: panel, inicio de sesión web y app. La pinta el script de settings/branding.
--}}
@php
    $previewTexts = $effective->loginTexts();
    $previewIcon  = $effective->faviconUrl() ?? asset('favicon.ico') . '?v=3';
@endphp
<aside class="cfg-preview" id="brandPreview" aria-label="Vista previa" @if($isGlobal) data-app-design="{{ old('app_design', $effective->appDesign()) }}" @endif
       style="@foreach(['primary_color' => 'primary', 'secondary_color' => 'secondary', 'accent_color' => 'accent', 'navbar_color' => 'navbar', 'login_color' => 'login'] as $key => $var) --p-{{ $var }}: {{ $previewColor($key) }}; @endforeach">
    <div class="cfg-preview-head">
        <div>
            <div class="cfg-section-title">Vista previa</div>
            <span class="cfg-help m-0" id="previewNote">Cambia mientras editas</span>
        </div>
        <div class="seg-tabs" role="group" aria-label="Pantalla de la vista previa">
            @foreach(['panel' => 'Panel', 'login' => 'Acceso web', 'app' => 'App'] as $view => $label)
                <button type="button" class="seg-tab {{ $view === 'panel' ? 'is-active' : '' }}" data-preview-view="{{ $view }}" aria-pressed="{{ $view === 'panel' ? 'true' : 'false' }}">{{ $label }}</button>
            @endforeach
        </div>
    </div>

    {{-- Panel --}}
    <div class="pv-frame" data-preview-pane="panel" aria-hidden="true">
        <div class="pv-browser"><i></i><i></i><i></i><span class="pv-tab"><img src="{{ $previewIcon }}" alt="" data-preview="favicon"><b data-preview-name>{{ $effective->tradeName() }}</b></span></div>
        <div class="pv-panel">
            <div class="pv-side">
                <img src="{{ $effective->displayLogoUrl() }}" alt="" data-preview="logo" class="pv-logo">
                <span class="is-active"><i class="bi bi-speedometer2"></i>Dashboard</span>
                <span><i class="bi bi-people"></i>Personal</span>
                <span><i class="bi bi-clock-history"></i>Marcaciones</span>
                <span><i class="bi bi-calendar3"></i>Horarios</span>
            </div>
            <div class="pv-main">
                <div class="pv-main-head"><b>Asistencia de hoy</b><span class="pv-btn">Nuevo</span></div>
                <div class="pv-cards"><div><small>Presentes</small><b>18</b></div><div><small>Tardanzas</small><b>2</b></div></div>
                @foreach([['Turno mañana', 'Puntual', 'accent'], ['Turno tarde', 'Por iniciar', 'secondary']] as [$text, $tag, $tone])
                    <div class="pv-line"><span>{{ $text }}</span><em class="is-{{ $tone }}">{{ $tag }}</em></div>
                @endforeach
            </div>
        </div>
    </div>

    {{-- Inicio de sesión web --}}
    <div class="pv-frame" data-preview-pane="login" aria-hidden="true" hidden>
        <div class="pv-browser"><i></i><i></i><i></i><span class="pv-tab"><img src="{{ $previewIcon }}" alt="" data-preview="favicon"><b>Iniciar sesión</b></span></div>
        <div class="pv-login" style="background-image: url('{{ $effective->loginBackgroundUrls()[0] }}')" data-preview-photo>
            <div class="pv-login-body">
                <div class="pv-metrics" data-preview-metrics>
                    @foreach([1, 2, 3] as $n)
                        <div><b data-preview-text="metric{{ $n }}">{{ $previewTexts["metric{$n}"] }}</b><small data-preview-text="metric{{ $n }}_text">{{ $previewTexts["metric{$n}_text"] }}</small></div>
                    @endforeach
                </div>
                <div class="pv-card">
                    <img src="{{ $effective->appLogoUrl() }}" alt="" data-preview="app_logo">
                    <b data-preview-text="title">{{ $previewTexts['title'] }}</b>
                    <small data-preview-text="subtitle">{{ $previewTexts['subtitle'] }}</small>
                    <span class="pv-input">Correo corporativo</span><span class="pv-input">Contraseña</span>
                    <span class="pv-enter">Ingresar al sistema</span>
                </div>
            </div>
            <div class="pv-foot" data-preview-text="footer">{{ $effective->loginFooter() }}</div>
        </div>
    </div>

    {{-- App del celular --}}
    <div class="pv-frame is-plain" data-preview-pane="app" aria-hidden="true" hidden>
        <div class="pv-phones">
            <figure>
                <div class="pv-phone">
                    <div class="pv-phone-hero"><img src="{{ $effective->appLogoUrl() }}" alt="" data-preview="app_logo"></div>
                    <div class="pv-phone-body">
                        <b data-preview-text="app_title">{{ $previewTexts['app_title'] }}</b>
                        <small data-preview-text="app_subtitle">{{ $previewTexts['app_subtitle'] }}</small>
                        <span class="pv-input">Correo</span><span class="pv-input">Contraseña</span>
                        <span class="pv-enter is-app">Ingresar</span>
                    </div>
                </div>
                <figcaption>Acceso</figcaption>
            </figure>
            <figure>
                <div class="pv-phone">
                    <div class="pv-phone-bar"><i class="bi bi-list"></i><b data-preview-name>{{ $effective->tradeName() }}</b><i class="bi bi-bell"></i></div>
                    <div class="pv-phone-body is-inside">
                        <div class="pv-phone-punch"><small>Tu turno</small><b>08:00 – 17:00</b><span>Marcar entrada</span></div>
                        <div class="pv-line"><span>Hoy</span><em class="is-accent">Puntual</em></div>
                        <div class="pv-line"><span>Refrigerio</span><em class="is-secondary">45 min</em></div>
                        <div class="pv-phone-tabs"><i class="bi bi-house-fill"></i><i class="bi bi-calendar3"></i><i class="bi bi-person"></i></div>
                    </div>
                </div>
                <figcaption>Por dentro</figcaption>
            </figure>
        </div>
        <p class="cfg-help mb-0 mt-2 text-center">Referencia de logo, textos y colores.{{ $isGlobal ? ' La plantilla exacta se ve en «Diseño por dentro».' : '' }}</p>
    </div>
</aside>
