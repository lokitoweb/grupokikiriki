@extends('layouts.app')

@section('title', 'Configuración de la app móvil')

@section('content')
@php
    use App\Modules\Core\Models\CompanyConfiguration;
    use App\Modules\HR\Models\EmployeeDocument;

    $children = [
        'mobile_documents_upload'  => 'mobile_documents_enabled',
        'mobile_payment_info_edit' => 'mobile_payment_info_enabled',
        'mobile_uniforms_edit'     => 'mobile_uniforms_enabled',
    ];

    $flagIcons = [
        'mobile_payslips_enabled'     => 'bi-cash-coin',
        'mobile_documents_enabled'    => 'bi-folder2-open',
        'mobile_documents_upload'     => 'bi-cloud-arrow-up',
        'mobile_payment_info_enabled' => 'bi-bank',
        'mobile_payment_info_edit'    => 'bi-pencil-square',
        'mobile_uniforms_enabled'     => 'bi-person-badge',
        'mobile_uniforms_edit'        => 'bi-rulers',
        'lock_verified_payment_info'  => 'bi-shield-lock-fill',
    ];

    $docIcons = [
        'dni'              => 'bi-person-vcard',
        'cv'               => 'bi-file-earmark-person',
        'contract'         => 'bi-file-earmark-text',
        'proof_of_address' => 'bi-house-check',
        'certificate'      => 'bi-award',
        'other'            => 'bi-file-earmark',
    ];

    $groups = ['App móvil' => ['modulos' => ['Módulos y permisos', 'toggles2'], 'legajo' => ['Legajo obligatorio', 'file-earmark-lock'], 'geocerca' => ['Geocerca', 'geo-alt']]];
    $tab = $errors->any() ? 'legajo' : request('tab'); // solo el legajo tiene datos que se validan
    $tab = isset($groups['App móvil'][$tab]) ? $tab : 'modulos';
@endphp

@include('settings.partials.header', [
    'title' => 'Configuración de la app móvil',
    'subtitle' => 'Secciones visibles, permisos de edición y legajo obligatorio para los colaboradores en su celular.',
    'pill' => $config ? ['emerald', 'Empresa activa'] : ['amber', 'Selecciona una empresa'],
    'active' => 'mobile',
])

@if(! $config)
    <section class="cfg-section cfg-empty">
        <i class="bi bi-phone" aria-hidden="true"></i>
        <h2 class="cfg-section-title">Esta configuración es de cada empresa</h2>
        <p class="cfg-help">Las funciones y permisos de la app se definen por razón social. Elige una empresa en el selector «Todas las empresas», arriba a la izquierda, para configurarla.</p>
    </section>
@else

@php
    $parents = array_diff(array_keys(CompanyConfiguration::FLAGS), array_keys($children));
    $on = fn (array $flags) => count(array_filter($flags, fn ($f) => $config->{$f}));
@endphp
<div class="cfg-stats">
    @foreach([
        ['grid', $on($parents) . ' / ' . count($parents), 'Módulos activos'],
        ['pencil-square', $on(array_keys($children)) . ' / ' . count($children), 'Ediciones permitidas'],
        ['file-earmark-check', count($config->requiredDocuments()), 'Docs. obligatorios'],
        ['cloud-arrow-up', $config->max_upload_mb . ' MB', 'Límite por archivo'],
    ] as [$icon, $figure, $text])
        <div><i class="bi bi-{{ $icon }}" aria-hidden="true"></i><span><strong>{{ $figure }}</strong><span class="cfg-help">{{ $text }}</span></span></div>
    @endforeach
</div>

