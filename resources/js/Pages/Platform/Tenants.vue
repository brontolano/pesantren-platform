<script setup>
import '../../../css/platform-tenants.css';
import { computed, ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import PlatformAppLayout from '@/Layouts/PlatformAppLayout.vue';
import PlatformIcon from '@/Components/Platform/PlatformIcon.vue';
import PlatformState from '@/Components/Platform/PlatformState.vue';
import { usePlatformUrlFilterSync } from '@/Shared/usePlatformUrlFilterSync';

const props = defineProps({
    operator: { type: Object, required: true },
    navigation: { type: Array, required: true },
    legacyPanelUrl: { type: String, required: true },
    filters: { type: Object, required: true },
    summary: { type: Object, required: true },
    tenants: { type: Object, required: true },
    actions: { type: Object, required: true },
});

const searchTerm = ref(props.filters.q || '');
usePlatformUrlFilterSync(() => { searchTerm.value = props.filters.q || ''; });
const isLoading = ref(false);
const loadError = ref(false);
const activeStatus = computed(() => props.filters.status || 'all');
const activeIssue = computed(() => props.filters.issue || 'all');
const rows = computed(() => props.tenants?.data || []);
const hasFilter = computed(() => Boolean(props.filters.q) || activeStatus.value !== 'all' || activeIssue.value !== 'all');

const tabs = [
    { key: 'all', label: 'Semua', count: 'all' },
    { key: 'active', label: 'Aktif', count: 'active' },
    { key: 'registered', label: 'Terdaftar', count: 'registered' },
    { key: 'suspended', label: 'Ditangguhkan', count: 'suspended' },
    { key: 'inactive', label: 'Nonaktif', count: 'inactive' },
];

function go(status = activeStatus.value, issue = activeIssue.value, q = searchTerm.value) {
    isLoading.value = true;
    loadError.value = false;
    router.get('/platform/tenants', {
        status: status === 'all' ? undefined : status,
        issue: issue === 'all' ? undefined : issue,
        q: q.trim() || undefined,
    }, { preserveState: true, preserveScroll: true, replace: true, onError: () => { loadError.value = true; }, onFinish: () => { isLoading.value = false; } });
}

function clearFilters() { searchTerm.value = ''; go('all', 'all', ''); }
function formatDate(value) {
    if (!value) return 'Belum ada jadwal';
    const date = new Date(value);
    return Number.isNaN(date.getTime()) ? 'Belum ada jadwal' : new Intl.DateTimeFormat('id-ID', { day: 'numeric', month: 'short', year: 'numeric' }).format(date);
}
function statusClass(status) { return `is-${status || 'unknown'}`; }
function impactLabel(impact) { return { critical: 'Kritis', high: 'Tinggi', medium: 'Sedang', low: 'Rendah', none: 'Tidak ada' }[impact] || 'Belum ada data'; }
function handleStatusTabKey(event, index) {
    if (!['ArrowRight', 'ArrowLeft', 'Home', 'End'].includes(event.key)) return;
    event.preventDefault();
    const next = event.key === 'Home' ? 0 : event.key === 'End' ? tabs.length - 1 : (index + (event.key === 'ArrowRight' ? 1 : -1) + tabs.length) % tabs.length;
    go(tabs[next].key, activeIssue.value);
    requestAnimationFrame(() => document.getElementById(`tenant-status-tab-${tabs[next].key}`)?.focus());
}
</script>

<template>
    <Head title="Mitra" />
    <PlatformAppLayout :operator="operator" :navigation="navigation" :legacy-panel-url="legacyPanelUrl" breadcrumb-group="Mitra & Onboarding" breadcrumb-page="Mitra">
        <div class="platform-content platform-tenants-page">
            <section class="platform-page-heading platform-tenants-heading">
                <div><p class="platform-eyebrow">Mitra &amp; Onboarding</p><h1>Mitra</h1><p>Jaga konteks setiap lembaga: status, domain, kendala aktif, dan langkah pendampingan berikutnya.</p></div>
                <div class="platform-tenants-heading-actions">
                    <Link href="/platform/tenants/create" class="platform-tenants-primary-action" prefetch="hover"><PlatformIcon name="plus" />Tambah mitra</Link>
                </div>
            </section>

            <section class="platform-tenants-stats" aria-label="Ringkasan mitra">
                <button type="button" class="platform-tenants-stat is-total is-interactive" :class="{ 'is-selected': activeStatus === 'all' && activeIssue === 'all' }" @click="go('all', 'all')"><span class="platform-tenants-stat-icon"><PlatformIcon name="users" /></span><span><small>Semua mitra</small><strong>{{ summary.all }}</strong></span></button>
                <button type="button" class="platform-tenants-stat is-active is-interactive" :class="{ 'is-selected': activeStatus === 'active' }" @click="go('active', 'all')"><span class="platform-tenants-stat-icon"><PlatformIcon name="check" /></span><span><small>Aktif</small><strong>{{ summary.active }}</strong></span></button>
                <button type="button" class="platform-tenants-stat is-attention is-interactive" :class="{ 'is-selected': activeIssue === 'active' }" @click="go('all', 'active')"><span class="platform-tenants-stat-icon"><PlatformIcon name="alert" /></span><span><small>Dengan kendala</small><strong>{{ summary.with_issues }}</strong></span></button>
                <button type="button" class="platform-tenants-stat is-registered is-interactive" :class="{ 'is-selected': activeStatus === 'registered' }" @click="go('registered', 'all')"><span class="platform-tenants-stat-icon"><PlatformIcon name="clipboard" /></span><span><small>Menunggu aktivasi</small><strong>{{ summary.registered }}</strong></span></button>
            </section>

            <section class="platform-panel platform-tenants-panel" aria-labelledby="tenants-list-title">
                <div class="platform-panel-header platform-tenants-panel-header">
                    <div><p class="platform-eyebrow">Registry pusat</p><h2 id="tenants-list-title">Daftar mitra</h2><p>Kendala selesai hanya muncul pada riwayat detail, bukan di antrean aktif.</p></div>
                    <form class="platform-tenants-search" role="search" @submit.prevent="go()"><PlatformIcon name="search" /><label class="platform-sr-only" for="tenant-search">Cari mitra</label><input id="tenant-search" v-model="searchTerm" type="search" placeholder="Cari nama, ID, atau domain" autocomplete="off" /><button v-if="searchTerm" type="button" aria-label="Hapus pencarian" @click="clearFilters">×</button></form>
                </div>
                <div class="platform-tenants-toolbar">
                    <div class="platform-tenants-tabs" role="tablist" aria-label="Filter status mitra"><button v-for="(tab, index) in tabs" :id="`tenant-status-tab-${tab.key}`" :key="tab.key" type="button" role="tab" :aria-selected="activeStatus === tab.key" :tabindex="activeStatus === tab.key ? 0 : -1" :class="{ 'is-active': activeStatus === tab.key }" @click="go(tab.key, activeIssue)" @keydown="handleStatusTabKey($event, index)">{{ tab.label }} <span>{{ summary[tab.count] }}</span></button></div>
                    <div class="platform-tenants-issue-filter"><button type="button" :class="{ 'is-active': activeIssue === 'all' }" @click="go(activeStatus, 'all')">Semua kendala</button><button type="button" :class="{ 'is-active': activeIssue === 'active' }" @click="go(activeStatus, 'active')">Ada kendala</button><span v-if="isLoading" role="status">Memuat…</span></div>
                </div>

                <div v-if="loadError" class="platform-tenants-load-error" role="alert">
                    <strong>Daftar mitra gagal dimuat.</strong>
                    <span>Periksa koneksi atau coba lagi. Data dan filter sebelumnya tetap dipertahankan.</span>
                    <button type="button" @click="go()">Coba lagi</button>
                </div>

                <div v-if="rows.length" class="platform-tenants-table-wrap"><table class="platform-tenants-table"><thead><tr><th scope="col">Mitra</th><th scope="col">Status</th><th scope="col">Domain</th><th scope="col">Kendala aktif</th><th scope="col">Kunjungan terdekat</th><th scope="col"><span class="platform-sr-only">Aksi</span></th></tr></thead><tbody><tr v-for="tenant in rows" :key="tenant.id"><td data-label="Mitra"><Link class="platform-tenant-primary" :href="`${actions.detail_base}/${tenant.id}`" prefetch="hover"><span class="platform-tenant-monogram">{{ (tenant.public_name || tenant.name)?.slice(0, 1) || 'M' }}</span><span><strong>{{ tenant.public_name || tenant.name }}</strong><small v-if="tenant.public_name && tenant.public_name !== tenant.name">Resmi: {{ tenant.name }}</small><small>{{ tenant.id }}</small></span></Link></td><td data-label="Status"><span class="platform-tenant-status" :class="statusClass(tenant.status)"><i></i>{{ tenant.status_label }}</span></td><td data-label="Domain"><span class="platform-tenant-domain">{{ tenant.domain || 'Belum ada domain' }}</span><small v-if="tenant.domains?.length > 1" class="platform-tenant-domain-more">+{{ tenant.domains.length - 1 }} tujuan lain</small></td><td data-label="Kendala"><span v-if="tenant.issue_count" class="platform-tenant-issue"><b :class="`is-${tenant.highest_impact}`">{{ impactLabel(tenant.highest_impact) }}</b><span>{{ tenant.issue_count }} kendala</span></span><span v-else class="platform-tenant-no-issue"><PlatformIcon name="check" /> Tidak ada kendala aktif</span></td><td data-label="Kunjungan"><span v-if="tenant.next_visit" class="platform-tenant-visit"><strong>{{ formatDate(tenant.next_visit.scheduled_at) }}</strong><small>{{ tenant.next_visit.type || 'Pendampingan' }}</small></span><span v-else class="platform-tenant-muted">Belum ada jadwal</span></td><td data-label="Aksi"><Link class="platform-tenant-detail-action" :href="`${actions.detail_base}/${tenant.id}`" prefetch="hover">Detail <PlatformIcon name="arrow" /></Link></td></tr></tbody></table></div>
                <PlatformState v-else :variant="hasFilter ? 'no-results' : 'empty'" :title="hasFilter ? 'Mitra tidak ditemukan' : 'Belum ada mitra'" :message="hasFilter ? 'Coba ubah pencarian atau filter status.' : 'Mitra yang sudah terdaftar akan tampil di sini.'"><template #action><button v-if="hasFilter" type="button" class="platform-tenants-secondary-action" @click="clearFilters">Hapus filter</button></template></PlatformState>
                <div v-if="tenants?.last_page > 1" class="platform-tenants-pagination"><span>Halaman {{ tenants.current_page }} dari {{ tenants.last_page }}</span><div><Link v-if="tenants.prev_page_url" :href="tenants.prev_page_url" prefetch="hover">Sebelumnya</Link><Link v-if="tenants.next_page_url" :href="tenants.next_page_url" prefetch="hover">Berikutnya</Link></div></div>
            </section>
        </div>
    </PlatformAppLayout>
</template>
