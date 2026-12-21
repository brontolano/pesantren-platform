<script setup>
import '../../../css/platform-server.css';
import { computed, ref } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import PlatformAppLayout from '@/Layouts/PlatformAppLayout.vue';
import PlatformIcon from '@/Components/Platform/PlatformIcon.vue';
import PlatformState from '@/Components/Platform/PlatformState.vue';

const props = defineProps({
    operator: { type: Object, required: true },
    snapshot: { type: Object, required: true },
    navigation: { type: Array, required: true },
    legacyPanelUrl: { type: String, required: true },
});

const snapshot = computed(() => props.snapshot || {});
const activeTab = ref('services');
const serverHealth = computed(() => snapshot.value.server_health || {});
const checks = computed(() => [
    ...(snapshot.value.checks || []),
    ...(snapshot.value.runtime || []),
]);
const metricHistory = computed(() => snapshot.value.metric_history || {});
const metricRange = computed(() => snapshot.value.metric_range || '24h');

const serviceCards = computed(() => [
    { key: 'app', label: 'Aplikasi', icon: 'activity', reading: serverHealth.value.app },
    { key: 'database', label: 'Database pusat', icon: 'database', reading: serverHealth.value.database },
    { key: 'queue', label: 'Antrean pekerjaan', icon: 'layers', reading: serverHealth.value.queue },
]);

const resourceCards = computed(() => [
    { key: 'cpu', label: 'CPU', icon: 'cpu', reading: serverHealth.value.cpu, tone: 'green' },
    { key: 'ram', label: 'RAM', icon: 'memory', reading: serverHealth.value.ram, tone: 'gold' },
    { key: 'storage_total', label: 'Storage platform', icon: 'hard-drive', reading: serverHealth.value.storage_total, tone: 'blue' },
    { key: 'online_accounts_5min', label: 'Akun online', icon: 'users', reading: serverHealth.value.online_accounts_5min, tone: 'orange' },
]);

const historyCards = [
    { key: 'site_visits_central', label: 'Kunjungan situs pusat' },
    { key: 'site_visits_tenants', label: 'Kunjungan seluruh situs mitra' },
    { key: 'application_requests', label: 'Permintaan aplikasi' },
    { key: 'bandwidth', label: 'Bandwidth' },
];

const storageTenants = computed(() => serverHealth.value.storage_per_tenant?.metadata?.tenants || []);
const storageTelemetryState = computed(() => {
    const status = serverHealth.value.storage_per_tenant?.status;
    if (status === 'stale') return 'stale';
    if (status === 'error') return 'error';
    if (!storageTenants.value.length || !status || ['unknown', 'missing'].includes(status)) return 'empty';
    return null;
});
const storageTelemetryTitle = computed(() => ({
    empty: storageTenants.value.length ? 'Belum ada data storage mitra' : 'Belum ada mitra yang dapat diukur',
    stale: 'Data storage mitra tertunda',
    error: 'Data storage mitra gagal dimuat',
}[storageTelemetryState.value] || ''));
const checkedAt = computed(() => formatDate(snapshot.value.checked_at));
const currentStatus = computed(() => {
    const statuses = [
        ...serviceCards.value.map((item) => item.reading?.status),
        ...resourceCards.value.map((item) => item.reading?.status),
        serverHealth.value.storage_per_tenant?.status,
        ...checks.value.map((item) => item.status),
    ].filter(Boolean);

    if (!statuses.length) return 'unknown';
    if (statuses.includes('error')) return 'error';
    if (statuses.some((status) => ['warning', 'stale', 'missing'].includes(status))) return 'warning';
    if (statuses.includes('unknown')) return 'unknown';
    return 'ok';
});

const statusCounts = computed(() => checks.value.reduce((counts, item) => {
    const status = item.status || 'unknown';
    counts[status] = (counts[status] || 0) + 1;
    return counts;
}, {}));

function formatDate(value) {
    if (!value) return 'Belum tersedia';
    const date = new Date(value);
    if (Number.isNaN(date.getTime())) return 'Belum tersedia';
    return new Intl.DateTimeFormat('id-ID', {
        day: '2-digit', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit',
    }).format(date);
}

function formatNumber(value) {
    return new Intl.NumberFormat('id-ID', { maximumFractionDigits: 1 }).format(Number(value));
}

