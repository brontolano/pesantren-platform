<script setup>
import { nextTick, onBeforeUnmount, ref, watch } from 'vue';
import { useForm } from '@inertiajs/vue3';

const props = defineProps({ open: { type: Boolean, default: false } });
const emit = defineEmits(['close', 'verified']);
const formElement = ref(null);
const passwordInput = ref(null);
const previousFocus = ref(null);
const previousBodyOverflow = ref('');
const requestMessage = ref('');
const form = useForm({ current_password: '', totp_code: '' });

function focusableElements() {
    return Array.from(formElement.value?.querySelectorAll(
        'input:not([disabled]), button:not([disabled]), a[href], [tabindex]:not([tabindex="-1"])',
    ) || []).filter((element) => element instanceof HTMLElement && element.offsetParent !== null);
}

function handleKeydown(event) {
    if (!props.open) return;

    if (event.key === 'Escape' && !form.processing) {
        event.preventDefault();
        emit('close');
        return;
    }

    if (event.key !== 'Tab') return;
    const elements = focusableElements();
    if (!elements.length) {
        event.preventDefault();
        return;
    }

    const first = elements[0];
    const last = elements[elements.length - 1];
    if (!elements.includes(document.activeElement)) {
        event.preventDefault();
        (event.shiftKey ? last : first).focus();
    } else if (event.shiftKey && document.activeElement === first) {
        event.preventDefault();
        last.focus();
    } else if (!event.shiftKey && document.activeElement === last) {
        event.preventDefault();
        first.focus();
    }
}

function submit() {
    if (form.processing) return;
    requestMessage.value = '';
    form.post('/platform/security/step-up/verify', {
        preserveScroll: true,
        onSuccess: () => {
            form.reset();
            form.clearErrors();
            emit('verified');
        },
        onError: () => nextTick(() => {
            if (form.errors.current_password) passwordInput.value?.focus();
            else formElement.value?.querySelector('#platform-step-up-totp')?.focus();
        }),
        onHttpException: () => { requestMessage.value = 'Verifikasi tidak dapat diproses sekarang. Coba lagi.'; },
        onNetworkError: () => { requestMessage.value = 'Sambungan terputus. Verifikasi belum berhasil.'; },
    });
}

watch(() => props.open, async (open, wasOpen) => {
    if (open) {
        if (typeof document === 'undefined') return;
        previousFocus.value = document.activeElement instanceof HTMLElement ? document.activeElement : null;
        previousBodyOverflow.value = document.body.style.overflow;
        document.body.style.overflow = 'hidden';
        requestMessage.value = '';
        await nextTick();
        passwordInput.value?.focus();
        return;
    }

    if (!wasOpen) return;

    document.body.style.overflow = previousBodyOverflow.value;
    const target = previousFocus.value?.isConnected
        ? previousFocus.value
        : document.getElementById('platform-main');
    await nextTick();
    target?.focus();
    previousFocus.value = null;
    form.reset();
    form.clearErrors();
    requestMessage.value = '';
}, { immediate: true });

onBeforeUnmount(() => {
    if (props.open && typeof document !== 'undefined') document.body.style.overflow = previousBodyOverflow.value;
});
</script>

<template>
    <div v-if="open" class="platform-step-up-overlay" @click.self="!form.processing && $emit('close')">
        <section
            ref="formElement"
            class="platform-step-up-dialog"
            role="dialog"
            aria-modal="true"
            aria-labelledby="platform-step-up-title"
            aria-describedby="platform-step-up-description"
            :aria-busy="form.processing"
            @keydown="handleKeydown"
        >
            <div class="platform-step-up-heading">
                <span class="platform-step-up-mark" aria-hidden="true">!</span>
                <div>
                    <p class="platform-step-up-eyebrow">Verifikasi keamanan</p>
                    <h2 id="platform-step-up-title">Konfirmasi identitas Anda</h2>
                </div>
            </div>

            <p id="platform-step-up-description" class="platform-step-up-description">
                Tindakan sensitif yang tadi Anda pilih belum dijalankan. Bukti verifikasi berlaku 5 menit. Setelah verifikasi berhasil, ulangi tindakan tersebut; aksi ini tidak dijalankan otomatis.
            </p>

            <form class="platform-step-up-form" @submit.prevent="submit">
                <div class="platform-step-up-field">
                    <label for="platform-step-up-password">Kata sandi saat ini</label>
                    <input
                        id="platform-step-up-password"
                        ref="passwordInput"
                        v-model="form.current_password"
                        type="password"
                        autocomplete="current-password"
                        required
                        :aria-invalid="Boolean(form.errors.current_password)"
                        :aria-describedby="form.errors.current_password ? 'platform-step-up-password-error' : undefined"
                    />
                    <p v-if="form.errors.current_password" id="platform-step-up-password-error" class="platform-step-up-error" role="alert">{{ form.errors.current_password }}</p>
                </div>

                <div class="platform-step-up-field">
                    <label for="platform-step-up-totp">Kode aplikasi autentikator</label>
                    <input
                        id="platform-step-up-totp"
                        v-model="form.totp_code"
                        type="text"
                        inputmode="numeric"
                        autocomplete="one-time-code"
                        pattern="[0-9]{6}"
                        maxlength="6"
                        required
                        :aria-invalid="Boolean(form.errors.totp_code)"
                        :aria-describedby="form.errors.totp_code ? 'platform-step-up-totp-help platform-step-up-totp-error' : 'platform-step-up-totp-help'"
                    />
                    <small id="platform-step-up-totp-help">Masukkan 6 digit terbaru. Kode email atau kode pemulihan tidak berlaku.</small>
                    <p v-if="form.errors.totp_code" id="platform-step-up-totp-error" class="platform-step-up-error" role="alert">{{ form.errors.totp_code }}</p>
                </div>

                <p v-if="requestMessage" class="platform-step-up-error" role="alert">{{ requestMessage }}</p>

                <div class="platform-step-up-actions">
                    <button type="button" class="platform-step-up-cancel" :disabled="form.processing" @click="$emit('close')">Batalkan tindakan</button>
                    <button type="submit" class="platform-step-up-submit" :disabled="form.processing" :aria-busy="form.processing">
                        {{ form.processing ? 'Memverifikasi…' : 'Verifikasi identitas' }}
                    </button>
                </div>
            </form>
        </section>
    </div>
</template>