<form method="POST" action="{{ route('settings.mobile.update') }}" class="cfg-layout">
    @csrf @method('PUT')
    <input type="hidden" name="tab" value="{{ $tab }}">
    @include('settings.partials.nav')

    <div class="cfg-content">
        <div class="tab-content cfg-panes">
            <div class="tab-pane {{ $tab === 'modulos' ? 'show active' : '' }}" id="pane-modulos" role="tabpanel" aria-labelledby="tab-modulos" tabindex="-1">
                <x-settings.section title="Módulos y permisos del colaborador" help="Activa o restringe las secciones visibles en la aplicación móvil." flush>
                    @foreach(CompanyConfiguration::FLAGS as $flag => [$label, $desc])
                        <div class="cfg-row {{ isset($children[$flag]) ? 'is-child' : '' }}" data-parent="{{ $children[$flag] ?? '' }}">
                            <div class="form-switch cfg-toggle p-0">
                                <i class="bi {{ $flagIcons[$flag] ?? 'bi-sliders' }}" aria-hidden="true"></i>
                                <label for="flag_{{ $flag }}"><span class="cfg-item-title">{{ $label }}</span><span class="cfg-help mt-0">{{ $desc }}</span></label>
                                <input class="form-check-input flex-shrink-0 m-0" type="checkbox" role="switch" name="{{ $flag }}" value="1" id="flag_{{ $flag }}" @checked($config->{$flag})>
                            </div>
                        </div>
                    @endforeach
                </x-settings.section>
            </div>

            <div class="tab-pane {{ $tab === 'legajo' ? 'show active' : '' }}" id="pane-legajo" role="tabpanel" aria-labelledby="tab-legajo" tabindex="-1">
                <x-settings.section title="Legajo obligatorio" help="Documentos requeridos para el avance y validación del onboarding.">
                    <div class="cfg-choices">
                        @foreach(EmployeeDocument::TYPES as $type => $label)
                            <label class="cfg-choice align-items-center" for="req_{{ $type }}">
                                <input class="form-check-input m-0" type="checkbox" name="required_documents[]" value="{{ $type }}" id="req_{{ $type }}" @checked(in_array($type, $config->requiredDocuments(), true))>
                                <i class="bi {{ $docIcons[$type] ?? 'bi-file-earmark' }}" aria-hidden="true"></i>
                                <span class="cfg-choice-title">{{ $label }}</span>
                            </label>
                        @endforeach
                    </div>
                </x-settings.section>
                <x-settings.section title="Tamaño de los archivos">
                    <x-settings.field type="number" name="max_upload_mb" label="Tamaño máximo por archivo" icon="cloud-arrow-up" suffix="MB" min="1" max="20" required :value="$config->max_upload_mb" help="Permitido entre 1 y 20 MB por documento." />
                </x-settings.section>
            </div>

            <div class="tab-pane {{ $tab === 'geocerca' ? 'show active' : '' }}" id="pane-geocerca" role="tabpanel" aria-labelledby="tab-geocerca" tabindex="-1">
                <x-settings.section title="Marcación fuera de geocerca" help="Se gestiona en conjunto con la selfie, la marcación sin conexión y la precisión de geocerca.">
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
                        <div>
                            <span class="cfg-help mt-0">Política actual</span>
                            <span class="cfg-item-title">{{ CompanyConfiguration::GEOFENCE_POLICIES[$config->geofence_policy][0] ?? label('geofence_policy', $config->geofence_policy) }}</span>
                        </div>
                        <a href="{{ route('settings.branding', ['tab' => 'geocerca']) }}" class="btn btn-outline-secondary cfg-btn"><i class="bi bi-sliders me-2"></i>Ir a Reglas operativas</a>
                    </div>
                </x-settings.section>
            </div>
        </div>

        <div class="cfg-savebar">
            <span class="cfg-help m-0">@if($config->updated_at)<strong>Último cambio:</strong> {{ $config->updated_at->format('d/m/Y h:i a') }}@endif</span>
            <button type="submit" class="btn btn-primary cfg-btn"><i class="bi bi-floppy2-fill me-2"></i>Guardar configuración móvil</button>
        </div>
    </div>
</form>
@endif
@endsection

@section('scripts')
<script>
    {{-- Un permiso de edición se desactiva si su módulo principal está apagado --}}
    document.querySelectorAll('[data-parent]').forEach((row) => {
        const parentId = row.dataset.parent;
        if (!parentId) return;
        const parent = document.getElementById('flag_' + parentId);
        const input = row.querySelector('input');
        const sync = () => {
            const isEnabled = parent && parent.checked;
            row.classList.toggle('opacity-50', !isEnabled);
            if (input) input.disabled = !isEnabled;
        };
        if (parent) {
            parent.addEventListener('change', sync);
            sync();
        }
    });
</script>
@endsection
