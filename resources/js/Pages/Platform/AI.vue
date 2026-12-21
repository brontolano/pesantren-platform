<script setup>
import '../../../css/platform-ai.css';
import { computed, ref } from 'vue';
import { Head } from '@inertiajs/vue3';
import PlatformAppLayout from '@/Layouts/PlatformAppLayout.vue';
import PlatformIcon from '@/Components/Platform/PlatformIcon.vue';
import PlatformState from '@/Components/Platform/PlatformState.vue';

const props = defineProps({
    operator: { type: Object, required: true },
    navigation: { type: Array, required: true },
    legacyPanelUrl: { type: String, required: true },
    chatUrl: { type: String, required: true },
    providerConfigUrl: { type: String, required: true },
    checkedAt: { type: [String, Object], default: null },
    aiHealth: { type: Object, default: () => ({}) },
    runtimeStatus: { type: Object, default: () => ({}) },
});

const health = computed(() => props.aiHealth || {});
const runtime = computed(() => props.runtimeStatus || {});

const cards = computed(() => [
    { key: 'providers', label: 'Kesehatan penyedia', icon: 'sparkles', tone: 'green', reading: health.value.providers },
    { key: 'tokens_per_tenant', label: 'Token per mitra', icon: 'activity', tone: 'blue', reading: health.value.tokens_per_tenant },
    { key: 'active_incidents', label: 'Gangguan AI', icon: 'alert', tone: 'gold', reading: health.value.active_incidents },
]);

const activeTab = ref('providers');
const providerRows = computed(() => Object.entries(health.value.providers?.metadata?.providers || {}).map(([name, item]) => ({ name, ...(item || {}) })));
const tenantProviderRows = computed(() => health.value.providers?.metadata?.tenant_providers || []);
const tokenTenants = computed(() => health.value.tokens_per_tenant?.metadata?.tenants || []);

