<script setup>
import '../../../css/platform-incidents.css';
import { ref } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import PlatformAppLayout from '@/Layouts/PlatformAppLayout.vue';
import PlatformIcon from '@/Components/Platform/PlatformIcon.vue';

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
const loading = ref(false);
const linkingId = ref(null);
const selectedAnnouncementIds = ref({});
const statusTabs = [
    { key: 'all', label: 'Semua', count: 'all' },
    { key: 'active', label: 'Aktif', count: 'active' },
    { key: 'recovering', label: 'Pemulihan', count: 'recovering' },
    { key: 'recovered', label: 'Pulih', count: 'recovered' },
];

function go(status = props.filters?.status || 'all', component = props.filters?.component || 'all', q = searchTerm.value) {
    loading.value = true;
    router.get('/platform/log-gangguan', {
        status: status === 'all' ? undefined : status,
        component: component === 'all' ? undefined : component,
        q: q.trim() || undefined,
    }, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
        onFinish: () => { loading.value = false; },
    });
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
    linkingId.value = incident.id;
    router.patch(incident.announcement_url, { announcement_id: value || null }, {
        preserveScroll: true,
        onFinish: () => { linkingId.value = null; },
    });
}
</script>

<template>
    <Head title="Log Gangguan" />
    <PlatformAppLayout :operator="operator" :navigation="navigation" :legacy-panel-url="legacyPanelUrl" breadcrumb-group="Operasional" breadcrumb-page="Log Gangguan">
        <div class="platform-content platform-incidents-page">
            <section class="platform-page-heading platform-incidents-heading">
                <div>
                    <p class="platform-eyebrow">Operasional / monitoring</p>
                    <h1>Log Gangguan</h1>
                    <p>Ledger gangguan berasal dari pemeriksaan otomatis. Operator dapat menautkan komunikasi yang sesuai tanpa mengubah bukti probe.</p>
                </div>
                <span class="platform-incidents-heading-note"><PlatformIcon name="activity" /> Diperbarui oleh pemeriksaan layanan</span>
            </section>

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
                            <small>Mulai {{ formatDate(incident.started_at) }} · Sumber {{ incident.source || 'monitoring' }} · Normal berturut {{ incident.normal_results }}</small>
                            <small v-if="incident.announcement">Komunikasi: {{ incident.announcement.title }} · {{ incident.announcement.status === 'published' ? 'terbit' : 'draf' }}<template v-if="incident.announcement.published_at"> · {{ formatDate(incident.announcement.published_at) }}</template></small>
                            <div class="platform-incident-communication">
                                <label :for="`incident-announcement-${incident.id}`">Komunikasi terkait</label>
                                <select :id="`incident-announcement-${incident.id}`" :value="selectedAnnouncementId(incident)" :disabled="linkingId === incident.id" @change="linkAnnouncement(incident, $event.target.value)">
                                    <option value="">Belum ditautkan</option>
                                    <option v-for="option in announcementOptionsFor(incident)" :key="option.id" :value="option.id">{{ option.title }} · {{ option.status === 'published' ? 'terbit' : 'draf' }}</option>
                                </select>
                                <span v-if="linkingId === incident.id" role="status">Menyimpan…</span>
                            </div>
                        </div>
                        <div class="platform-incident-meta">
                            <span v-if="incident.ticket_number">{{ incident.ticket_number }} · {{ incident.ticket_status }}</span>
                            <span v-if="incident.resolved_at">Pulih {{ formatDate(incident.resolved_at) }}</span>
                            <span v-if="incident.reopen_count">Dibuka ulang {{ incident.reopen_count }}×</span>
                        </div>
                    </article>
                </div>

                <div v-else class="platform-incidents-empty">
                    <span><PlatformIcon name="check" /></span>
                    <h3>Tidak ada gangguan</h3>
                    <p>Belum ada data yang sesuai filter saat ini.</p>
                    <button v-if="searchTerm || filters.status !== 'all' || filters.component !== 'all'" type="button" @click="clearFilters">Hapus filter</button>
                </div>
                <div v-if="incidents?.last_page > 1" class="platform-incidents-pagination"><span>Halaman {{ incidents.current_page }} dari {{ incidents.last_page }}</span><div><a v-if="incidents.prev_page_url" :href="incidents.prev_page_url">Sebelumnya</a><a v-if="incidents.next_page_url" :href="incidents.next_page_url">Berikutnya</a></div></div>
            </section>
        </div>
    </PlatformAppLayout>
</template>
