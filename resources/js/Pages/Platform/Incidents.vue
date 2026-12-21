<script setup>
import '../../../css/platform-incidents.css';
import { computed, ref } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import PlatformAppLayout from '@/Layouts/PlatformAppLayout.vue';
import PlatformIcon from '@/Components/Platform/PlatformIcon.vue';
import PlatformState from '@/Components/Platform/PlatformState.vue';
import { usePlatformUrlFilterSync } from '@/Shared/usePlatformUrlFilterSync';

const props = defineProps({
    operator: Object,
    navigation: Array,
    legacyPanelUrl: String,
    filters: Object,
    summary: Object,
    incidents: Object,
    components: Array,
    announcementOptions: Array,
});
const searchTerm = ref(props.filters?.q || '');
usePlatformUrlFilterSync(() => { searchTerm.value = props.filters?.q || ''; });
const loading = ref(false);
const requestError = ref(false);
const requestUnauthorized = ref(false);
const hasFilters = computed(() => (props.filters?.status || 'all') !== 'all'
    || (props.filters?.component || 'all') !== 'all'
    || Boolean(props.filters?.q));
const linkingId = ref(null);
const linkingMaintenanceId = ref(null);
const selectedAnnouncementIds = ref({});
const selectedMaintenanceWindowIds = ref({});
const statusTabs = [
    { key: 'all', label: 'Semua', count: 'all' },
    { key: 'active', label: 'Aktif', count: 'active' },
    { key: 'recovering', label: 'Pemulihan', count: 'recovering' },
    { key: 'recovered', label: 'Pulih', count: 'recovered' },
];