function formatBytes(value) {
    if (value === null || value === undefined || value === '') return 'Belum ada data';
    const bytes = Number(value);
    if (!Number.isFinite(bytes)) return 'Belum ada data';
    if (bytes < 1024 * 1024) return `${formatNumber(bytes / 1024)} KB`;
    if (bytes < 1024 * 1024 * 1024) return `${formatNumber(bytes / (1024 * 1024))} MB`;
    return `${formatNumber(bytes / (1024 * 1024 * 1024))} GB`;
}

function statusLabel(status) {
    return {
        ok: 'Berjalan', warning: 'Perlu ditinjau', stale: 'Data tertunda',
        missing: 'Belum aktif', error: 'Gangguan', unknown: 'Belum ada data',
    }[status] || 'Belum diketahui';
}

function statusClass(status) {
    return ['ok', 'warning', 'stale', 'missing', 'error', 'unknown'].includes(status)
        ? `is-${status}`
        : 'is-unknown';
}

function readingValue(reading) {
    if (!reading) return 'Belum ada data';
    if (reading.value === null || reading.value === undefined) {
        if (reading.status === 'ok' && reading.detail?.toLowerCase().includes('terhubung')) return 'Terhubung';
        if (reading.status === 'ok') return 'Berjalan';
        return 'Belum ada data';
    }

    return `${formatNumber(reading.value)} ${reading.unit || ''}`.trim();
}

function readingDetail(reading) {
    if (!reading) return 'Adapter belum tersedia.';
    return reading.detail || 'Tidak ada detail pemeriksaan.';
}

function readingMeasuredAt(reading) {
    return reading?.measured_at ? `Diukur ${formatDate(reading.measured_at)}` : 'Waktu pengukuran belum tersedia';
}

function historyItem(key) {
    return metricHistory.value[key] || { status: 'unknown', points: [], detail: 'Belum ada data.' };
}

function openRange(range) {
    if (range === metricRange.value) return;
    router.get('/platform/server', { metricRange: range }, { preserveScroll: true, preserveState: true, replace: true });
}

function metricSource(reading) {
    return reading?.source || 'Belum ditentukan';
}
</script>

