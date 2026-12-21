<script setup>
import '../../../css/platform-media-attempts.css';
import { computed, ref } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import PlatformAppLayout from '@/Layouts/PlatformAppLayout.vue';
import PlatformIcon from '@/Components/Platform/PlatformIcon.vue';
import PlatformState from '@/Components/Platform/PlatformState.vue';
import { usePlatformUrlFilterSync } from '@/Shared/usePlatformUrlFilterSync';

const props = defineProps({ operator: Object, navigation: Array, legacyPanelUrl: String, filters: Object, summary: Object, attempts: Object, actions: Object });
const search = ref(props.filters.q || '');
usePlatformUrlFilterSync(() => { search.value = props.filters.q || ''; });
const status = computed(() => props.filters.status || 'all');
const loading = ref(false);
const requestError = ref(false);
const requestUnauthorized = ref(false);
const retryingId = ref(null);
const hasFilters = computed(() => status.value !== 'all' || Boolean(props.filters.q));
const statuses = [
    { key: 'all', label: 'Semua' },
    { key: 'failed', label: 'Dapat dicoba lagi' },
    { key: 'rejected', label: 'Gagal permanen' },
    { key: 'exhausted', label: 'Batas retry' },
    { key: 'expired', label: 'Kedaluwarsa' },
];

function filter(nextStatus = status.value, query = search.value) {
    if (requestUnauthorized.value) return;
    loading.value = true;
    requestError.value = false;
    router.get('/platform/central-media-upload-attempts', { status: nextStatus === 'all' ? undefined : nextStatus, q: query.trim() || undefined }, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
        onHttpException: handleHttpException,
        onNetworkError: handleNetworkError,
        onFinish: () => { loading.value = false; },
    });
}

function handleHttpException(response) {
    requestUnauthorized.value = [401, 403].includes(response.status);
    requestError.value = !requestUnauthorized.value;
    return false;
}

function handleNetworkError() { requestError.value = true; return false; }

function retryFilters() { filter(); }

function clearFilters() {
    search.value = '';
    filter('all', '');
}

function retryUpload(attempt) {
    if (!attempt.can_retry || retryingId.value || requestUnauthorized.value) return;
    requestError.value = false;
    retryingId.value = attempt.id;
    router.post(attempt.retry_url, {}, {
        preserveScroll: true,
        onHttpException: handleHttpException,
        onNetworkError: handleNetworkError,
        onFinish: () => { retryingId.value = null; },
    });
}

