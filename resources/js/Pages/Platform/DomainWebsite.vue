<script setup>
import '../../../css/platform-domain.css';
import { computed, ref } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import PlatformAppLayout from '@/Layouts/PlatformAppLayout.vue';
import PlatformIcon from '@/Components/Platform/PlatformIcon.vue';

const props = defineProps({
    operator: { type: Object, required: true },
    navigation: { type: Array, required: true },
    legacyPanelUrl: { type: String, required: true },
    domains: { type: Array, default: () => [] },
    summary: { type: Object, default: () => ({}) },
    filters: { type: Object, default: () => ({}) },
});

const search = ref(props.filters.search || '');
const status = ref(props.filters.status || 'all');
const domainType = ref(props.filters.domainType || 'all');

const summary = computed(() => props.summary || {});
const domains = computed(() => props.domains || []);
const hasFilters = computed(() => search.value !== '' || status.value !== 'all' || domainType.value !== 'all');

const summaryCards = computed(() => [
    { label: 'Seluruh domain', value: summary.value.total ?? 0, note: 'Ledger yang terdaftar', tone: 'green', icon: 'globe' },
    { label: 'Normal', value: summary.value.normal ?? 0, note: 'Pemeriksaan terakhir sehat', tone: 'blue', icon: 'check' },
    { label: 'Perlu ditinjau', value: summary.value.attention ?? 0, note: 'Kendala aktif atau pemantauan', tone: 'gold', icon: 'alert' },
]);

