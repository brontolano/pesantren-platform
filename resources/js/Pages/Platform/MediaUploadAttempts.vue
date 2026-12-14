<script setup>
import '../../../css/platform-media-attempts.css';
import { computed, ref } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import PlatformAppLayout from '@/Layouts/PlatformAppLayout.vue';
import PlatformIcon from '@/Components/Platform/PlatformIcon.vue';

const props = defineProps({ operator: Object, navigation: Array, legacyPanelUrl: String, filters: Object, summary: Object, attempts: Object, actions: Object });
const search = ref(props.filters.q || '');
const status = computed(() => props.filters.status || 'all');
const statuses = [
    { key: 'all', label: 'Semua' },
    { key: 'failed', label: 'Dapat dicoba lagi' },
    { key: 'rejected', label: 'Gagal permanen' },
    { key: 'exhausted', label: 'Batas retry' },
    { key: 'expired', label: 'Kedaluwarsa' },
];

function filter(nextStatus = status.value, query = search.value) {
    router.get('/platform/central-media-upload-attempts', { status: nextStatus === 'all' ? undefined : nextStatus, q: query.trim() || undefined }, { preserveState: true, preserveScroll: true, replace: true });
}

function retry(attempt) {
    if (!attempt.can_retry) return;
    router.post(attempt.retry_url, {}, { preserveScroll: true });
}

function formatDate(value) {
    if (!value) return 'Belum ada data';
    const date = new Date(value);
    return Number.isNaN(date.getTime()) ? 'Belum ada data' : new Intl.DateTimeFormat('id-ID', { day: 'numeric', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' }).format(date);
}
</script>

<template>
    <Head title="Upload media gagal" />
    <PlatformAppLayout :operator="operator" :navigation="navigation" :legacy-panel-url="legacyPanelUrl" breadcrumb-group="Konten / Blog Pusat" breadcrumb-page="Upload media gagal">
        <div class="platform-content platform-media-attempts-page">
            <section class="platform-page-heading platform-media-attempts-heading"><div><p class="platform-eyebrow">Pustaka Media</p><h1>Upload media gagal</h1><p>Periksa kegagalan registrasi media dan ulangi hanya saat berkas sementara masih tersedia.</p></div><a class="platform-media-attempts-back" :href="actions.library"><PlatformIcon name="layers" />Kembali ke Pustaka Media</a></section>
            <section class="platform-media-attempts-summary"><div><small>Total kegagalan</small><strong>{{ summary.all }}</strong></div><div><small>Dapat dicoba lagi</small><strong>{{ summary.retryable }}</strong></div></section>
            <section class="platform-panel platform-media-attempts-panel"><div class="platform-panel-header"><div><p class="platform-eyebrow">Riwayat proses</p><h2>Daftar upload gagal</h2></div><form class="platform-media-attempts-search" @submit.prevent="filter()"><label class="platform-sr-only" for="attempt-search">Cari file</label><PlatformIcon name="search" /><input id="attempt-search" v-model="search" type="search" placeholder="Cari nama file atau alasan" /></form></div><div class="platform-media-attempts-toolbar"><div class="platform-media-attempts-tabs" role="group" aria-label="Filter kegagalan upload"><button v-for="item in statuses" :key="item.key" type="button" :aria-pressed="status === item.key" :class="{ 'is-active': status === item.key }" @click="filter(item.key)">{{ item.label }}</button></div></div><div v-if="attempts?.data?.length" class="platform-media-attempts-list"><article v-for="attempt in attempts.data" :key="attempt.id" class="platform-media-attempt"><div class="platform-media-attempt-icon"><PlatformIcon name="alert" /></div><div class="platform-media-attempt-main"><div class="platform-media-attempt-title"><strong>{{ attempt.name }}</strong><span :class="`is-${attempt.status}`">{{ attempt.status_label }}</span></div><p>{{ attempt.reason }}</p><small>{{ attempt.attempts }} percobaan · Dibuat {{ formatDate(attempt.created_at) }} · Berlaku sampai {{ formatDate(attempt.expires_at) }}</small></div><button v-if="attempt.can_retry" type="button" class="platform-media-attempt-retry" @click="retry(attempt)">Coba lagi</button><span v-else class="platform-media-attempt-closed">Unggah ulang</span></article></div><div v-else class="platform-media-attempts-empty"><PlatformIcon name="check" /><h3>Tidak ada upload gagal</h3><p>Semua proses media pusat berjalan baik atau belum ada riwayat kegagalan.</p></div><nav v-if="attempts?.last_page > 1" class="platform-media-attempts-pagination" aria-label="Paginasi upload gagal"><span>Halaman {{ attempts.current_page }} dari {{ attempts.last_page }}</span><div><a v-if="attempts.prev_page_url" :href="attempts.prev_page_url">Sebelumnya</a><a v-if="attempts.next_page_url" :href="attempts.next_page_url">Berikutnya</a></div></nav></section>
        </div>
    </PlatformAppLayout>
</template>
