<script setup>
import '../../../css/platform-operator-sessions.css';
import { ref } from 'vue';
import { Head, router, usePage } from '@inertiajs/vue3';
import PlatformAppLayout from '@/Layouts/PlatformAppLayout.vue';
import PlatformIcon from '@/Components/Platform/PlatformIcon.vue';
import PlatformState from '@/Components/Platform/PlatformState.vue';

const props = defineProps({ operator: Object, navigation: Array, legacyPanelUrl: String, available: Boolean, sessions: Array, actions: Object });
const page = usePage();
const busy = ref(false);

function formatDate(value) {
    if (!value) return 'Belum ada data';
    const date = new Date(value);
    return Number.isNaN(date.getTime())
        ? 'Belum ada data'
        : new Intl.DateTimeFormat('id-ID', { day: 'numeric', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' }).format(date);
}

function revoke(url) {
    if (busy.value) return;
    const prompt = url === props.actions.revoke_others
        ? 'Cabut semua sesi operator lain? Perangkat tersebut akan diminta masuk kembali saat membuat request berikutnya.'
        : 'Cabut sesi ini? Perangkat tersebut akan diminta masuk kembali saat membuat request berikutnya.';
    if (!window.confirm(prompt)) return;
    busy.value = true;
    router.post(url, {}, { preserveScroll: true, onFinish: () => { busy.value = false; } });
}
</script>

<template>
    <Head title="Sesi operator" />
    <PlatformAppLayout :operator="operator" :navigation="navigation" :legacy-panel-url="legacyPanelUrl" breadcrumb-group="Sistem & Akses" breadcrumb-page="Sesi operator">
        <div class="platform-content platform-operator-sessions-page">
            <header class="platform-page-heading">
                <div><p class="platform-eyebrow">Akses operator pusat</p><h1>Sesi aktif</h1><p>Periksa perangkat yang masuk dan cabut sesi yang tidak Anda kenali.</p></div>
                <button v-if="available" type="button" class="platform-operator-sessions-revoke-all" :disabled="busy" @click="revoke(actions.revoke_others)"><PlatformIcon name="lock" />{{ busy ? 'Memproses…' : 'Cabut semua sesi lain' }}</button>
            </header>

            <div v-if="page.props.flash?.success" class="platform-operator-sessions-feedback" role="status">{{ page.props.flash.success }}</div>
            <PlatformState v-if="!available" class="platform-panel" variant="error" title="Daftar sesi belum tersedia" message="Pencatatan sesi belum siap. Coba kembali setelah migrasi keamanan platform diterapkan." />
            <PlatformState v-else-if="sessions.length === 0" class="platform-panel" variant="empty" title="Tidak ada sesi aktif tercatat" message="Sesi ini akan muncul setelah pencatatan aktif pada permintaan platform berikutnya." />
            <section v-else class="platform-operator-sessions-list" aria-label="Daftar sesi operator">
                <article v-for="session in sessions" :key="session.id" class="platform-panel platform-operator-session-card">
                    <div class="platform-operator-session-icon"><PlatformIcon name="server" /></div>
                    <div class="platform-operator-session-details">
                        <div class="platform-operator-session-title"><strong>{{ session.is_current ? 'Sesi ini' : 'Sesi operator' }}</strong><span v-if="session.is_current" class="platform-operator-session-current">Sedang digunakan</span></div>
                        <p>{{ session.user_agent }}</p>
                        <small>Dimulai {{ formatDate(session.started_at) }} · Aktivitas terakhir {{ formatDate(session.last_activity_at) }}</small>
                    </div>
                    <button v-if="!session.is_current" type="button" :disabled="busy" @click="revoke(session.revoke_url)">{{ busy ? 'Memproses…' : 'Cabut sesi' }}</button>
                </article>
            </section>
            <p v-if="available" class="platform-operator-sessions-note">ID cookie dan alamat IP tidak ditampilkan. Sesi yang dicabut akan ditolak saat perangkat tersebut membuat request berikutnya.</p>
        </div>
    </PlatformAppLayout>
</template>
