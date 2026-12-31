<script setup>
import { computed, reactive, ref } from 'vue';
import { useForm, usePage } from '@inertiajs/vue3';
import AppLayout from '@/Modules/Core/Layouts/AppLayout.vue';
import DeliveriesTable from '../../Components/DeliveriesTable.vue';
import Field from '../../Components/Field.vue';
import TestResult from '../../Components/TestResult.vue';
import { useConfirm } from '@/Modules/Core/Composables/useConfirm';

const props = defineProps({
    isGlobal: Boolean,
    ownerName: String,
    values: Object,
    receivers: Object,
    inherited: Object,
    has: Object,
    maps: Object,
    fcm: Object,
    geoProbe: Object,
    userEmail: String,
    updatedAt: String,
    // Solo llega para el SuperAdmin: credenciales de Migo, Nubefact y SMTP
    services: { type: Object, default: null },
});

const SERVICE_SECRETS = ['migo_api_token', 'nubefact_token', 'smtp_password', 'telegram_bot_token'];
const serviceFields = () => (props.services
    ? { ...props.services.values, ...Object.fromEntries(SERVICE_SECRETS.flatMap((s) => [[s, ''], [`clear_${s}`, false]])) }
    : {});

const page = usePage();
const { ask } = useConfirm();
const PROVIDERS = { nominatim: 'OpenStreetMap / Nominatim — gratis', google: 'Google Maps Geocoding' };

const form = useForm({
    ...props.values,
    maps_api_key: '',
    clear_maps_api_key: false,
    fcm_service_account_json: '',
    fcm_service_account_file: null,
    clear_fcm_service_account_json: false,
    ...serviceFields(),
});

function save() {
    form
        .transform((data) => {
            const out = { ...data, _method: 'put' };
            if (!props.has.geocoding_provider) delete out.geocoding_provider;
            if (!props.has.fcm_enabled) delete out.fcm_enabled;
            else if (props.isGlobal) out.fcm_enabled = data.fcm_enabled ? '1' : '0';
            if (!props.isGlobal || !props.has.fcm_account) {
                delete out.fcm_service_account_json;
                delete out.fcm_service_account_file;
                delete out.clear_fcm_service_account_json;
            }
            for (const flag of ['clear_maps_api_key', 'clear_fcm_service_account_json', ...SERVICE_SECRETS.map((s) => `clear_${s}`)]) {
                if (flag in out) out[flag] = out[flag] ? '1' : '0';
            }
            // Secreto vacío = no cambiar: no se envía
            for (const s of SERVICE_SECRETS) {
                if (s in out && !out[s]) delete out[s];
            }
            return out;
        })
        .post('/settings/integrations', {
            forceFormData: true,
            preserveScroll: true,
            // Sin form.reset(): Inertia toma como defaults lo último enviado; se vacían a mano los secretos
            // Lo que falta corregir puede estar en otra sección: se abre la del primer error
            onError: (errors) => { section.value = sectionOf(Object.keys(errors)[0]) ?? section.value; },
            onSuccess: () => Object.assign(form, {
                maps_api_key: '', clear_maps_api_key: false, fcm_service_account_json: '', fcm_service_account_file: null, clear_fcm_service_account_json: false,
                ...Object.fromEntries(SERVICE_SECRETS.flatMap((s) => [[s, ''], [`clear_${s}`, false]])),
            }),
        });
}

// Peticiones JSON a los endpoints de prueba
async function requestJson(url, options) {
    const res = await fetch(url, { headers: { Accept: 'application/json', 'X-CSRF-TOKEN': page.props.csrf, 'Content-Type': 'application/json' }, ...options });
    let data = null;
    try { data = await res.json(); } catch (e) { /* respuesta no JSON */ }
    if (res.status === 429) throw new Error('Demasiadas pruebas seguidas. Espera un minuto.');
    if (!data) throw new Error(`Respuesta inesperada del servidor (HTTP ${res.status}).`);
    if (res.status === 422 && data.errors) throw new Error(Object.values(data.errors).flat().join(' '));
    return data;
}

const deliveries = ref(null);
const busy = reactive({});
const results = reactive({});

async function test(key, url, payload) {
    busy[key] = true;
    results[key] = null;
    try {
        results[key] = await requestJson(url, { method: 'POST', body: JSON.stringify(Object.fromEntries(Object.entries(payload).filter(([, v]) => v))) });
    } catch (e) {
        results[key] = { ok: false, status: null, ms: 0, error: e.message };
    } finally {
        busy[key] = false;
        deliveries.value?.load();
    }
}

// Secreto del webhook: mostrar/ocultar, copiar y regenerar
const showSecret = ref(false);
const secretNote = ref(null);

