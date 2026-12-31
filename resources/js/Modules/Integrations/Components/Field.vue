<script setup>
/** Campo de Ajustes: etiqueta, ícono, ayuda y su error. Lo demás (type, maxlength, placeholder…) pasa al input. */
defineOptions({ inheritAttrs: false });
defineProps({ id: String, label: String, icon: String, help: String, error: String, mono: Boolean, trim: Boolean });
const model = defineModel({ type: [String, Number, null] });
</script>

<template>
    <div class="cfg-field" :class="$attrs.class">
        <label :for="id" class="cfg-label">{{ label }}</label>
        <div class="modern-input-wrapper" :class="{ 'is-invalid': error }">
            <span v-if="icon" class="modern-input-icon"><i class="bi" :class="`bi-${icon}`"></i></span>
            <input :id="id" v-bind="{ ...$attrs, class: undefined }" :value="model" class="modern-input-control" :class="{ 'ps-3': !icon, 'font-monospace': mono, 'is-invalid': error }"
                   @input="model = trim ? $event.target.value.trim() : $event.target.value">
            <slot name="end" />
        </div>
        <div v-if="error" class="invalid-feedback d-block">{{ error }}</div>
        <small v-if="help" class="cfg-help">{{ help }}</small>
        <slot />
    </div>
</template>
