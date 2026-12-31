<x-settings.section title="Identidad">
    <div class="cfg-fields">
        <x-settings.field name="trade_name" label="Nombre comercial" icon="building" maxlength="200" :value="$val('trade_name')" :placeholder="$isGlobal ? config('app.name') : $tenant->company_name"
            help="Se ve en la barra del panel, el inicio de sesión y la app." />
        <x-settings.field name="login_email_domain" label="Dominio del correo de acceso" prefix="DNI@" maxlength="150" :value="$val('login_email_domain')" :placeholder="\App\Modules\Core\Models\TenantSetting::forTenant(null)->loginEmailDomain()"
            help="Forma el usuario del colaborador en el alta rápida." />
    </div>
</x-settings.section>

<x-settings.section title="Contacto" help="Lo ve el colaborador en «Ayuda y soporte».">
    <div class="cfg-fields">
        <x-settings.field type="email" name="contact_email" label="Correo electrónico" icon="envelope" maxlength="255" :value="$val('contact_email')" :placeholder="$tenant?->email" />
        <x-settings.field name="contact_phone" label="Teléfono" icon="telephone" maxlength="30" :value="$val('contact_phone')" :placeholder="$tenant?->phone" />
        <x-settings.field type="url" name="website" label="Sitio web" icon="globe" maxlength="255" :value="$val('website')" placeholder="https://www.empresa.com" />
        <x-settings.field name="address" label="Dirección fiscal / sede central" icon="geo-alt" maxlength="500" :value="$val('address')" :placeholder="$tenant?->address" />
    </div>
</x-settings.section>
