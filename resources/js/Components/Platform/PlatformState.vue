<script setup>
import { computed } from 'vue';
import PlatformIcon from './PlatformIcon.vue';

const props = defineProps({
    variant: { type: String, default: 'empty' },
    title: { type: String, required: true },
    message: { type: String, default: '' },
    icon: { type: String, default: '' },
    compact: { type: Boolean, default: false },
});

const stateDefaults = {
    loading: { icon: 'clock', label: 'Memuat' },
    empty: { icon: 'clipboard', label: 'Belum ada data' },
    error: { icon: 'alert', label: 'Terjadi kendala' },
    success: { icon: 'check', label: 'Berhasil' },
};

const stateMeta = computed(() => stateDefaults[props.variant] || stateDefaults.empty);
const stateRole = computed(() => props.variant === 'error' ? 'alert' : 'status');
</script>

<template>
    <div
        class="platform-state"
        :class="[`platform-state--${variant}`, { 'is-compact': compact }]"
        :role="stateRole"
        aria-live="polite"
    >
        <span class="platform-state-icon" :aria-label="stateMeta.label">
            <PlatformIcon :name="icon || stateMeta.icon" />
        </span>
        <div class="platform-state-copy">
            <h3>{{ title }}</h3>
            <p v-if="message">{{ message }}</p>
        </div>
        <div v-if="$slots.action" class="platform-state-action">
            <slot name="action" />
        </div>
    </div>
</template>