function formatDate(value) {
    if (!value) return 'Belum ada data';
    const date = new Date(value);
    if (Number.isNaN(date.getTime())) return 'Belum ada data';
    return new Intl.DateTimeFormat('id-ID', { day: '2-digit', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' }).format(date);
}

function statusLabel(status) {
    return { ok: 'Sehat', central: 'Aktif', warning: 'Perlu ditinjau', stale: 'Kedaluwarsa', error: 'Gagal', skipped: 'Dilewati', unknown: 'Belum ada data' }[status] || 'Belum ada data';
}

function statusClass(status) {
    if (['ok', 'central'].includes(status)) return 'is-ok';
    if (['warning', 'stale'].includes(status)) return 'is-warning';
    if (status === 'error') return 'is-error';
    return 'is-unknown';
}

function readingValue(reading) {
    if (!reading) return 'Belum ada data';
    if (reading.value === null || reading.value === undefined) return statusLabel(reading.status);
    return `${new Intl.NumberFormat('id-ID').format(Number(reading.value))} ${reading.unit || ''}`.trim();
}

function number(value) {
    return value === null || value === undefined ? 'Belum ada data' : new Intl.NumberFormat('id-ID').format(Number(value));
}

function providerStatus(status) { return statusLabel(status); }
</script>

<template>
    <Head title="AI Platform" />
    <PlatformAppLayout
        :operator="operator"
        :navigation="navigation"
        :legacy-panel-url="legacyPanelUrl"
        breadcrumb-group="AI & Konten"
        breadcrumb-page="AI Platform"
    >
        <div class="platform-content platform-ai-page">
            <section class="platform-page-heading platform-ai-heading">
                <div>
                    <p class="platform-eyebrow">AI &amp; Konten</p>
                    <h1>AI Platform</h1>
                    <p>Pantau provider, penggunaan token, pemisahan AI pusat dan mandiri, serta gangguan yang perlu ditindaklanjuti.</p>
                </div>
                <div class="platform-heading-meta"><span class="platform-live-dot"></span><span>Terakhir diperiksa<br><strong>{{ formatDate(checkedAt) }}</strong></span></div>
            </section>

            <section class="platform-ai-summary-grid" aria-label="Ringkasan AI">
                <article v-for="item in cards" :key="item.key" class="platform-ai-summary-card" :class="`is-${item.tone}`">
                    <div class="platform-ai-summary-icon"><PlatformIcon :name="item.icon" /></div>
                    <p>{{ item.label }}</p>
                    <strong>{{ readingValue(item.reading) }}</strong>
                    <small>{{ item.reading?.detail || 'Belum ada detail pemeriksaan.' }}</small>
                </article>
            </section>

            <nav class="platform-view-tabs" role="tablist" aria-label="Bagian AI Platform">
                <button type="button" role="tab" :aria-selected="activeTab === 'providers'" :class="{ 'is-active': activeTab === 'providers' }" @click="activeTab = 'providers'">Provider Pusat <span>{{ providerRows.length }}</span></button>
                <button type="button" role="tab" :aria-selected="activeTab === 'independent'" :class="{ 'is-active': activeTab === 'independent' }" @click="activeTab = 'independent'">AI Mandiri Mitra <span>{{ tenantProviderRows.length }}</span></button>
                <button type="button" role="tab" :aria-selected="activeTab === 'tokens'" :class="{ 'is-active': activeTab === 'tokens' }" @click="activeTab = 'tokens'">Metering Token <span>{{ tokenTenants.length }}</span></button>
            </nav>

            <section v-show="activeTab === 'providers'" class="platform-ai-runtime-panel platform-panel" aria-labelledby="ai-runtime-title">
                <div class="platform-ai-runtime-copy"><p class="platform-eyebrow">Pemisahan sumber AI</p><h2 id="ai-runtime-title">Runtime tetap melewati AiGateway</h2><p>{{ runtime.detail || 'Belum ada data runtime.' }}</p></div>
                <div class="platform-ai-runtime-grid">
                    <div><span>AI pusat</span><strong>{{ runtime.status === 'central' ? 'Aktif sebagai runtime pusat' : 'Belum ada data' }}</strong></div>
                    <div><span>AI mandiri tenant</span><strong>Dikelola terpisah per tenant</strong></div>
                    <div><span>Aturan fallback</span><strong>Mandiri gagal → rekomendasi AI pusat</strong></div>
                </div>
                <a :href="chatUrl" class="platform-ai-chat-link">Buka Live Chat Pusat <span aria-hidden="true">↗</span></a>
            </section>

            <section v-show="activeTab === 'providers'" class="platform-panel platform-ai-section" aria-labelledby="ai-provider-title">
                <div class="platform-panel-header"><div><p class="platform-eyebrow">Provider pusat</p><h2 id="ai-provider-title">Kesehatan penyedia AI</h2><p class="platform-ai-helper">Probe ringan berasal dari scheduler; halaman ini tidak mengirim prompt.</p></div><a class="platform-ai-provider-link" :href="providerConfigUrl">Kelola provider tenant <span aria-hidden="true">↗</span></a></div>
                <div v-if="providerRows.length" class="platform-table-wrap"><table class="platform-table platform-ai-table"><thead><tr><th scope="col">Provider</th><th scope="col">Status</th><th scope="col">Latency</th><th scope="col">Model</th><th scope="col">Circuit</th><th scope="col">Detail</th></tr></thead><tbody><tr v-for="provider in providerRows" :key="provider.name"><td data-label="Provider"><strong>{{ provider.name }}</strong></td><td data-label="Status"><span class="platform-ai-status" :class="statusClass(provider.status)"><i></i>{{ providerStatus(provider.status) }}</span></td><td data-label="Latency">{{ provider.latency_ms !== undefined ? `${provider.latency_ms} ms` : 'Belum ada data' }}</td><td data-label="Model">{{ provider.models_count !== undefined ? number(provider.models_count) : 'Belum ada data' }}</td><td data-label="Circuit">{{ provider.circuit || 'Belum ada data' }}</td><td data-label="Detail">{{ provider.detail || 'Belum ada data' }}</td></tr></tbody></table></div>
                <PlatformState v-else compact variant="empty" title="Belum ada data provider" message="Scheduler belum memiliki sample probe provider AI." />
            </section>

            <section v-show="activeTab === 'independent'" class="platform-panel platform-ai-section" aria-labelledby="ai-tenant-provider-title">
                <div class="platform-panel-header"><div><p class="platform-eyebrow">Provider mandiri</p><h2 id="ai-tenant-provider-title">Health AI mandiri per mitra</h2><p class="platform-ai-helper">Status dibaca dari pemeriksaan terjadwal provider tenant.</p></div></div>
                <div v-if="tenantProviderRows.length" class="platform-table-wrap"><table class="platform-table platform-ai-table"><thead><tr><th scope="col">Mitra</th><th scope="col">Provider</th><th scope="col">Status</th><th scope="col">Model</th><th scope="col">Pemeriksaan</th><th scope="col">Detail</th></tr></thead><tbody><tr v-for="item in tenantProviderRows" :key="`${item.tenant_id || item.tenant_name}-${item.provider}`"><td data-label="Mitra"><strong>{{ item.tenant_name }}</strong></td><td data-label="Provider">{{ item.provider }}</td><td data-label="Status"><span class="platform-ai-status" :class="statusClass(item.status)"><i></i>{{ providerStatus(item.status) }}</span></td><td data-label="Model">{{ item.models_count > 0 ? number(item.models_count) : 'Belum ada data' }}</td><td data-label="Pemeriksaan">{{ item.last_health_at ? formatDate(item.last_health_at) : 'Belum diperiksa' }}</td><td data-label="Detail">{{ item.detail || 'Belum ada data' }}</td></tr></tbody></table></div>
                <PlatformState v-else compact variant="empty" title="Belum ada data provider mandiri" message="Belum ada sample pemeriksaan provider tenant yang tersedia." />
            </section>

            <section v-show="activeTab === 'tokens'" class="platform-panel platform-ai-section" aria-labelledby="ai-tokens-title">
                <div class="platform-panel-header"><div><p class="platform-eyebrow">Metering</p><h2 id="ai-tokens-title">Token AI per mitra</h2><p class="platform-ai-helper">Periode {{ health.tokens_per_tenant?.metadata?.period?.label || 'bulan berjalan' }}. Data tanpa sumber tetap ditandai.</p></div></div>
                <div v-if="tokenTenants.length" class="platform-table-wrap"><table class="platform-table platform-ai-table platform-ai-token-table"><thead><tr><th scope="col">Mitra</th><th scope="col">Status</th><th scope="col">Total token</th><th scope="col">AI pusat</th><th scope="col">AI mandiri</th><th scope="col">Belum terklasifikasi</th><th scope="col">Permintaan</th><th scope="col">Detail</th></tr></thead><tbody><tr v-for="item in tokenTenants" :key="item.tenant_id || item.tenant_name"><td data-label="Mitra"><strong>{{ item.tenant_name }}</strong></td><td data-label="Status"><span class="platform-ai-status" :class="statusClass(item.status)"><i></i>{{ item.status === 'ok' ? 'Terukur' : 'Belum ada data' }}</span></td><td data-label="Total token">{{ number(item.total_tokens) }}</td><td data-label="AI pusat">{{ number(item.central_tokens) }}</td><td data-label="AI mandiri">{{ number(item.independent_tokens) }}</td><td data-label="Belum terklasifikasi">{{ number(item.unclassified_tokens) }}</td><td data-label="Permintaan">{{ number(item.requests) }}</td><td data-label="Detail">{{ item.detail || 'Belum ada data' }}</td></tr></tbody></table></div>
                <PlatformState v-else compact variant="empty" title="Belum ada data penggunaan AI per mitra" message="Belum ada event penggunaan yang dapat dikelompokkan berdasarkan runtime_scope." />
            </section>

            <section class="platform-ai-boundary platform-panel" aria-labelledby="ai-boundary-title"><div class="platform-ai-boundary-icon"><PlatformIcon name="alert" /></div><div><p class="platform-eyebrow">Batas saat ini</p><h2 id="ai-boundary-title">Kondisi AI dibaca tanpa inferensi</h2><ul><li>Probe endpoint hanya memeriksa kesehatan ringan provider melalui gateway.</li><li>Token per mitra dibaca bulanan dari event AI tenant.</li><li>Live Chat Pusat tetap mengikuti provider dan knowledge yang disetujui pada runtime.</li></ul></div></section>
        </div>
    </PlatformAppLayout>
</template>
