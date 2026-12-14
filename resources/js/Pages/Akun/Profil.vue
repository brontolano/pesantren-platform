<script setup>
import { Head, useForm, usePage } from '@inertiajs/vue3'
import { computed, ref } from 'vue'
import { AppShell } from '@/Shared'
import UiField from '@/Components/Ui/UiField.vue'
import UiInput from '@/Components/Ui/UiInput.vue'
import UiButton from '@/Components/Ui/UiButton.vue'

/**
 * F4 — Halaman akun lintas-peran (/akun): profil + ubah password.
 * Bisa diakses siapa pun user tenant yang login. Layout AppShell netral
 * (tanpa bottom-nav peran tertentu) + dukungan back-link via ?from=.
 */
const props = defineProps({
    user: { type: Object, required: true },
    vapidPublicKey: { type: String, default: '' },
    application: { type: Object, default: null },
})

const page = usePage()
const flashSuccess = computed(() => page.props?.flash?.success || '')
const backTo = computed(() => new URLSearchParams(window.location.search).get('from') || '/')
const application = computed(() => props.application || null)
const applicationFields = props.application?.fields || {}

const applicationForm = useForm({
    organization: applicationFields.organization || '',
    institution_type: applicationFields.institution_type || '',
    contact_name: applicationFields.contact_name || '',
    whatsapp: applicationFields.whatsapp || '',
    location: applicationFields.location || '',
    latitude: applicationFields.latitude || '',
    longitude: applicationFields.longitude || '',
    unit_count: applicationFields.unit_count || '',
    need: applicationFields.need || '',
    idempotency_key: applicationFields.idempotency_key || '',
})

const initials = (name) => String(name || '?').charAt(0).toUpperCase()

const passwordForm = useForm({
    current_password: '',
    password: '',
    password_confirmation: '',
})

function simpanPassword() {
    passwordForm.post('/akun/password', {
        preserveScroll: true,
        onSuccess: () => passwordForm.reset(),
    })
}

function ajukanUlang() {
    applicationForm.post('/akun/pengajuan-ulang', {
        preserveScroll: true,
    })
}

// F6 — Web Push (VAPID) opt-in. Kanal PELENGKAP: WA tetap kanal utama.
// Degradasi anggun: tombol disembunyikan bila browser tak mendukung
// PushManager (mis. iOS belum di-install) atau kunci VAPID belum diset.
const pushSupported = typeof window !== 'undefined'
    && 'serviceWorker' in navigator
    && 'PushManager' in window
    && !!props.vapidPublicKey
const pushStatus = ref('idle') // idle | loading | active | error | denied

function urlBase64ToUint8Array(base64String) {
    const padding = '='.repeat((4 - (base64String.length % 4)) % 4)
    const base64 = (base64String + padding).replace(/-/g, '+').replace(/_/g, '/')
    const rawData = window.atob(base64)
    return Uint8Array.from([...rawData].map((char) => char.charCodeAt(0)))
}

async function aktifkanPush() {
    if (!pushSupported) return
    pushStatus.value = 'loading'

    try {
        const permission = await Notification.requestPermission()
        if (permission !== 'granted') {
            pushStatus.value = 'denied'
            return
        }

        const registration = await navigator.serviceWorker.ready
        const subscription = await registration.pushManager.subscribe({
            userVisibleOnly: true,
            applicationServerKey: urlBase64ToUint8Array(props.vapidPublicKey),
        })

        await fetch('/push/subscribe', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
            body: JSON.stringify(subscription.toJSON()),
        })

        pushStatus.value = 'active'
    } catch (error) {
        pushStatus.value = 'error'
    }
}
</script>

