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
    loading: { icon: 'clock' },
    empty: { icon: 'clipboard' },
    'no-results': { icon: 'search' },
    error: { icon: 'alert' },
    unauthorized: { icon: 'lock' },
    stale: { icon: 'clock' },
};

const stateMeta = computed(() => stateDefaults[props.variant] || stateDefaults.empty);
const stateRole = computed(() => props.variant === 'error' ? 'alert' : 'status');
const stateLive = computed(() => props.variant === 'error' ? 'assertive' : 'polite');
</script>

<template>
    <div
        class="platform-state"
        :class="[`platform-state--${variant}`, { 'is-compact': compact }]"
        :role="stateRole"
        :aria-live="stateLive"
    >
        <span class="platform-state-icon" aria-hidden="true">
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