function formatDate(value) {
    if (!value) return 'Belum ada data';
    const date = new Date(value);
    return Number.isNaN(date.getTime()) ? 'Belum ada data' : new Intl.DateTimeFormat('id-ID', { day: 'numeric', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' }).format(date);
}
</script>

<template>
    <Head title="Upload media gagal" />
    <PlatformAppLayout :operator="operator" :navigation="navigation" :legacy-panel-url="legacyPanelUrl" breadcrumb-group="AI & Konten" breadcrumb-page="Upload media gagal">
        <div class="platform-content platform-media-attempts-page">
            <section class="platform-page-heading platform-media-attempts-heading"><div><p class="platform-eyebrow">AI &amp; Konten · Blog Pusat</p><h1>Upload media gagal</h1><p>Periksa kegagalan registrasi media dan ulangi hanya saat berkas sementara masih tersedia.</p></div><a class="platform-media-attempts-back" :href="actions.library"><PlatformIcon name="layers" />Kembali ke Pustaka Media</a></section>
            <nav class="platform-subnav-links" aria-label="Area media pusat">
                <a :href="actions.library">Pustaka Media</a>
                <a href="/platform/central-media-upload-attempts" class="is-active" aria-current="page">Upload Gagal</a>
                <a href="/platform/central-media-settings">Kuota Media</a>
            </nav>
            <PlatformState v-if="requestUnauthorized" class="platform-panel" variant="unauthorized" title="Akses riwayat upload tidak tersedia" message="Sesi atau izin Anda tidak lagi memberi akses. Riwayat berkas disembunyikan." />
            <section v-if="!requestUnauthorized" class="platform-media-attempts-summary"><div><small>Total kegagalan</small><strong>{{ summary.all }}</strong></div><div><small>Dapat dicoba lagi</small><strong>{{ summary.retryable }}</strong></div></section>
            <section v-if="!requestUnauthorized" class="platform-panel platform-media-attempts-panel">
                <div class="platform-panel-header"><div><p class="platform-eyebrow">Riwayat proses</p><h2>Daftar upload gagal</h2></div><form class="platform-media-attempts-search" @submit.prevent="filter()"><label class="platform-sr-only" for="attempt-search">Cari file</label><PlatformIcon name="search" /><input id="attempt-search" v-model="search" type="search" placeholder="Cari nama file atau alasan" /></form></div>
                <div class="platform-media-attempts-toolbar"><div class="platform-media-attempts-tabs" role="group" aria-label="Filter kegagalan upload"><button v-for="item in statuses" :key="item.key" type="button" :aria-pressed="status === item.key" :class="{ 'is-active': status === item.key }" @click="filter(item.key)">{{ item.label }}</button></div><span v-if="loading" role="status">Memuat…</span></div>
                <PlatformState v-if="loading && !attempts?.data?.length" variant="loading" title="Memuat riwayat upload" message="Mengambil status percobaan upload media." />
                <PlatformState v-else-if="requestError && !attempts?.data?.length" variant="error" title="Riwayat upload gagal dimuat" message="Periksa koneksi lalu coba lagi."><template #action><button type="button" class="platform-media-attempt-retry" @click="retryFilters">Coba lagi</button></template></PlatformState>
                <template v-else>
                    <PlatformState v-if="loading && attempts?.data?.length" compact variant="loading" title="Memperbarui riwayat" message="Riwayat upload sedang dimuat." />
                    <PlatformState v-else-if="requestError && attempts?.data?.length" compact variant="stale" title="Pembaruan gagal" message="Riwayat menampilkan data terakhir yang berhasil dimuat." />
                    <div v-if="attempts?.data?.length" class="platform-media-attempts-list">
                        <article v-for="attempt in attempts.data" :key="attempt.id" class="platform-media-attempt">
                            <div class="platform-media-attempt-icon"><PlatformIcon name="alert" /></div>
                            <div class="platform-media-attempt-main"><div class="platform-media-attempt-title"><strong>{{ attempt.name }}</strong><span :class="`is-${attempt.status}`">{{ attempt.status_label }}</span></div><p>{{ attempt.reason }}</p><small>{{ attempt.attempts }} percobaan · Dibuat {{ formatDate(attempt.created_at) }} · Berlaku sampai {{ formatDate(attempt.expires_at) }}</small></div>
                            <button v-if="attempt.can_retry" type="button" class="platform-media-attempt-retry" :disabled="retryingId === attempt.id" @click="retryUpload(attempt)">{{ retryingId === attempt.id ? 'Mencoba…' : 'Coba lagi' }}</button><span v-else class="platform-media-attempt-closed">Unggah ulang</span>
                        </article>
                    </div>
                    <PlatformState v-else :variant="hasFilters ? 'no-results' : 'empty'" :title="hasFilters ? 'Tidak ada kegagalan yang cocok' : 'Tidak ada upload gagal'" :message="hasFilters ? 'Ubah atau hapus filter untuk melihat riwayat lain.' : 'Belum ada riwayat kegagalan upload media pusat.'"><template #action><button v-if="hasFilters" type="button" class="platform-media-attempt-retry" @click="clearFilters">Hapus filter</button></template></PlatformState>
                    <nav v-if="attempts?.data?.length && attempts?.last_page > 1" class="platform-media-attempts-pagination" aria-label="Paginasi upload gagal"><span>Halaman {{ attempts.current_page }} dari {{ attempts.last_page }}</span><div><a v-if="attempts.prev_page_url" :href="attempts.prev_page_url">Sebelumnya</a><a v-if="attempts.next_page_url" :href="attempts.next_page_url">Berikutnya</a></div></nav>
                </template>
            </section>
        </div>
    </PlatformAppLayout>
</template>
