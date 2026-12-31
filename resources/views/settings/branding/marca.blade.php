<x-settings.section title="Identidad comercial" help="El nombre con el que se presenta el sistema.">
    <x-settings.field name="trade_name" label="Nombre comercial" icon="building" maxlength="200" :value="$val('trade_name')" :placeholder="$isGlobal ? config('app.name') : $tenant->company_name"
        help="Visible en la barra superior del panel, inicio de sesión y encabezado de la app móvil." />
</x-settings.section>

<x-settings.section title="Datos de contacto" help="Visibles para el colaborador en la sección de «Ayuda y soporte».">
    <div class="cfg-fields">
        <x-settings.field type="email" name="contact_email" label="Correo electrónico" icon="envelope" maxlength="255" :value="$val('contact_email')" :placeholder="$tenant?->email" />
        <x-settings.field name="contact_phone" label="Teléfono" icon="telephone" maxlength="30" :value="$val('contact_phone')" :placeholder="$tenant?->phone" />
        <x-settings.field type="url" name="website" label="Sitio web" icon="globe" maxlength="255" :value="$val('website')" placeholder="https://www.empresa.com" />
        <x-settings.field name="address" label="Dirección fiscal / sede central" icon="geo-alt" maxlength="500" :value="$val('address')" :placeholder="$tenant?->address" />
    </div>
</x-settings.section>

<x-settings.section title="Acceso de colaboradores" help="Cómo se forma el usuario en el alta rápida.">
    <x-settings.field name="login_email_domain" label="Dominio del correo de acceso" prefix="DNI@" maxlength="150" :value="$val('login_email_domain')" :placeholder="\App\Modules\Core\Models\TenantSetting::forTenant(null)->loginEmailDomain()"
        help="Al dar de alta a un colaborador se compone su usuario con su número de documento y este sufijo de dominio." />
</x-settings.section>