<template>
    <AppShell :nav-items="[]" brand-name="Akun Saya">
        <div class="space-y-5">
            <Head><title>Akun Saya</title></Head>

            <a
                :href="backTo"
                class="inline-flex items-center gap-1 text-sm font-semibold text-slate-500 hover:text-slate-700"
            >
                &larr; Kembali
            </a>

            <section class="rounded-[2rem] bg-brand-grad-hero px-5 py-5 text-white shadow-[0_24px_60px_-40px_rgba(15,23,42,0.8)]">
                <div class="flex items-center gap-4">
                    <div class="flex h-16 w-16 items-center justify-center rounded-full bg-white/10 font-jost text-2xl font-bold">
                        {{ initials(user.name) }}
                    </div>
                    <div>
                        <p class="font-jost text-xl font-bold">{{ user.name }}</p>
                        <p class="mt-1 text-sm text-white/70">{{ user.email }}</p>
                        <p v-if="user.phone" class="mt-0.5 text-sm text-white/70">{{ user.phone }}</p>
                    </div>
                </div>
            </section>

            <section v-if="application" class="rounded-[1.75rem] border border-black/5 bg-white px-4 py-5 shadow-[0_20px_45px_-40px_rgba(15,23,42,0.7)]">
                <p class="text-xs font-semibold uppercase tracking-[0.24em] text-slate-500">Pengajuan lembaga</p>
                <div class="mt-2 flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h3 class="font-jost text-lg text-slate-900">{{ application.organization }}</h3>
                        <p class="mt-1 text-sm text-slate-500">Referensi {{ application.reference }}</p>
                    </div>
                    <span class="rounded-full bg-slate-100 px-3 py-1 text-sm font-semibold text-slate-700">
                        {{ application.status_label }}
                    </span>
                    <span v-if="application.is_resubmission" class="rounded-full bg-amber-50 px-3 py-1 text-sm font-semibold text-amber-800">
                        Pengajuan ulang
                    </span>
                </div>

                <p v-if="application.rejection_reason" class="mt-4 rounded-xl bg-rose-50 px-3 py-2 text-sm text-rose-800">
                    Alasan perbaikan: {{ application.rejection_reason }}
                </p>

                <a
                    v-if="application.demo_login_url"
                    :href="application.demo_login_url"
                    class="mt-4 inline-flex items-center rounded-xl bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white"
                >
                    Kembali ke ruang demo
                </a>

                <div v-if="application.history?.length" class="mt-5 border-t border-slate-100 pt-4">
                    <p class="text-sm font-semibold text-slate-800">Riwayat pengajuan</p>
                    <ol class="mt-3 space-y-3">
                        <li v-for="item in application.history" :key="item.reference" class="rounded-xl bg-slate-50 px-3 py-2 text-sm">
                            <div class="flex flex-wrap justify-between gap-2">
                                <span class="flex flex-wrap items-center gap-2 font-medium text-slate-800">
                                    {{ item.reference }}
                                    <span v-if="item.is_resubmission" class="rounded-full bg-amber-50 px-2 py-0.5 text-xs font-semibold text-amber-800">Pengajuan ulang</span>
                                </span>
                                <span class="text-slate-500">{{ item.status_label }} · {{ item.created_at }}</span>
                            </div>
                            <p v-if="item.rejection_reason" class="mt-1 text-rose-700">{{ item.rejection_reason }}</p>
                            <details class="mt-2 rounded-lg border border-slate-200 bg-white px-2 py-1.5">
                                <summary class="cursor-pointer text-xs font-semibold text-slate-700">Buka versi ini</summary>
                                <dl class="mt-2 grid gap-2 text-xs text-slate-600 sm:grid-cols-2">
                                    <div v-for="field in item.fields" :key="field.field">
                                        <dt class="font-medium text-slate-700">{{ field.label }}</dt>
                                        <dd>{{ field.value || '—' }}</dd>
                                    </div>
                                </dl>
                            </details>
                            <div v-if="item.changes?.length" class="mt-2 border-t border-slate-200 pt-2">
                                <p class="text-xs font-semibold uppercase tracking-[0.16em] text-slate-500">Perubahan dari pengajuan sebelumnya</p>
                                <ul class="mt-1 space-y-1 text-xs text-slate-600">
                                    <li v-for="change in item.changes" :key="change.field">
                                        <span class="font-medium text-slate-700">{{ change.label }}:</span>
                                        {{ change.old || '—' }} → {{ change.new || '—' }}
                                    </li>
                                </ul>
                            </div>
                        </li>
                    </ol>
                </div>

                <form v-if="application.can_resubmit" class="mt-5 border-t border-slate-100 pt-4" @submit.prevent="ajukanUlang">
                    <p class="text-sm font-semibold text-slate-800">Perbaiki dan ajukan ulang</p>
                    <p class="mt-1 text-sm text-slate-500">Data sebelumnya sudah diisi. Ubah hanya bagian yang perlu diperbaiki.</p>
                    <input v-model="applicationForm.idempotency_key" type="hidden">
                    <div class="mt-4 grid gap-3 sm:grid-cols-2">
                        <label class="text-sm font-medium text-slate-700">Nama lembaga
                            <input v-model="applicationForm.organization" required maxlength="180" class="mt-1 w-full rounded-xl border-slate-200 text-sm">
                        </label>
                        <label class="text-sm font-medium text-slate-700">Jenis lembaga
                            <input v-model="applicationForm.institution_type" required maxlength="80" class="mt-1 w-full rounded-xl border-slate-200 text-sm">
                        </label>
                        <label class="text-sm font-medium text-slate-700">Nama kontak
                            <input v-model="applicationForm.contact_name" required maxlength="120" class="mt-1 w-full rounded-xl border-slate-200 text-sm">
                        </label>
                        <label class="text-sm font-medium text-slate-700">WhatsApp
                            <input v-model="applicationForm.whatsapp" required maxlength="30" class="mt-1 w-full rounded-xl border-slate-200 text-sm">
                        </label>
                        <label class="text-sm font-medium text-slate-700">Lokasi
                            <textarea v-model="applicationForm.location" required maxlength="500" rows="3" class="mt-1 w-full rounded-xl border-slate-200 text-sm"></textarea>
                        </label>
                        <label class="text-sm font-medium text-slate-700">Lintang
                            <input v-model="applicationForm.latitude" type="number" min="-90" max="90" step="0.0000001" class="mt-1 w-full rounded-xl border-slate-200 text-sm">
                        </label>
                        <label class="text-sm font-medium text-slate-700">Bujur
                            <input v-model="applicationForm.longitude" type="number" min="-180" max="180" step="0.0000001" class="mt-1 w-full rounded-xl border-slate-200 text-sm">
                        </label>
                        <label class="text-sm font-medium text-slate-700">Jumlah unit
                            <input v-model="applicationForm.unit_count" type="number" min="1" max="10000" class="mt-1 w-full rounded-xl border-slate-200 text-sm">
                        </label>
                    </div>
                    <label class="mt-3 block text-sm font-medium text-slate-700">Kebutuhan utama
                        <textarea v-model="applicationForm.need" required maxlength="2000" rows="4" class="mt-1 w-full rounded-xl border-slate-200 text-sm"></textarea>
                    </label>
                    <p v-if="applicationForm.errors.application" class="mt-3 text-sm text-rose-600">{{ applicationForm.errors.application }}</p>
                    <button type="submit" class="mt-4 rounded-xl bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white disabled:opacity-60" :disabled="applicationForm.processing">
                        {{ applicationForm.processing ? 'Menyimpan…' : 'Kirim pengajuan ulang' }}
                    </button>
                </form>
            </section>

            <section class="rounded-[1.75rem] border border-black/5 bg-white px-4 py-5 shadow-[0_20px_45px_-40px_rgba(15,23,42,0.7)]">
                <p class="text-xs font-semibold uppercase tracking-[0.24em] text-slate-500">
                    Keamanan
                </p>
                <h3 class="mt-2 font-jost text-lg text-slate-900">Ubah Kata Sandi</h3>

                <p v-if="flashSuccess" class="mt-3 rounded-xl bg-emerald-600/10 px-3 py-2 text-sm font-medium text-emerald-800">
                    {{ flashSuccess }}
                </p>

                <form class="mt-4 grid gap-4" @submit.prevent="simpanPassword">
                    <UiField label="Kata sandi saat ini" :error="passwordForm.errors.current_password" required>
                        <template #default="{ fieldId, describedby, invalid }">
                            <UiInput
                                :id="fieldId"
                                v-model="passwordForm.current_password"
                                type="password"
                                :invalid="invalid"
                                :aria-describedby="describedby"
                            />
                        </template>
                    </UiField>

                    <UiField label="Kata sandi baru" :error="passwordForm.errors.password" hint="Minimal 8 karakter" required>
                        <template #default="{ fieldId, describedby, invalid }">
                            <UiInput
                                :id="fieldId"
                                v-model="passwordForm.password"
                                type="password"
                                :invalid="invalid"
                                :aria-describedby="describedby"
                            />
                        </template>
                    </UiField>

                    <UiField label="Konfirmasi kata sandi baru" required>
                        <template #default="{ fieldId, describedby }">
                            <UiInput
                                :id="fieldId"
                                v-model="passwordForm.password_confirmation"
                                type="password"
                                :aria-describedby="describedby"
                            />
                        </template>
                    </UiField>

                    <UiButton type="submit" block :loading="passwordForm.processing">
                        Simpan Kata Sandi
                    </UiButton>
                </form>
            </section>

            <section v-if="pushSupported || pushStatus === 'active'" class="rounded-[1.75rem] border border-black/5 bg-white px-4 py-5 shadow-[0_20px_45px_-40px_rgba(15,23,42,0.7)]">
                <p class="text-xs font-semibold uppercase tracking-[0.24em] text-slate-500">
                    Notifikasi
                </p>
                <h3 class="mt-2 font-jost text-lg text-slate-900">Notifikasi Push</h3>
                <p class="mt-1 text-sm text-slate-500">
                    Kanal pelengkap — WhatsApp tetap kanal utama pemberitahuan.
                </p>

                <button
                    v-if="pushSupported && pushStatus !== 'active'"
                    type="button"
                    class="mt-4 flex w-full items-center justify-center gap-2 rounded-xl bg-emerald-600 px-4 py-3 text-sm font-semibold text-white disabled:opacity-60"
                    :disabled="pushStatus === 'loading'"
                    @click="aktifkanPush"
                >
                    {{ pushStatus === 'loading' ? 'Mengaktifkan…' : 'Aktifkan Notifikasi Push' }}
                </button>
                <p v-if="pushStatus === 'active'" class="mt-4 rounded-xl bg-emerald-600/10 px-3 py-2 text-sm font-medium text-emerald-800">
                    Notifikasi push aktif di perangkat ini.
                </p>
                <p v-else-if="pushStatus === 'denied'" class="mt-4 text-sm text-slate-500">
                    Izin notifikasi ditolak browser. Aktifkan lewat pengaturan browser bila ingin mencoba lagi.
                </p>
                <p v-else-if="pushStatus === 'error'" class="mt-4 text-sm text-rose-600">
                    Gagal mengaktifkan notifikasi push. Coba lagi nanti.
                </p>
            </section>
        </div>
    </AppShell>
</template>