async function copySecret() {
    try {
        await navigator.clipboard.writeText(form.webhook_secret);
        secretNote.value = { ok: true, text: 'Secreto copiado al portapapeles.' };
    } catch (e) {
        showSecret.value = true;
        secretNote.value = { ok: false, text: 'No se pudo copiar automáticamente: selecciónalo y cópialo a mano.' };
    }
}

async function regenerateSecret() {
    const ok = await ask({
        title: '¿Regenerar secreto del webhook?',
        message: 'Las firmas de webhook calculadas con el secreto actual dejarán de ser válidas de inmediato en tu sistema.',
        confirmText: 'Sí, regenerar',
        variant: 'danger',
        icon: 'bi bi-arrow-repeat',
    });
    if (!ok) return;

    busy.secret = true;
    try {
        const data = await requestJson('/settings/branding/regenerate-webhook-secret', { method: 'POST', body: '{}' });
        form.webhook_secret = data.secret;
        form.defaults('webhook_secret', data.secret);
        secretNote.value = { ok: true, text: data.message };
    } catch (e) {
        secretNote.value = { ok: false, text: e.message };
    } finally {
        busy.secret = false;
    }
}

const googleWithoutKey = computed(() => {
    const chosen = form.geocoding_provider || props.inherited.geocoding_provider;
    const hasKey = form.maps_api_key.trim() !== '' || (props.maps.any && !form.clear_maps_api_key);
    return chosen === 'google' && !hasKey;
});

const geo = ref(null);
async function testGeocode() {
    busy.geo = true;
    const t0 = performance.now();
    try {
        const data = await requestJson(`/geocode/reverse?lat=${props.geoProbe.lat}&lng=${props.geoProbe.lng}`, { method: 'GET' });
        geo.value = data.success && data.data?.address
            ? { ok: true, provider: { google: 'Google Maps', branch: 'Dirección registrada de la sede' }[data.data.provider] || 'OpenStreetMap', ms: Math.round(performance.now() - t0), address: data.data.address }
            : { ok: false, error: data.message || 'No se encontró una dirección para esas coordenadas.' };
        // Con Google elegido: prueba directa (sin respaldo) con el motivo exacto si Google rechaza
        const g = await requestJson('/settings/branding/test-google', { method: 'POST', body: '{}' });
        if (g.success && g.data?.google) geo.value.google = g.data;
    } catch (e) {
        geo.value = { ok: false, error: e.message };
    } finally {
        busy.geo = false;
    }
}

const pushEmail = ref('');
const mailTestEmail = ref(''); // correo de prueba (SMTP): vacío = el propio

// Secciones: grupo → [clave, etiqueta, ícono, ¿listo?, campos (para abrirla si traen error)]
const groups = computed(() => {
    const s = props.services?.effective;
    return [
        ['Conexiones', [
            ['webhooks', 'Webhooks', 'send', !!form.webhook_url, ['webhook_url', 'webhook_secret', 'notification_endpoint']],
            ['historial', 'Historial de envíos', 'clock-history'],
        ]],
        ['Servicios', [
            ['mapas', 'Mapas y direcciones', 'geo-alt', true, ['geocoding_provider', 'maps_api_key']],
            ...(props.has.fcm_enabled || props.has.fcm_account ? [['push', 'Notificaciones push', 'bell', !!props.fcm?.configured, ['fcm_enabled', 'fcm_service_account_json', 'fcm_service_account_file']]] : []),
        ]],
        ...(s ? [['Credenciales', [
            ['correo', 'Correo (SMTP)', 'envelope', !!s.smtp, ['smtp_host', 'smtp_port', 'smtp_encryption', 'smtp_username', 'smtp_password', 'mail_from_address', 'mail_from_name']],
            ['migo', 'Consulta RUC / DNI', 'search', !!s.migo_configured, ['migo_api_token', 'migo_ruc_url', 'migo_dni_url']],
            ['nubefact', 'Facturación', 'receipt', !!s.nubefact_configured, ['nubefact_url', 'nubefact_token']],
            ['telegram', 'Alertas por Telegram', 'telegram', !!s.telegram_configured, ['telegram_bot_token']],
        ]]] : []),
    ];
});
const section = ref('webhooks');
const sectionOf = (field) => groups.value.flatMap(([, items]) => items).find(([, , , , fields]) => fields?.includes(field))?.[0];
const hasError = (fields) => fields?.some((f) => form.errors[f]);
const credentialsNote = computed(() => (props.isGlobal ? 'Valores de la plataforma: los usan las empresas que no definan los suyos.' : `Propias de ${props.ownerName}. Vacío = usar los de la plataforma.`)
    + ' Las claves se guardan cifradas y nunca se muestran completas.');
const dragging = ref(false);
</script>