<template>
    <Head title="Kondisi server" />
    <PlatformAppLayout
        :operator="operator"
        :navigation="navigation"
        :legacy-panel-url="legacyPanelUrl"
        :handoff-count="snapshot.chat?.handoff_count ?? 0"
        breadcrumb-group="Sistem & Akses"
        breadcrumb-page="Server"
    >
        <div class="platform-content platform-server-page">
            <section class="platform-page-heading platform-server-heading">
                <div>
                    <p class="platform-eyebrow">Sistem &amp; Akses</p>
                    <h1>Kondisi server</h1>
                    <p>Pantau kesehatan aplikasi pusat, resource, antrean, dan runtime dari satu tempat.</p>
                </div>
                <div class="platform-server-last-check">
                    <span class="platform-live-dot"></span>
                    <span>Terakhir diperiksa<br><strong>{{ checkedAt }}</strong></span>
                </div>
            </section>

            <section class="platform-server-summary" :class="`is-${currentStatus}`" aria-live="polite">
                <div class="platform-server-summary-icon"><PlatformIcon :name="currentStatus === 'ok' ? 'check' : 'alert'" /></div>
                <div class="platform-server-summary-copy">
                    <span class="platform-eyebrow">Status pusat</span>
                    <h2>{{ statusLabel(currentStatus) }}</h2>
                    <p v-if="currentStatus === 'ok'">Layanan inti merespons dan pemeriksaan runtime tidak menemukan gangguan aktif.</p>
                    <p v-else-if="currentStatus === 'unknown'">Sebagian pemeriksaan belum memiliki sample terukur. Status ini tidak dianggap sehat secara otomatis.</p>
                    <p v-else>Periksa detail layanan di bawah untuk melihat komponen yang membutuhkan perhatian.</p>
                </div>
                <div class="platform-server-summary-meta">
                    <span v-if="statusCounts.error">{{ statusCounts.error }} gangguan</span>
                    <span v-if="statusCounts.warning || statusCounts.stale">{{ (statusCounts.warning || 0) + (statusCounts.stale || 0) }} perlu ditinjau</span>
                    <span v-if="statusCounts.unknown">{{ statusCounts.unknown }} belum terukur</span>
                </div>
            </section>

            <nav class="platform-view-tabs" role="tablist" aria-label="Bagian kondisi server">
                <button type="button" role="tab" :aria-selected="activeTab === 'services'" :class="{ 'is-active': activeTab === 'services' }" @click="activeTab = 'services'">Layanan &amp; Resource</button>
                <button type="button" role="tab" :aria-selected="activeTab === 'telemetry'" :class="{ 'is-active': activeTab === 'telemetry' }" @click="activeTab = 'telemetry'">Tren &amp; Heartbeat</button>
                <button v-if="storageTenants.length || serverHealth.storage_per_tenant" type="button" role="tab" :aria-selected="activeTab === 'storage'" :class="{ 'is-active': activeTab === 'storage' }" @click="activeTab = 'storage'">Storage Mitra <span>{{ storageTenants.length }}</span></button>
            </nav>

            <section v-show="activeTab === 'services'" class="platform-server-section" aria-labelledby="server-services-heading">
                <div class="platform-server-section-heading">
                    <div><p class="platform-eyebrow">Layanan inti</p><h2 id="server-services-heading">Koneksi dan proses utama</h2></div>
                    <span class="platform-server-section-note">Sumber live dari pemeriksaan pusat</span>
                </div>
                <div class="platform-server-service-grid">
                    <article v-for="item in serviceCards" :key="item.key" class="platform-server-service-card">
                        <div class="platform-server-card-topline">
                            <span class="platform-server-card-icon"><PlatformIcon :name="item.icon" /></span>
                            <span class="platform-status-pill" :class="statusClass(item.reading?.status)"><i></i>{{ statusLabel(item.reading?.status) }}</span>
                        </div>
                        <h3>{{ item.label }}</h3>
                        <strong>{{ readingValue(item.reading) }}</strong>
                        <p>{{ readingDetail(item.reading) }}</p>
                        <small>{{ metricSource(item.reading) }}</small>
                    </article>
                </div>
            </section>

            <section v-show="activeTab === 'services'" class="platform-server-section" aria-labelledby="server-resources-heading">
                <div class="platform-server-section-heading">
                    <div><p class="platform-eyebrow">Resource</p><h2 id="server-resources-heading">Kapasitas dan penggunaan</h2></div>
                    <span class="platform-server-section-note">Nilai tanpa sample tetap ditandai</span>
                </div>
                <div class="platform-server-resource-grid">
                    <article v-for="item in resourceCards" :key="item.key" class="platform-server-resource-card" :class="`is-${item.tone}`">
                        <div class="platform-server-card-topline">
                            <span class="platform-server-card-icon"><PlatformIcon :name="item.icon" /></span>
                            <span class="platform-status-dot" :class="statusClass(item.reading?.status)" role="img" :aria-label="`${item.label}: ${statusLabel(item.reading?.status)}`"></span>
                        </div>
                        <p>{{ item.label }}</p>
                        <strong>{{ readingValue(item.reading) }}</strong>
                        <small>{{ readingMeasuredAt(item.reading) }}</small>
                    </article>
                </div>
            </section>

            <section v-show="activeTab === 'telemetry'" class="platform-server-lower-grid">
                <article class="platform-server-panel platform-server-telemetry">
                    <div class="platform-server-panel-heading">
                        <div><p class="platform-eyebrow">Telemetri platform</p><h2>Tren penggunaan</h2><p>Grafik hanya menampilkan sample yang benar-benar tersedia.</p></div>
                        <div class="platform-segmented" role="group" aria-label="Rentang grafik">
                            <button v-for="range in [{ key: '24h', label: '24 jam' }, { key: '7d', label: '7 hari' }, { key: '30d', label: '30 hari' }]" :key="range.key" type="button" :class="{ 'is-active': metricRange === range.key }" @click="openRange(range.key)">{{ range.label }}</button>
                        </div>
                    </div>
                    <div class="platform-server-chart-grid">
                        <article v-for="item in historyCards" :key="item.key" class="platform-server-chart-card">
                            <div class="platform-server-chart-title"><span>{{ item.label }}</span><strong v-if="historyItem(item.key).status === 'ok'">{{ formatNumber(historyItem(item.key).max_value) }} {{ historyItem(item.key).unit || '' }}</strong></div>
                            <svg v-if="['ok', 'stale'].includes(historyItem(item.key).status) && historyItem(item.key).svg_points" viewBox="0 0 100 44" role="img" :aria-label="`${item.label}, ${metricRange}`"><polyline :points="historyItem(item.key).svg_points" fill="none" stroke="currentColor" stroke-width="2" vector-effect="non-scaling-stroke" /></svg>
                            <div v-else class="platform-server-chart-empty">Belum ada data</div>
                            <small>{{ historyItem(item.key).detail || 'Sample belum tersedia.' }}<template v-if="historyItem(item.key).measured_at"> · Sampel terakhir {{ formatDate(historyItem(item.key).measured_at) }} · sumber {{ historyItem(item.key).source || 'Belum ditentukan' }}</template><template v-if="historyItem(item.key).status === 'stale'"> · Data tertunda</template></small>
                        </article>
                    </div>
                </article>

                <article class="platform-server-panel platform-server-runtime">
                    <div class="platform-server-panel-heading"><div><p class="platform-eyebrow">Runtime</p><h2>Heartbeat layanan</h2><p>Detak terakhir worker dan scheduler.</p></div><PlatformIcon name="clock" /></div>
                    <div class="platform-server-runtime-list">
                        <div v-for="item in checks" :key="item.label" class="platform-server-runtime-row">
                            <span class="platform-status-dot" :class="statusClass(item.status)" aria-hidden="true"></span>
                            <span><strong>{{ item.label }}</strong><small>{{ item.detail }}</small></span>
                            <em :class="statusClass(item.status)">{{ statusLabel(item.status) }}</em>
                        </div>
                        <div v-if="!checks.length" class="platform-server-empty">Pemeriksaan belum tersedia.</div>
                    </div>
                </article>
            </section>

            <section v-show="activeTab === 'storage'" v-if="storageTenants.length || serverHealth.storage_per_tenant" class="platform-server-panel platform-server-storage" aria-labelledby="server-storage-heading">
                <div class="platform-server-panel-heading"><div><p class="platform-eyebrow">Storage mitra</p><h2 id="server-storage-heading">Penggunaan per lembaga</h2><p>Footprint dihitung dari data storage yang terbaca pada sample terakhir.</p></div><span class="platform-server-section-note">{{ storageTenants.filter((item) => item.status === 'ok').length }} terukur · {{ readingMeasuredAt(serverHealth.storage_per_tenant) }}</span></div>
                <PlatformState v-if="storageTelemetryState === 'stale' && storageTenants.length" variant="stale" compact title="Data storage mitra tertunda" :message="serverHealth.storage_per_tenant?.detail || 'Tabel menampilkan sample terakhir yang tersedia.'" />
                <PlatformState v-else-if="storageTelemetryState" :variant="storageTelemetryState" compact :title="storageTelemetryTitle" :message="serverHealth.storage_per_tenant?.detail || 'Sumber storage mitra belum memberikan sample.'" />
                <div v-if="storageTenants.length && (!storageTelemetryState || storageTelemetryState === 'stale')" class="platform-table-wrap"><table class="platform-server-table"><thead><tr><th scope="col">Mitra</th><th scope="col">Status data</th><th scope="col">Footprint</th><th scope="col">Kuota terpakai</th><th scope="col">Detail</th></tr></thead><tbody><tr v-for="item in storageTenants" :key="item.tenant_id || item.tenant_name"><td data-label="Mitra"><strong>{{ item.tenant_name }}</strong></td><td data-label="Status data"><span class="platform-status-pill" :class="statusClass(item.status)"><i></i>{{ statusLabel(item.status) }}</span></td><td data-label="Footprint">{{ formatBytes(item.footprint_bytes) }}</td><td data-label="Kuota terpakai">{{ item.quota_percent !== null && item.quota_percent !== undefined ? `${item.quota_percent}% dari ${item.quota_gb} GB` : 'Belum ada data' }}</td><td data-label="Detail">{{ item.detail || 'Belum ada data' }}</td></tr></tbody></table></div>
            </section>
        </div>
    </PlatformAppLayout>
</template>