function go(status = props.filters?.status || 'all', component = props.filters?.component || 'all', q = searchTerm.value) {
    if (requestUnauthorized.value) return;
    loading.value = true;
    requestError.value = false;
    router.get('/platform/log-gangguan', {
        status: status === 'all' ? undefined : status,
        component: component === 'all' ? undefined : component,
        q: q.trim() || undefined,
    }, {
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

function rollbackLink(selection, incident) { delete selection.value[incident.id]; }

function retry() {
    go();
}

function clearFilters() {
    searchTerm.value = '';
    go('all', 'all', '');
}

function formatDate(value) {
    if (!value) return 'Belum pulih';
    const date = new Date(value);
    return Number.isNaN(date.getTime())
        ? 'Belum ada data'
        : new Intl.DateTimeFormat('id-ID', { day: 'numeric', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' }).format(date);
}

function statusClass(value) { return `is-${value || 'unknown'}`; }
function impactClass(value) { return `is-${value || 'unknown'}`; }

function announcementOptionsFor(incident) {
    return (props.announcementOptions || []).filter((option) => option.target_scope === 'all' || option.tenant_id === incident.tenant_id);
}

function selectedAnnouncementId(incident) {
    return selectedAnnouncementIds.value[incident.id] ?? incident.announcement?.id ?? '';
}

function linkAnnouncement(incident, value) {
    selectedAnnouncementIds.value[incident.id] = value;
    requestError.value = false;
    linkingId.value = incident.id;
    router.patch(incident.announcement_url, { announcement_id: value || null }, {
        preserveScroll: true,
        onHttpException: (response) => { rollbackLink(selectedAnnouncementIds, incident); return handleHttpException(response); },
        onNetworkError: () => { rollbackLink(selectedAnnouncementIds, incident); return handleNetworkError(); },
        onFinish: () => { linkingId.value = null; },
    });
}

function maintenanceOptionsFor(incident) {
    return incident.maintenance_options || [];
}

function selectedMaintenanceWindowId(incident) {
    return selectedMaintenanceWindowIds.value[incident.id] ?? incident.maintenance_window?.id ?? '';
}

function linkMaintenanceWindow(incident, value) {
    selectedMaintenanceWindowIds.value[incident.id] = value;
    requestError.value = false;
    linkingMaintenanceId.value = incident.id;
    router.patch(incident.maintenance_url, { maintenance_window_id: value || null }, {
        preserveScroll: true,
        onHttpException: (response) => { rollbackLink(selectedMaintenanceWindowIds, incident); return handleHttpException(response); },
        onNetworkError: () => { rollbackLink(selectedMaintenanceWindowIds, incident); return handleNetworkError(); },
        onFinish: () => { linkingMaintenanceId.value = null; },
    });
}
</script>

<template>
    <Head title="Log Gangguan" />
    <PlatformAppLayout :operator="operator" :navigation="navigation" :legacy-panel-url="legacyPanelUrl" breadcrumb-group="Sistem & Akses" breadcrumb-page="Log Gangguan">
        <div class="platform-content platform-incidents-page">
            <section class="platform-page-heading platform-incidents-heading">
                <div>
                    <p class="platform-eyebrow">Operasional / monitoring</p>
                    <h1>Log Gangguan</h1>
                    <p>Ledger gangguan berasal dari pemeriksaan otomatis. Operator dapat menautkan tiket, pengumuman, dan jadwal pemeliharaan tanpa mengubah bukti probe.</p>
                </div>
                <span class="platform-incidents-heading-note"><PlatformIcon name="activity" /> Diperbarui oleh pemeriksaan layanan</span>
            </section>

            <PlatformState v-if="requestUnauthorized" class="platform-panel" variant="unauthorized" title="Akses log gangguan tidak tersedia" message="Sesi atau izin Anda tidak lagi memberi akses. Data operasional disembunyikan." />
            <template v-else>
            <section class="platform-incidents-stats" aria-label="Ringkasan gangguan">
                <div class="platform-incidents-stat"><span class="is-blue"><PlatformIcon name="alert" /></span><div><small>Semua insiden</small><strong>{{ summary.all }}</strong></div></div>
                <div class="platform-incidents-stat"><span class="is-red"><PlatformIcon name="alert" /></span><div><small>Aktif</small><strong>{{ summary.active }}</strong></div></div>
                <div class="platform-incidents-stat"><span class="is-amber"><PlatformIcon name="clock" /></span><div><small>Pemulihan</small><strong>{{ summary.recovering }}</strong></div></div>
                <div class="platform-incidents-stat"><span class="is-green"><PlatformIcon name="check" /></span><div><small>Pulih</small><strong>{{ summary.recovered }}</strong></div></div>
            </section>

            <section class="platform-panel platform-incidents-panel">
                <div class="platform-panel-header platform-incidents-panel-header">
                    <div><p class="platform-eyebrow">Ledger pusat</p><h2>Riwayat gangguan</h2><p>Urutan mengutamakan gangguan aktif dan dampak tertinggi.</p></div>
                    <form class="platform-incidents-search" role="search" @submit.prevent="go()">
                        <PlatformIcon name="search" />
                        <label class="platform-sr-only" for="incident-search">Cari insiden</label>
                        <input id="incident-search" v-model="searchTerm" type="search" placeholder="Cari mitra atau identitas insiden" />
                        <button v-if="searchTerm" type="button" aria-label="Hapus pencarian" @click="clearFilters">×</button>
                    </form>
                </div>

                <div class="platform-incidents-toolbar">
                    <div class="platform-incidents-status-tabs" role="group" aria-label="Filter status gangguan">
                        <button v-for="tab in statusTabs" :key="tab.key" type="button" :aria-pressed="(filters.status || 'all') === tab.key" :class="{ 'is-active': (filters.status || 'all') === tab.key }" @click="go(tab.key)">{{ tab.label }} <span>{{ summary[tab.count] }}</span></button>
                    </div>
                    <label class="platform-incidents-component">Komponen<select :value="filters.component || 'all'" @change="go(filters.status || 'all', $event.target.value)"><option value="all">Semua komponen</option><option v-for="component in components" :key="component.key" :value="component.key">{{ component.label }}</option></select></label>
                    <span v-if="loading" class="platform-incidents-loading" role="status">Memuat…</span>
                </div>

                <PlatformState v-if="loading && !incidents?.data?.length" variant="loading" title="Memuat daftar gangguan" message="Mengambil data monitoring terbaru." />
                <PlatformState v-else-if="requestError && !incidents?.data?.length" variant="error" title="Gangguan gagal dimuat" message="Periksa koneksi lalu coba lagi. Data monitoring tidak berubah.">
                    <template #action><button type="button" class="platform-incidents-retry" @click="retry">Coba lagi</button></template>
                </PlatformState>
                <PlatformState v-else-if="!incidents?.data?.length" :variant="hasFilters ? 'no-results' : 'empty'" :title="hasFilters ? 'Tidak ada gangguan yang cocok' : 'Belum ada catatan gangguan'" :message="hasFilters ? 'Ubah atau hapus filter untuk melihat catatan lain.' : 'Catatan akan muncul setelah pemeriksaan layanan mencatat gangguan.'">
                    <template #action><button v-if="hasFilters" type="button" class="platform-incidents-retry" @click="clearFilters">Hapus filter</button></template>
                </PlatformState>
                <PlatformState v-if="loading && incidents?.data?.length" compact variant="loading" title="Memperbarui daftar gangguan" message="Daftar gangguan sedang dimuat." />
                <PlatformState v-else-if="requestError && incidents?.data?.length" compact variant="stale" title="Pembaruan gangguan gagal" message="Daftar menampilkan data terakhir yang berhasil dimuat." />

                <div v-if="incidents?.data?.length" class="platform-incidents-list">
                    <article v-for="incident in incidents.data" :key="incident.id" class="platform-incident-row">
                        <div class="platform-incident-icon" :class="impactClass(incident.impact)"><PlatformIcon name="alert" /></div>
                        <div class="platform-incident-main">
                            <div class="platform-incident-title-line">
                                <h3>{{ incident.tenant }}</h3>
                                <span class="platform-incident-impact" :class="impactClass(incident.impact)">{{ incident.impact_label }}</span>
                                <span class="platform-incident-status" :class="statusClass(incident.status)"><i></i>{{ incident.status_label }}</span>
                            </div>
                            <p><strong>{{ incident.component_label }}</strong> · {{ incident.incident_key }}</p>
                            <small>Mulai {{ formatDate(incident.started_at) }} · Bukti terakhir {{ formatDate(incident.last_evidence_at) }} · Sumber {{ incident.source || 'monitoring' }} · Normal berturut {{ incident.normal_results }}</small>
                            <small v-if="incident.last_recovery_evidence_at">Bukti pemulihan terakhir {{ formatDate(incident.last_recovery_evidence_at) }}</small>
                            <small v-if="incident.evidence_status === 'stale'" role="status">Bukti sudah usang; kondisi terbaru belum terkonfirmasi.</small>
                            <small v-else-if="incident.evidence_status === 'unknown'" role="status">Belum ada waktu bukti yang dapat dipastikan.</small>
                            <small v-if="incident.announcement">Komunikasi: {{ incident.announcement.title }} · {{ incident.announcement.status === 'published' ? 'terbit' : 'draf' }}<template v-if="incident.announcement.published_at"> · {{ formatDate(incident.announcement.published_at) }}</template></small>
                            <div class="platform-incident-communication">
                                <label :for="`incident-announcement-${incident.id}`">Komunikasi terkait</label>
                                <select :id="`incident-announcement-${incident.id}`" :value="selectedAnnouncementId(incident)" :disabled="linkingId === incident.id" @change="linkAnnouncement(incident, $event.target.value)">
                                    <option value="">Belum ditautkan</option>
                                    <option v-for="option in announcementOptionsFor(incident)" :key="option.id" :value="option.id">{{ option.title }} · {{ option.status === 'published' ? 'terbit' : 'draf' }}</option>
                                </select>
                                <span v-if="linkingId === incident.id" role="status">Menyimpan…</span>
                            </div>
                            <div class="platform-incident-communication">
                                <label :for="`incident-maintenance-${incident.id}`">Jadwal pemeliharaan</label>
                                <select :id="`incident-maintenance-${incident.id}`" :value="selectedMaintenanceWindowId(incident)" :disabled="linkingMaintenanceId === incident.id" @change="linkMaintenanceWindow(incident, $event.target.value)">
                                    <option value="">Tidak ditautkan</option>
                                    <option v-for="option in maintenanceOptionsFor(incident)" :key="option.id" :value="option.id" :disabled="!['scheduled', 'active', 'completed'].includes(option.status)">{{ option.title }} · {{ option.target_scope === 'all' ? 'Semua mitra' : incident.tenant }} · {{ option.status_label }} · {{ option.starts_at ? formatDate(option.starts_at) : 'Waktu belum ditentukan' }}</option>
                                </select>
                                <span v-if="linkingMaintenanceId === incident.id" role="status">Menyimpan…</span>
                            </div>
                        </div>
                        <div class="platform-incident-meta">
                            <span v-if="incident.ticket_number">{{ incident.ticket_number }} · {{ incident.ticket_status }}</span>
                            <span v-if="incident.resolved_at">Pulih {{ formatDate(incident.resolved_at) }}</span>
                            <span v-if="incident.reopen_count">Dibuka ulang {{ incident.reopen_count }}×</span>
                        </div>
                    </article>
                </div>

                <div v-if="incidents?.last_page > 1" class="platform-incidents-pagination"><span>Halaman {{ incidents.current_page }} dari {{ incidents.last_page }}</span><div><a v-if="incidents.prev_page_url" :href="incidents.prev_page_url">Sebelumnya</a><a v-if="incidents.next_page_url" :href="incidents.next_page_url">Berikutnya</a></div></div>
            </section>
            </template>
        </div>
    </PlatformAppLayout>
</template>