<template>
    <AppLayout title="Integraciones y Webhooks">
        <header class="page-head">
            <div class="page-head-text">
                <h1 class="page-title">Integraciones y webhooks</h1>
                <p class="page-subtitle">Endpoints de webhook, geocodificación inversa y notificaciones push de {{ isGlobal ? 'la plataforma' : ownerName }}.</p>
                <span v-if="!isGlobal" class="status-pill mt-2 tone-blue">{{ ownerName }}</span>
            </div>
            <nav class="page-actions" aria-label="Secciones de ajustes">
                <div class="seg-tabs">
                    <a href="/settings/branding" class="seg-tab"><i class="bi bi-palette"></i>Marca y apariencia</a>
                    <a href="/settings/mobile" class="seg-tab"><i class="bi bi-phone"></i>App móvil</a>
                    <a href="/settings/integrations" class="seg-tab is-active" aria-current="page"><i class="bi bi-plug"></i>Integraciones</a>
                </div>
            </nav>
        </header>

        <div v-if="isGlobal" class="cfg-scope" role="status">
            <i class="bi bi-globe-americas" aria-hidden="true"></i>
            <span><strong>Valores por defecto de la plataforma.</strong> El proveedor de geocodificación, la clave de mapas y las notificaciones push los heredan las empresas que no hayan configurado los suyos.</span>
        </div>

        <!-- Resumen -->
        <div class="cfg-stats">
            <div v-for="[icon, value, text] in [
                ['send-check', form.webhook_url ? 'Configurado' : 'Sin URL', 'Webhook ERP'],
                ['geo-alt', (form.geocoding_provider || inherited.geocoding_provider) === 'google' ? 'Google Maps' : 'OpenStreetMap', 'Geocodificación'],
                ['bell', fcm?.configured ? 'Configurado' : 'Pendiente', 'Push Firebase'],
                ['shield-lock', 'HMAC-SHA256', 'Firma de seguridad'],
            ]" :key="text">
                <i class="bi" :class="`bi-${icon}`" aria-hidden="true"></i><span class="min-w-0"><strong class="text-truncate">{{ value }}</strong><span class="cfg-help">{{ text }}</span></span>
            </div>
        </div>

        <form class="cfg-layout" novalidate @submit.prevent="save">
            <div class="cfg-nav-col">
                <label class="visually-hidden" for="sectionPicker">Sección</label>
                <select id="sectionPicker" v-model="section" class="form-select cfg-nav-select">
                    <optgroup v-for="[group, items] in groups" :key="group" :label="group">
                        <option v-for="[key, label] in items" :key="key" :value="key">{{ label }}</option>
                    </optgroup>
                </select>
                <nav class="cfg-nav" aria-label="Secciones de integraciones">
                    <template v-for="[group, items] in groups" :key="group">
                        <div class="cfg-nav-group">{{ group }}</div>
                        <button v-for="[key, label, icon, ready, fields] in items" :key="key" type="button" class="cfg-nav-link" :class="{ active: section === key }" :aria-current="section === key ? 'true' : undefined" @click="section = key">
                            <i class="bi" :class="`bi-${icon}`" aria-hidden="true"></i><span>{{ label }}</span>
                            <i v-if="hasError(fields)" class="bi bi-exclamation-circle-fill text-danger ms-auto" title="Tiene datos por corregir"></i>
                            <span v-else-if="fields" class="cfg-nav-dot" :class="{ 'is-on': ready }" :title="ready ? 'Configurado' : 'Sin configurar'"></span>
                        </button>
                    </template>
                </nav>
            </div>

            <div class="cfg-content">
                <!-- Webhooks y endpoint de notificaciones -->
                <div v-show="section === 'webhooks'" class="cfg-pane-stack">
                    <section class="cfg-section">
                        <header class="cfg-section-head"><div>
                            <h2 class="cfg-section-title">Webhook de eventos</h2>
                            <p class="cfg-help mb-0">Recibe un POST JSON en tiempo real por cada entrada, descanso, salida y cambio en solicitudes.<template v-if="isGlobal"> El webhook y el endpoint son específicos de cada empresa: en la vista global solo sirven para validar conectividad.</template></p>
                        </div></header>
                        <div class="cfg-section-body">
                            <Field id="webhook_url" v-model="form.webhook_url" label="URL del webhook de eventos" icon="link-45deg" type="url" maxlength="255" placeholder="https://erp.empresa.com/webhooks/asistencia" :error="form.errors.webhook_url"
                                   :help="form.webhook_url === receivers.webhook_url ? 'Precargada con el receptor de la plataforma. Reemplázala por la de tu sistema cuando la tengas.' : ''" />
                            <button type="button" class="btn btn-outline-secondary cfg-btn mt-3" :disabled="busy.webhook" @click="test('webhook', '/settings/branding/test-webhook', { url: form.webhook_url?.trim(), secret: form.webhook_secret })">
                                <span v-if="busy.webhook" class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span>
                                <i v-else class="bi bi-send me-2"></i>Probar webhook ahora
                            </button>
                            <TestResult :result="results.webhook" />
                        </div>
                    </section>

                    <section class="cfg-section">
                        <header class="cfg-section-head"><div>
                            <h2 class="cfg-section-title">Notificaciones in-app</h2>
                            <p class="cfg-help mb-0">Recibe avisos creados para usuarios de la empresa, firmados con el mismo secreto.</p>
                        </div></header>
                        <div class="cfg-section-body">
                            <Field id="notification_endpoint" v-model="form.notification_endpoint" label="Endpoint de notificaciones in-app" icon="bell" type="url" maxlength="255" placeholder="https://notificaciones.empresa.com/push" :error="form.errors.notification_endpoint"
                                   :help="form.notification_endpoint === receivers.notification_endpoint ? 'Precargada con el receptor de la plataforma.' : ''" />
                            <button type="button" class="btn btn-outline-secondary cfg-btn mt-3" :disabled="busy.notification" @click="test('notification', '/settings/branding/test-notification', { url: form.notification_endpoint?.trim(), secret: form.webhook_secret })">
                                <span v-if="busy.notification" class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span>
                                <i v-else class="bi bi-bell me-2"></i>Enviar notificación de prueba
                            </button>
                            <TestResult :result="results.notification" />
                        </div>
                    </section>

                    <section class="cfg-section">
                        <header class="cfg-section-head"><div>
                            <h2 class="cfg-section-title">Firma de seguridad</h2>
                            <p class="cfg-help mb-0">Se almacena cifrada. El secreto solo es visible para administradores y nunca se expone a la app móvil.</p>
                        </div></header>
                        <div class="cfg-section-body">
                            <Field id="webhook_secret" v-model="form.webhook_secret" label="Secreto compartido de firma (Secret Key)" icon="key" mono :type="showSecret ? 'text' : 'password'" maxlength="255" minlength="16" autocomplete="off" spellcheck="false" required :error="form.errors.webhook_secret">
                                <template #end>
                                    <div class="d-flex align-items-center gap-1 pe-2">
                                        <button type="button" class="btn-input-action" :aria-pressed="showSecret" :title="showSecret ? 'Ocultar el secreto' : 'Mostrar el secreto'" @click="showSecret = !showSecret"><i class="bi" :class="showSecret ? 'bi-eye-slash-fill' : 'bi-eye-fill'"></i></button>
                                        <button type="button" class="btn-input-action" title="Copiar el secreto" @click="copySecret"><i class="bi bi-clipboard-fill"></i></button>
                                    </div>
                                </template>
                                <small class="cfg-help">Firma cada envío en la cabecera <code>X-Tunesa-Signature: sha256=…</code> para que tu servidor verifique la autenticidad.</small>
                            </Field>
                            <button type="button" class="btn btn-outline-secondary cfg-btn mt-3" :disabled="busy.secret" @click="regenerateSecret"><i class="bi bi-arrow-repeat me-2"></i>Regenerar secreto</button>
                            <div v-if="secretNote" class="mt-2 small d-flex align-items-center gap-1" :class="secretNote.ok ? 'text-success' : 'text-danger'" aria-live="polite">
                                <i class="bi" :class="secretNote.ok ? 'bi-check-circle-fill' : 'bi-x-circle-fill'"></i>
                                <span>{{ secretNote.text }}</span>
                            </div>
                            <p class="cfg-lead mt-3 mb-0"><i class="bi bi-info-circle"></i><span>
                                Las pruebas se transmiten sincrónicamente con el evento <code>ping</code> o <code>notification.test</code>.
                                En producción, los eventos reales se procesan asíncronamente en cola y se reintentan hasta <strong>5 veces</strong> con espera exponencial ante caídas del servidor receptor.
                            </span></p>
                        </div>
                    </section>
                </div>

                <!-- Historial de envíos -->
                <div v-show="section === 'historial'">
                    <DeliveriesTable ref="deliveries" :request="requestJson"
                                     :subtitle="isGlobal ? 'Pruebas hechas desde la vista global.' : `Webhook y endpoint de notificaciones de ${ownerName}. Se guardan 30 días.`" />
                </div>

                <!-- Geocodificación -->
                <section v-show="section === 'mapas'" class="cfg-section">
                    <header class="cfg-section-head"><div>
                        <h2 class="cfg-section-title">Geocodificación inversa</h2>
                        <p class="cfg-help mb-0">Convierte automáticamente coordenadas GPS en direcciones de texto en sucursales.</p>
                    </div></header>
                    <div class="cfg-section-body cfg-stack">
                        <div v-if="has.geocoding_provider" class="cfg-field">
                            <label for="geocoding_provider" class="cfg-label">Proveedor de mapas</label>
                            <select id="geocoding_provider" v-model="form.geocoding_provider" class="form-select" :class="{ 'is-invalid': form.errors.geocoding_provider }">
                                <option v-if="!isGlobal" value="">Heredar de la plataforma (actual: {{ PROVIDERS[inherited.geocoding_provider] ?? inherited.geocoding_provider }})</option>
                                <option v-for="(label, key) in PROVIDERS" :key="key" :value="key">{{ label }}</option>
                            </select>
                            <div v-if="form.errors.geocoding_provider" class="invalid-feedback d-block">{{ form.errors.geocoding_provider }}</div>
                        </div>

                        <Field id="maps_api_key" v-model="form.maps_api_key" label="API Key de Google Maps (Geocoding API)" icon="google" mono type="password" maxlength="255" autocomplete="new-password"
                               :placeholder="maps.mask ?? (!isGlobal && maps.any ? 'Usa la clave de la plataforma' : 'Sin clave')" :error="form.errors.maps_api_key" help="Requerida solo si seleccionas Google Maps. Dejar vacío para no modificar.">
                            <div v-if="googleWithoutKey" class="small text-warning-emphasis mt-1">
                                <i class="bi bi-exclamation-triangle-fill me-1"></i> Sin clave de Google Maps se utilizará OpenStreetMap automáticamente como respaldo.
                            </div>
                            <label v-if="maps.own" class="cfg-remove" for="clear_maps_api_key"><input id="clear_maps_api_key" v-model="form.clear_maps_api_key" class="form-check-input" type="checkbox"> Eliminar clave personalizada guardada</label>
                        </Field>

                        <div>
                            <div class="d-flex flex-wrap align-items-center gap-2">
                                <button type="button" class="btn btn-outline-secondary cfg-btn" :disabled="busy.geo" @click="testGeocode">
                                    <span v-if="busy.geo" class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span>
                                    <i v-else class="bi bi-geo-alt me-2"></i>Probar geocodificación
                                </button>
                                <span class="cfg-help m-0">con {{ geoProbe.label }} ({{ geoProbe.lat.toFixed(4) }}, {{ geoProbe.lng.toFixed(4) }})</span>
                            </div>
                            <div v-if="geo" class="cfg-note mt-3" aria-live="polite">
                                <template v-if="geo.ok">
                                    <div class="d-flex align-items-center gap-2">
                                        <i class="bi bi-check-circle-fill text-success"></i>
                                        <span class="badge text-bg-primary">{{ geo.provider }}</span>
                                        <span class="small text-secondary">{{ geo.ms }} ms</span>
                                    </div>
                                    <div class="small fw-medium mt-1">{{ geo.address }}</div>
                                </template>
                                <div v-else class="small text-danger d-flex align-items-center gap-1">
                                    <i class="bi bi-x-circle-fill"></i>
                                    <span>{{ geo.error }}</span>
                                </div>
                                <div v-if="geo.google" class="border-top mt-2 pt-2 small">
                                    <div v-for="row in [['Google Geocoding (direcciones)', geo.google.geocoding], ['Google Map Tiles (mapas)', geo.google.tiles]]" :key="row[0]" class="d-flex align-items-start gap-2 mb-1">
                                        <i class="bi" :class="row[1].ok ? 'bi-check-circle-fill text-success' : 'bi-x-circle-fill text-danger'"></i>
                                        <span><strong>{{ row[0] }}:</strong> {{ row[1].ok ? 'funciona' : row[1].error }}</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </section>

                <!-- Notificaciones push (Firebase Cloud Messaging) -->
                <div v-if="has.fcm_enabled || has.fcm_account" v-show="section === 'push'" class="cfg-pane-stack">
                    <section class="cfg-section">
                        <header class="cfg-section-head"><div>
                            <h2 class="cfg-section-title">Notificaciones push (Firebase FCM)</h2>
                            <p class="cfg-help mb-0">Transmisión de avisos a teléfonos inteligentes mediante Firebase Cloud Messaging.</p>
                        </div></header>
                        <div class="cfg-section-body cfg-stack">
                            <template v-if="has.fcm_enabled">
                                <div v-if="isGlobal" class="form-check form-switch d-flex justify-content-between align-items-center gap-3 mb-0 ps-0">
                                    <label class="form-check-label" for="fcm_enabled">
                                        <span class="cfg-item-title">Habilitar notificaciones push</span>
                                        <span class="cfg-help mt-0">Envía notificaciones nativas a los dispositivos Android/iOS además del aviso in-app.</span>
                                    </label>
                                    <input id="fcm_enabled" v-model="form.fcm_enabled" class="form-check-input flex-shrink-0 ms-0" type="checkbox" role="switch">
                                </div>
                                <div v-else class="cfg-field">
                                    <label class="cfg-label" for="fcm_enabled">Habilitar notificaciones push</label>
                                    <select id="fcm_enabled" v-model="form.fcm_enabled" class="form-select" :class="{ 'is-invalid': form.errors.fcm_enabled }">
                                        <option value="">Heredar de la plataforma (actual: {{ inherited.fcm_enabled ? 'Sí' : 'No' }})</option>
                                        <option value="1">Sí</option>
                                        <option value="0">No</option>
                                    </select>
                                    <small class="cfg-help">Envía notificaciones nativas a los teléfonos además del aviso in-app.</small>
                                </div>
                            </template>

                            <div v-if="has.fcm_account">
                                <span class="cfg-label">Cuenta de servicio de Google Firebase</span>
                                <template v-if="fcm.configured">
                                    <span class="status-pill tone-emerald">Configurado{{ isGlobal ? '' : ' por la plataforma' }}</span>
                                    <span v-if="isGlobal && fcm.project_id" class="cfg-help font-monospace text-break">{{ fcm.project_id }} · {{ fcm.client_email }}</span>
                                </template>
                                <span v-else class="status-pill tone-neutral">No configurado</span>

                                <template v-if="isGlobal">
                                    <div class="cfg-drop is-wide mt-3" :class="{ 'is-over': dragging, 'is-invalid': form.errors.fcm_service_account_file }" @dragover.prevent="dragging = true" @dragleave="dragging = false" @drop.prevent="dragging = false; form.fcm_service_account_file = $event.dataTransfer.files[0] ?? null">
                                        <div class="cfg-drop-text"><i class="bi bi-cloud-arrow-up" aria-hidden="true"></i>
                                            <span v-if="form.fcm_service_account_file"><strong>{{ form.fcm_service_account_file.name }}</strong><small>Se guarda al presionar «Guardar cambios».</small></span>
                                            <span v-else><strong>Arrastra aquí</strong> el archivo de credenciales o haz clic<small>Archivo JSON de Firebase. Se almacena cifrado en la base de datos.</small></span>
                                        </div>
                                        <!-- La clave cambia al vaciarse: así se puede volver a elegir el mismo archivo -->
                                        <input :key="form.fcm_service_account_file ? 'con' : 'sin'" type="file" accept="application/json,.json" aria-label="Subir archivo JSON de credencial Firebase" @change="form.fcm_service_account_file = $event.target.files[0] ?? null">
                                    </div>
                                    <div v-if="form.errors.fcm_service_account_file" class="invalid-feedback d-block">{{ form.errors.fcm_service_account_file }}</div>
                                    <button v-if="form.fcm_service_account_file" type="button" class="cfg-file-undo mt-2" @click="form.fcm_service_account_file = null">Quitar el archivo elegido</button>

                                    <label for="fcm_service_account_json" class="cfg-label mt-3">O pega el contenido del JSON</label>
                                    <textarea id="fcm_service_account_json" v-model="form.fcm_service_account_json" rows="3" spellcheck="false" autocomplete="off"
                                              class="form-control font-monospace" :class="{ 'is-invalid': form.errors.fcm_service_account_json }"
                                              placeholder='{"type": "service_account", "project_id": "…", "private_key": "…", "client_email": "…"}'></textarea>
                                    <div v-if="form.errors.fcm_service_account_json" class="invalid-feedback d-block">{{ form.errors.fcm_service_account_json }}</div>
                                    <label v-if="fcm.configured" class="cfg-remove" for="clear_fcm_service_account_json"><input id="clear_fcm_service_account_json" v-model="form.clear_fcm_service_account_json" class="form-check-input" type="checkbox"> Eliminar credencial guardada</label>
                                </template>
                                <div v-else class="cfg-help">La credencial de Firebase se administra centralizadamente desde la plataforma.</div>
                            </div>
                        </div>
                    </section>

                    <section class="cfg-section">
                        <header class="cfg-section-head"><div>
                            <h2 class="cfg-section-title">Probar el envío</h2>
                            <p class="cfg-help mb-0">Manda una notificación de prueba a un teléfono con la app instalada.</p>
                        </div></header>
                        <div class="cfg-section-body">
                            <Field id="push_email" v-model="pushEmail" label="Destinatario para prueba push" icon="phone-vibrate" type="email" maxlength="255" :placeholder="userEmail" help="Correo del usuario registrado en la app (dejar vacío para tu propio dispositivo)." />
                            <button type="button" class="btn btn-outline-secondary cfg-btn mt-3" :disabled="busy.push" @click="test('push', '/settings/branding/test-push', { email: pushEmail.trim() })">
                                <span v-if="busy.push" class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span>
                                <i v-else class="bi bi-phone-vibrate me-2"></i>Enviar push de prueba
                            </button>
                            <TestResult :result="results.push" />
                        </div>
                    </section>
                </div>

                <!-- Credenciales de servicios externos (solo SuperAdmin) -->
                <template v-if="services">
                    <div v-show="section === 'correo'" class="cfg-pane-stack">
                        <section class="cfg-section">
                            <header class="cfg-section-head">
                                <div><h2 class="cfg-section-title">Correo (SMTP)</h2><p class="cfg-help mb-0">{{ credentialsNote }}</p></div>
                                <span class="status-pill text-nowrap" :class="services.effective.smtp ? 'tone-emerald' : 'tone-neutral'">{{ services.effective.smtp ?? 'mailer del servidor' }}</span>
                            </header>
                            <div class="cfg-section-body">
                                <!-- Aviso: sin SMTP en el panel y el servidor en "log": ningún correo sale (contraseñas temporales, alertas…) -->
                                <div v-if="!services.effective.smtp && !services.effective.server_mailer_sends" class="cfg-note is-warning mb-3" role="alert">
                                    <i class="bi bi-exclamation-triangle me-1"></i>Hoy <strong>no sale ningún correo</strong>: no hay SMTP configurado y el servidor está en modo «{{ services.effective.server_mailer }}».
                                    Completa estos datos, guarda y envía un correo de prueba.
                                </div>
                                <div class="cfg-fields">
                                    <Field id="smtp_host" v-model="form.smtp_host" trim label="Servidor" icon="hdd-network" placeholder="smtp.gmail.com" :error="form.errors.smtp_host" />
                                    <Field id="smtp_port" v-model="form.smtp_port" label="Puerto" icon="plug" type="number" min="1" max="65535" placeholder="587" :error="form.errors.smtp_port" />
                                    <Field id="smtp_username" v-model="form.smtp_username" trim label="Usuario" icon="person" autocomplete="off" :error="form.errors.smtp_username" />
                                    <Field id="smtp_password" v-model="form.smtp_password" label="Contraseña de aplicación" icon="key" mono type="password" autocomplete="new-password" :placeholder="services.secrets.smtp_password.mask ?? 'Sin contraseña'" :error="form.errors.smtp_password">
                                        <label v-if="services.secrets.smtp_password.own" class="cfg-remove" for="clear_smtp_password"><input id="clear_smtp_password" v-model="form.clear_smtp_password" class="form-check-input" type="checkbox"> Eliminar contraseña guardada</label>
                                    </Field>
                                    <Field id="mail_from_address" v-model="form.mail_from_address" trim label="Remitente" icon="envelope" type="email" placeholder="notificaciones@empresa.com" :error="form.errors.mail_from_address" />
                                    <Field id="mail_from_name" v-model="form.mail_from_name" label="Nombre" icon="card-text" maxlength="150" :error="form.errors.mail_from_name" />
                                    <div class="cfg-field cfg-span">
                                        <label for="smtp_encryption" class="cfg-label">Cifrado</label>
                                        <select id="smtp_encryption" v-model="form.smtp_encryption" class="form-select" :class="{ 'is-invalid': form.errors.smtp_encryption }">
                                            <option :value="null">TLS (por defecto)</option>
                                            <option value="tls">TLS</option>
                                            <option value="ssl">SSL</option>
                                        </select>
                                        <div v-if="form.errors.smtp_encryption" class="invalid-feedback d-block">{{ form.errors.smtp_encryption }}</div>
                                        <small class="cfg-help">Sin servidor propio, los avisos salen por el correo del servidor. Cada aviso se envía una sola vez.</small>
                                    </div>
                                </div>
                            </div>
                        </section>

                        <!-- Prueba con lo guardado (guarda primero si cambiaste algo) -->
                        <section class="cfg-section">
                            <header class="cfg-section-head"><div><h2 class="cfg-section-title">Probar el envío</h2><p class="cfg-help mb-0">La prueba usa lo guardado.</p></div></header>
                            <div class="cfg-section-body">
                                <Field id="mail_test_email" v-model="mailTestEmail" label="Enviar la prueba a" icon="envelope-check" type="email" maxlength="255" :placeholder="userEmail" />
                                <button type="button" class="btn btn-outline-secondary cfg-btn mt-3" :disabled="busy.mail || form.isDirty" :title="form.isDirty ? 'Guarda los cambios antes de probar' : 'Enviar un correo de prueba con lo guardado'"
                                        @click="test('mail', '/settings/branding/test-mail', { email: mailTestEmail.trim() })">
                                    <span v-if="busy.mail" class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span>
                                    <i v-else class="bi bi-send me-2"></i>Enviar correo de prueba
                                </button>
                                <small v-if="form.isDirty" class="cfg-help">Guarda los cambios antes de probar.</small>
                                <TestResult :result="results.mail" />
                            </div>
                        </section>
                    </div>

                    <section v-show="section === 'migo'" class="cfg-section">
                        <header class="cfg-section-head">
                            <div><h2 class="cfg-section-title">Migo (RUC / DNI)</h2><p class="cfg-help mb-0">{{ credentialsNote }}</p></div>
                            <span class="status-pill text-nowrap" :class="services.effective.migo_configured ? 'tone-emerald' : 'tone-neutral'">{{ services.effective.migo_configured ? 'activo' : 'sin token' }}</span>
                        </header>
                        <div class="cfg-section-body cfg-stack">
                            <Field id="migo_api_token" v-model="form.migo_api_token" label="Token" icon="key" mono type="password" maxlength="500" autocomplete="new-password" :placeholder="services.secrets.migo_api_token.mask ?? (isGlobal ? 'Sin token' : 'Usa el de la plataforma')" :error="form.errors.migo_api_token">
                                <label v-if="services.secrets.migo_api_token.own" class="cfg-remove" for="clear_migo_api_token"><input id="clear_migo_api_token" v-model="form.clear_migo_api_token" class="form-check-input" type="checkbox"> Eliminar token guardado</label>
                            </Field>
                            <Field id="migo_ruc_url" v-model="form.migo_ruc_url" label="URL RUC" icon="link-45deg" type="url" placeholder="https://api.migo.pe/api/v1/ruc" :error="form.errors.migo_ruc_url" />
                            <Field id="migo_dni_url" v-model="form.migo_dni_url" label="URL DNI" icon="link-45deg" type="url" placeholder="https://api.migo.pe/api/v1/dni" :error="form.errors.migo_dni_url" />
                        </div>
                    </section>

                    <section v-show="section === 'nubefact'" class="cfg-section">
                        <header class="cfg-section-head">
                            <div><h2 class="cfg-section-title">Nubefact (facturación)</h2><p class="cfg-help mb-0">{{ credentialsNote }}</p></div>
                            <span v-if="services.effective.nubefact_configured" class="status-pill text-nowrap" :class="services.effective.nubefact_demo ? 'tone-amber' : 'tone-emerald'">{{ services.effective.nubefact_demo ? 'demo' : 'producción' }}</span>
                        </header>
                        <div class="cfg-section-body cfg-stack">
                            <Field id="nubefact_url" v-model="form.nubefact_url" label="Ruta de la API" icon="link-45deg" mono type="url" placeholder="https://api.nubefact.com/api/v1/…" :error="form.errors.nubefact_url" />
                            <Field id="nubefact_token" v-model="form.nubefact_token" label="Token" icon="key" mono type="password" maxlength="500" autocomplete="new-password" :placeholder="services.secrets.nubefact_token.mask ?? (isGlobal ? 'Sin token' : 'Usa el de la plataforma')" :error="form.errors.nubefact_token">
                                <label v-if="services.secrets.nubefact_token.own" class="cfg-remove" for="clear_nubefact_token"><input id="clear_nubefact_token" v-model="form.clear_nubefact_token" class="form-check-input" type="checkbox"> Eliminar token guardado</label>
                            </Field>
                        </div>
                    </section>

                    <section v-show="section === 'telegram'" class="cfg-section">
                        <header class="cfg-section-head">
                            <div><h2 class="cfg-section-title">Telegram (alertas)</h2><p class="cfg-help mb-0">{{ credentialsNote }}</p></div>
                            <span class="status-pill text-nowrap" :class="services.effective.telegram_configured ? 'tone-emerald' : 'tone-neutral'">{{ services.effective.telegram_configured ? 'activo' : 'sin bot' }}</span>
                        </header>
                        <div class="cfg-section-body">
                            <Field id="telegram_bot_token" v-model="form.telegram_bot_token" label="Token del bot" icon="key" mono type="password" maxlength="100" autocomplete="new-password" :placeholder="services.secrets.telegram_bot_token.mask ?? (isGlobal ? 'Sin bot' : 'Usa el de la plataforma')" :error="form.errors.telegram_bot_token"
                                   help="Créalo en Telegram con @BotFather (comando newbot). Un solo bot de la plataforma sirve para todas las empresas; a quién avisar se elige en Vencimientos.">
                                <label v-if="services.secrets.telegram_bot_token.own" class="cfg-remove" for="clear_telegram_bot_token"><input id="clear_telegram_bot_token" v-model="form.clear_telegram_bot_token" class="form-check-input" type="checkbox"> Eliminar token guardado</label>
                            </Field>
                        </div>
                    </section>
                </template>

                <div v-show="section !== 'historial'" class="cfg-savebar">
                    <span class="cfg-help m-0" :class="{ 'is-dirty': form.isDirty }">
                        <template v-if="form.isDirty">Hay cambios sin guardar</template>
                        <template v-else-if="updatedAt"><strong>Último cambio:</strong> {{ updatedAt }}</template>
                    </span>
                    <button type="submit" class="btn btn-primary cfg-btn" :disabled="form.processing">
                        <span v-if="form.processing" class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span>
                        <i v-else class="bi bi-floppy2-fill me-2"></i>Guardar cambios
                    </button>
                </div>
            </div>
        </form>
    </AppLayout>
</template>
