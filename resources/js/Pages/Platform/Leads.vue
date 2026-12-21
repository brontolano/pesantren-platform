<script setup>
import '../../../css/platform-leads.css';
import { computed, ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import PlatformAppLayout from '@/Layouts/PlatformAppLayout.vue';
import PlatformIcon from '@/Components/Platform/PlatformIcon.vue';
import PlatformState from '@/Components/Platform/PlatformState.vue';
import { usePlatformUrlFilterSync } from '@/Shared/usePlatformUrlFilterSync';

const props = defineProps({ operator: Object, navigation: Array, legacyPanelUrl: String, filters: Object, summary: Object, leads: Object, actions: Object });
const searchTerm = ref(props.filters.q || '');
usePlatformUrlFilterSync(() => { searchTerm.value = props.filters.q || ''; });
const activeStatus = computed(() => props.filters.status || 'all');
const hasFilters = computed(() => activeStatus.value !== 'all' || searchTerm.value.trim() !== '');
const emptyTitle = computed(() => hasFilters.value ? 'Pengajuan tidak ditemukan' : 'Belum ada pengajuan');
const emptyDescription = computed(() => hasFilters.value
    ? 'Ubah kata kunci atau pilih status lain untuk melihat antrean.'
    : 'Pengajuan lembaga yang masuk akan muncul di antrean ini.');
const loading = ref(false);
const requestError = ref(false);
const rows = computed(() => props.leads?.data || []);
const tabs = [{ key: 'all', label: 'Semua', count: 'all' }, { key: 'new', label: 'Baru', count: 'new' }, { key: 'processing', label: 'Diproses', count: 'processing' }, { key: 'accepted', label: 'Diterima', count: 'accepted' }, { key: 'rejected', label: 'Ditolak', count: 'rejected' }];
function go(status = activeStatus.value, q = searchTerm.value) { loading.value = true; requestError.value = false; router.get('/platform/platform-institution-leads', { status: status === 'all' ? undefined : status, q: q.trim() || undefined }, { preserveState: true, preserveScroll: true, replace: true, onError: () => { requestError.value = true; }, onFinish: () => { loading.value = false; } }); }
function clear() { searchTerm.value = ''; go('all', ''); }
function formatDate(value) { if (!value) return 'Belum ada data'; const date = new Date(value); return Number.isNaN(date.getTime()) ? 'Belum ada data' : new Intl.DateTimeFormat('id-ID', { day: 'numeric', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' }).format(date); }
function statusClass(value) { return `is-${value || 'unknown'}`; }
</script>

<template>
    <Head title="Pendaftaran" />
    <PlatformAppLayout :operator="operator" :navigation="navigation" :legacy-panel-url="legacyPanelUrl" breadcrumb-group="Mitra & Onboarding" breadcrumb-page="Pendaftaran">
        <div class="platform-content platform-leads-page">
            <section class="platform-page-heading platform-leads-heading"><div><p class="platform-eyebrow">Mitra &amp; Onboarding</p><h1>Pendaftaran</h1><p>Periksa kesiapan lembaga dengan urutan yang jelas: baru masuk, sedang ditangani, lalu aktivasi.</p></div><div class="platform-leads-heading-note"><PlatformIcon name="clipboard" /><span>Membuka detail tidak mengubah status</span></div></section>
            <section class="platform-leads-stats" aria-label="Ringkasan pendaftaran"><button type="button" class="platform-leads-stat is-interactive" :class="{ 'is-selected': activeStatus === 'all' }" @click="go('all')"><span class="platform-leads-stat-icon is-blue"><PlatformIcon name="clipboard" /></span><span><small>Semua pengajuan</small><strong>{{ summary.all }}</strong></span></button><button type="button" class="platform-leads-stat is-interactive" :class="{ 'is-selected': activeStatus === 'new' }" @click="go('new')"><span class="platform-leads-stat-icon is-new"><PlatformIcon name="sparkles" /></span><span><small>Baru</small><strong>{{ summary.new }}</strong></span></button><button type="button" class="platform-leads-stat is-interactive" :class="{ 'is-selected': activeStatus === 'processing' }" @click="go('processing')"><span class="platform-leads-stat-icon is-processing"><PlatformIcon name="clock" /></span><span><small>Diproses</small><strong>{{ summary.processing }}</strong></span></button><button type="button" class="platform-leads-stat is-interactive" :class="{ 'is-selected': activeStatus === 'accepted' }" @click="go('accepted')"><span class="platform-leads-stat-icon is-accepted"><PlatformIcon name="check" /></span><span><small>Diterima</small><strong>{{ summary.accepted }}</strong></span></button></section>
            <section class="platform-panel platform-leads-panel"><div class="platform-panel-header platform-leads-panel-header"><div><p class="platform-eyebrow">Antrean pemeriksaan</p><h2>Pengajuan lembaga</h2><p>Label Pengajuan Ulang menghubungkan data dengan riwayat penolakan sebelumnya.</p></div><form class="platform-leads-search" role="search" @submit.prevent="go()"><PlatformIcon name="search" /><label class="platform-sr-only" for="lead-search">Cari pengajuan</label><input id="lead-search" v-model="searchTerm" type="search" placeholder="Cari lembaga, kontak, email, atau WhatsApp" /><button v-if="searchTerm" type="button" aria-label="Hapus pencarian" @click="clear">×</button></form></div><div class="platform-leads-toolbar"><div class="platform-leads-tabs" role="group" aria-label="Filter status pendaftaran"><button v-for="tab in tabs" :key="tab.key" type="button" :aria-pressed="activeStatus === tab.key" :class="{ 'is-active': activeStatus === tab.key }" @click="go(tab.key)">{{ tab.label }} <span>{{ summary[tab.count] }}</span></button></div><span v-if="loading" class="platform-leads-loading" role="status">Memuat…</span></div>
                <PlatformState v-if="requestError" variant="error" title="Pendaftaran gagal dimuat" message="Periksa koneksi lalu coba lagi. Data pendaftaran tidak berubah."><template #action><button type="button" class="platform-leads-secondary-action" @click="go()">Coba lagi</button></template></PlatformState>
                <div v-else-if="rows.length" class="platform-leads-table-wrap"><table class="platform-leads-table"><thead><tr><th scope="col">Lembaga</th><th scope="col">Kontak</th><th scope="col">Lokasi</th><th scope="col">Status</th><th scope="col">Diajukan</th><th scope="col"><span class="platform-sr-only">Aksi</span></th></tr></thead><tbody><tr v-for="lead in rows" :key="lead.id"><td data-label="Lembaga"><Link class="platform-lead-primary" :href="lead.detail_url" prefetch="hover"><span class="platform-lead-monogram">{{ lead.organization?.slice(0, 1) || 'L' }}</span><span><strong>{{ lead.organization }}</strong><small>{{ lead.reference }}<b v-if="lead.is_resubmission">Pengajuan Ulang</b></small></span></Link></td><td data-label="Kontak"><span class="platform-lead-contact"><strong>{{ lead.contact_name || 'Belum ada kontak' }}</strong><small>{{ lead.email || lead.whatsapp || 'Belum ada kanal' }}</small></span></td><td data-label="Lokasi">{{ lead.location || 'Belum ada data' }}</td><td data-label="Status"><span class="platform-lead-status" :class="statusClass(lead.status)"><i></i>{{ lead.status_label }}</span><small v-if="lead.processed_by" class="platform-lead-processor">{{ lead.processed_by }}</small></td><td data-label="Diajukan">{{ formatDate(lead.created_at) }}</td><td data-label="Aksi"><Link class="platform-lead-detail-action" :href="lead.detail_url" prefetch="hover">Buka detail <PlatformIcon name="arrow" /></Link></td></tr></tbody></table></div>
                <PlatformState v-else :variant="hasFilters ? 'no-results' : 'empty'" :title="emptyTitle" :message="emptyDescription"><template #action><button v-if="hasFilters" type="button" class="platform-leads-secondary-action" @click="clear">Hapus filter</button></template></PlatformState>
                <div v-if="!requestError && leads?.last_page > 1" class="platform-leads-pagination"><span>Halaman {{ leads.current_page }} dari {{ leads.last_page }}</span><div><Link v-if="leads.prev_page_url" :href="leads.prev_page_url" prefetch="hover">Sebelumnya</Link><Link v-if="leads.next_page_url" :href="leads.next_page_url" prefetch="hover">Berikutnya</Link></div></div>
            </section>
        </div>
    </PlatformAppLayout>
</template>
