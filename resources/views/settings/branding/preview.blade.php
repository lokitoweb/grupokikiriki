{{--
    Vista previa en vivo: repite el nombre, los logos, los colores, los textos y la foto que se están editando,
    antes de guardar. $views = pantallas a mostrar (panel, login, app). La pinta el script de settings/branding.
--}}
@php
    $previewTexts = $effective->loginTexts();
    $previewIcon  = $effective->faviconUrl() ?? asset('favicon.ico') . '?v=3';
@endphp
<article class="cfg-card is-preview" style="--span: 5" aria-label="Vista previa">
    <header class="cfg-card-head"><div>
        <h2 class="cfg-card-title">Vista previa</h2>
        <p class="cfg-help mt-0 mb-0">{{ ['panel' => 'Así queda el panel mientras editas.', 'login' => 'Así queda el acceso web mientras editas.', 'app' => 'Así queda la app con tu marca.', 'login app' => 'Así quedan el acceso web y la app mientras editas.'][implode(' ', $views)] }}</p>
    </div></header>
    <div class="cfg-card-body">
    {{-- Panel --}}
    @if(in_array('panel', $views, true))
    <div class="pv-frame" aria-hidden="true">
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
                <div class="pv-bars">@foreach([62, 88, 46, 95, 78, 70] as $h)<i style="height: {{ $h }}%"></i>@endforeach</div>
            </div>
        </div>
    </div>
    @endif

    {{-- Inicio de sesión web --}}
    @if(in_array('login', $views, true))
    <div class="pv-frame" aria-hidden="true">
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
            @if($isGlobal && $has('credit_name'))<div class="pv-credit" data-preview-credit @if(! $effective->credit_on_login) hidden @endif><span>{{ $effective->credit_label }}</span> <b>{{ $effective->credit_name }}</b></div>@endif
        </div>
    </div>
    @endif

    {{-- App del celular --}}
    @if(in_array('app', $views, true))
    <div class="pv-frame is-plain" aria-hidden="true">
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
    </div>
    @endif
    </div>
</article>