function formatDate(value) {
    if (!value) return 'Belum ada data';
    const date = new Date(value);
    if (Number.isNaN(date.getTime())) return 'Belum ada data';
    return new Intl.DateTimeFormat('id-ID', { day: '2-digit', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' }).format(date);
}

function formatResponse(value) {
    return value === null || value === undefined ? 'Belum ada data' : `${value} ms`;
}

function typeLabel(value) {
    return value === 'subdomain' ? 'Subdomain' : 'Website';
}

function statusClass(value) {
    if (value === 'normal') return 'is-normal';
    if (['monitoring', 'slow'].includes(value)) return 'is-warning';
    if (['dns_mismatch', 'https_expired', 'unavailable'].includes(value)) return 'is-danger';
    return 'is-neutral';
}

function applyFilters() {
    router.get('/platform/domain-website', {
        search: search.value || undefined,
        status: status.value !== 'all' ? status.value : undefined,
        domainType: domainType.value !== 'all' ? domainType.value : undefined,
    }, { preserveScroll: true, preserveState: true, replace: true });
}

function clearFilters() {
    search.value = '';
    status.value = 'all';
    domainType.value = 'all';
    applyFilters();
}
</script>

<template>
    <Head title="Domain & Website" />
    <PlatformAppLayout
        :operator="operator"
        :navigation="navigation"
        :legacy-panel-url="legacyPanelUrl"
        breadcrumb-group="Operasional"
        breadcrumb-page="Domain & Website"
    >
        <div class="platform-content platform-domain-page">
            <section class="platform-page-heading platform-domain-heading">
                <div>
                    <p class="platform-eyebrow">Operasional / domain</p>
                    <h1>Domain &amp; Website</h1>
                    <p>Pantau arah DNS, HTTPS, ketersediaan situs, dan waktu respons dari hasil pemeriksaan terjadwal.</p>
                </div>
                <div class="platform-heading-meta">
                    <span class="platform-live-dot"></span>
                    <span>Pemeriksaan terakhir<br><strong>{{ formatDate(summary.last_checked_at) }}</strong></span>
                </div>
            </section>

            <section class="platform-domain-summary-grid" aria-label="Ringkasan domain">
                <article v-for="item in summaryCards" :key="item.label" class="platform-domain-summary-card" :class="`is-${item.tone}`">
                    <div class="platform-domain-summary-icon"><PlatformIcon :name="item.icon" /></div>
                    <p>{{ item.label }}</p>
                    <strong>{{ item.value }}</strong>
                    <small>{{ item.note }}</small>
                </article>
            </section>

            <section class="platform-panel platform-domain-ledger" aria-labelledby="domain-ledger-title">
                <div class="platform-panel-header platform-domain-toolbar">
                    <div>
                        <p class="platform-eyebrow">Ledger pemeriksaan</p>
                        <h2 id="domain-ledger-title">Kondisi semua domain</h2>
                        <p>Halaman ini hanya membaca hasil scheduler. Membuka halaman tidak menjalankan probe baru.</p>
                    </div>
                    <button v-if="hasFilters" type="button" class="platform-domain-clear" @click="clearFilters">Hapus filter</button>
                </div>
                <div class="platform-domain-filters" role="search" @keyup.enter="applyFilters">
                    <label class="platform-domain-search">
                        <PlatformIcon name="search" />
                        <span class="platform-sr-only">Cari domain atau mitra</span>
                        <input v-model="search" type="search" placeholder="Cari domain atau mitra…" />
                    </label>
                    <label>
                        <span>Status</span>
                        <select v-model="status" @change="applyFilters">
                            <option value="all">Semua status</option>
                            <option value="normal">Normal</option>
                            <option value="monitoring">Dalam pemantauan</option>
                            <option value="slow">Lambat</option>
                            <option value="dns_mismatch">DNS salah arah</option>
                            <option value="https_expired">HTTPS bermasalah</option>
                            <option value="unavailable">Tidak dapat diakses</option>
                        </select>
                    </label>
                    <label>
                        <span>Jenis</span>
                        <select v-model="domainType" @change="applyFilters">
                            <option value="all">Semua jenis</option>
                            <option value="website">Website</option>
                            <option value="subdomain">Subdomain</option>
                        </select>
                    </label>
                    <button type="button" class="platform-domain-apply" @click="applyFilters">Terapkan</button>
                </div>

                <div v-if="domains.length" class="platform-table-wrap platform-domain-table-wrap">
                    <table class="platform-table platform-domain-table">
                        <thead>
                            <tr><th scope="col">Mitra</th><th scope="col">Domain</th><th scope="col">Jenis</th><th scope="col">Kondisi layanan</th><th scope="col">DNS</th><th scope="col">Sertifikat HTTPS</th><th scope="col">Respons</th><th scope="col">Diperiksa</th><th scope="col">Kendala</th></tr>
                        </thead>
                        <tbody>
                            <tr v-for="domain in domains" :key="domain.id">
                                <td data-label="Mitra"><div class="platform-domain-tenant"><span class="platform-avatar platform-avatar--tenant">{{ domain.tenant?.slice(0, 1) || 'P' }}</span><strong>{{ domain.tenant }}</strong></div></td>
                                <td data-label="Domain"><span class="platform-domain-value">{{ domain.domain }}</span><small v-if="domain.fallback_active" class="platform-domain-fallback">Fallback: {{ domain.fallback_domain }}</small></td>
                                <td data-label="Jenis"><span class="platform-domain-type">{{ typeLabel(domain.domain_type) }}</span></td>
                                <td data-label="Kondisi layanan"><span class="platform-domain-status" :class="statusClass(domain.status)"><i></i>{{ domain.status_label }}</span></td>
                                <td data-label="DNS">{{ domain.dns_status }}</td>
                                <td data-label="Sertifikat HTTPS"><strong>{{ domain.https_status }}</strong><small class="platform-domain-subvalue">Berlaku sampai {{ formatDate(domain.https_expires_at) }}</small></td>
                                <td data-label="Respons">{{ formatResponse(domain.response_ms) }}<small v-if="domain.http_status" class="platform-domain-subvalue">HTTP {{ domain.http_status }}</small></td>
                                <td data-label="Diperiksa">{{ formatDate(domain.last_checked_at) }}</td>
                                <td data-label="Kendala"><span v-if="domain.active_issue" class="platform-domain-issue">{{ domain.active_issue }}</span><span v-else class="platform-muted">Tidak ada</span></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <div v-else class="platform-domain-empty">
                    <span class="platform-domain-empty-icon"><PlatformIcon name="globe" /></span>
                    <h3>{{ hasFilters ? 'Tidak ada domain yang sesuai' : 'Belum Ada Data Pemeriksaan Domain' }}</h3>
                    <p>{{ hasFilters ? 'Coba ubah pencarian atau filter untuk melihat data lain.' : 'Scheduler akan mengisi hasil pemeriksaan setiap lima menit.' }}</p>
                    <button v-if="hasFilters" type="button" class="platform-domain-clear" @click="clearFilters">Tampilkan semua domain</button>
                </div>
                <div class="platform-panel-footer"><span>Menampilkan hasil ledger terbaru, maksimal 500 domain.</span><span>Status tanpa sample ditandai <strong>Belum ada data</strong>.</span></div>
            </section>
        </div>
    </PlatformAppLayout>
</template>
