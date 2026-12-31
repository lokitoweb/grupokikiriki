{{-- «Powered by …»: vale para toda la plataforma, solo el Super Admin --}}
@if($isGlobal)
<x-settings.section title="Datos">
    <div class="cfg-fields">
        <x-settings.field name="credit_label" label="Texto previo" icon="chat-left-text" maxlength="40" :value="old('credit_label', $effective->credit_label)" />
        <x-settings.field name="credit_name" label="Nombre de la empresa" icon="building" maxlength="60" :value="old('credit_name', $effective->credit_name)" />
        <x-settings.field type="url" name="credit_url" label="Página web que se abre al hacer clic" icon="link-45deg" maxlength="255" wide :value="old('credit_url', $row->credit_url)"
            help="Debe empezar con https://. Vacía, el nombre se muestra sin enlace." />
    </div>
</x-settings.section>

<x-settings.section title="Dónde se muestra">
    <div class="cfg-tiles">
        @foreach(['credit_on_login' => ['Mostrar en el inicio de sesión', 'box-arrow-in-right'], 'credit_on_panel' => ['Mostrar en el menú del sistema', 'layout-sidebar']] as $key => [$label, $icon])
            <div class="form-check form-switch cfg-tile">
                <i class="bi bi-{{ $icon }}" aria-hidden="true"></i>
                <input type="hidden" name="{{ $key }}" value="0">
                <label class="form-check-label cfg-item-title" for="{{ $key }}">{{ $label }}</label>
                <input class="form-check-input flex-shrink-0 ms-0" type="checkbox" role="switch" id="{{ $key }}" name="{{ $key }}" value="1" @checked(old($key, $effective->{$key}))>
            </div>
        @endforeach
    </div>
</x-settings.section>
@endif
