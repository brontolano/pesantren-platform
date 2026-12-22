<script setup>
import { computed, ref } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import PlatformAppLayout from '@/Layouts/PlatformAppLayout.vue';
import PlatformIcon from '@/Components/Platform/PlatformIcon.vue';
import PlatformState from '@/Components/Platform/PlatformState.vue';

const props = defineProps({
    operator: { type: Object, required: true },
    snapshot: { type: Object, required: true },
    navigation: { type: Array, required: true },
    legacyPanelUrl: { type: String, required: true },
});

const requestedSection = typeof window !== 'undefined' ? new URLSearchParams(window.location.search).get('section') : null;
const activeSection = ref(['semua', 'attention'].includes(requestedSection) ? requestedSection : 'semua');

const snapshot = computed(() => props.snapshot || {});
const tenants = computed(() => snapshot.value.tenants || {});
const registration = computed(() => snapshot.value.registration || {});
const mentoring = computed(() => snapshot.value.mentoring || {});
const chat = computed(() => snapshot.value.chat || {});
const tenantsTable = computed(() => snapshot.value.tenants_table || []);
const activeIncidents = computed(() => snapshot.value.active_incidents || []);
const criticalAlerts = computed(() => snapshot.value.critical_alerts || []);
const checks = computed(() => [
    ...(snapshot.value.checks || []),
    ...(snapshot.value.runtime || []),
]);

const displayedTenants = computed(() => {
    if (activeSection.value === 'attention') {
        return tenantsTable.value.filter((tenant) => (tenant.issues || []).length > 0);
    }

    return tenantsTable.value;
});

const attentionCount = computed(() => checks.value.filter((item) => item.status !== 'ok').length);
const totalAttention = computed(() => criticalAlerts.value.length + activeIncidents.value.length);
const checkedAt = computed(() => formatDate(snapshot.value.checked_at));

function formatDate(value) {
    if (!value) return 'Belum tersedia';
    const date = new Date(value);
    if (Number.isNaN(date.getTime())) return 'Belum tersedia';
    return new Intl.DateTimeFormat('id-ID', {
        day: '2-digit', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit',
    }).format(date);
}

function statusLabel(status) {
    return {
        ok: 'Berjalan', warning: 'Perlu ditinjau', stale: 'Tertunda',
        missing: 'Belum aktif', error: 'Gangguan', unknown: 'Belum ada data',
    }[status] || 'Belum diketahui';
}

function statusClass(status) {
    return ['ok', 'warning', 'stale', 'missing', 'error', 'unknown'].includes(status) ? `is-${status}` : 'is-unknown';
}

function issueLabel(issue) {
    return {
        domain: 'Domain & Website', system: 'Tiket Sistem', mentoring: 'Pendampingan',
    }[issue?.category] || issue?.category || 'Kendala';
}

function selectSection(section) {
    activeSection.value = section;
    const url = new URL(window.location.href);
    if (section === 'semua') url.searchParams.delete('section');
    else url.searchParams.set('section', section);
    window.history.replaceState({}, '', url);
}

</script>

<template>
    <Head title="Ruang kendali" />
    <PlatformAppLayout
        :operator="operator"
        :navigation="navigation"
        :legacy-panel-url="legacyPanelUrl"
        :handoff-count="chat.handoff_count ?? 0"
    >
        <div class="platform-content platform-dashboard-content lqd-dashboard-page">
                <section class="lqd-clean-dashboard-head" aria-labelledby="clean-dashboard-title">
                    <div>
                        <span class="lqd-clean-kicker">Workspace pusat</span>
                        <h1 id="clean-dashboard-title">Selamat datang, {{ operator.name?.split(' ')[0] || 'Pengelola' }}</h1>
                        <p>Pantau operasional pesantren dari satu ruang kerja.</p>
                    </div>
                    <div class="lqd-clean-head-actions">
                        <span class="lqd-clean-sync"><i></i> Diperbarui {{ checkedAt }}</span>
                        <Link href="/platform/tenants/create" class="lqd-clean-primary" prefetch="hover"><PlatformIcon name="plus" /> Tambah mitra</Link>
                    </div>
                </section>
                <nav class="lqd-clean-nav" aria-label="Navigasi ruang kerja">
                    <a class="is-active" href="#clean-overview">Overview</a><a href="#mitra">Mitra</a><a href="#layanan">Layanan</a><a href="#aksi">Tugas cepat</a>
                </nav>
                <header class="platform-dashboard-titlebar lqd-dashboard-titlebar">
                    <div class="platform-dashboard-titlecopy">
                        <p>Ruang kerja pusat</p>
                        <h1>Assalamu’alaikum, {{ operator.name?.split(' ')[0] || 'Pengelola' }}.</h1>
                        <span>Pantau mitra, layanan, dan pekerjaan yang memerlukan tindak lanjut.</span>
                    </div>
                    <div class="platform-dashboard-titlemeta">
                        <span class="platform-live-dot" aria-hidden="true"></span>
                        <span>Data diperbarui {{ checkedAt }}</span>
                    </div>
                </header>

                <nav class="platform-dashboard-sections" aria-label="Bagian beranda">
                    <a href="#ringkasan">Ringkasan</a>
                    <a href="#mitra">Mitra</a>
                    <a href="#layanan">Kondisi layanan</a>
                    <a href="#aksi">Pekerjaan cepat</a>
                </nav>

                <section v-if="totalAttention" class="platform-alert-banner" aria-live="polite">
                    <span class="platform-alert-mark">!</span>
                    <div><strong>{{ totalAttention }} perhatian perlu ditinjau</strong><span> Ada gangguan atau peringatan aktif di ruang kerja pusat.</span></div>
                        <Link href="/platform/log-gangguan" prefetch="hover">Buka log gangguan <PlatformIcon name="arrow" /></Link>
                </section>

                <div id="clean-overview" class="lqd-clean-metrics">
                    <Link href="/platform/tenants" class="lqd-clean-metric lqd-clean-metric--primary" prefetch="hover"><span class="lqd-clean-metric-icon"><PlatformIcon name="users" /></span><small>Mitra aktif</small><strong>{{ tenants.enabled ?? '—' }}</strong><em>{{ tenants.total ?? '—' }} total terdaftar</em></Link>
                    <Link href="/platform/platform-institution-leads" class="lqd-clean-metric" prefetch="hover"><span class="lqd-clean-metric-icon"><PlatformIcon name="clipboard" /></span><small>Pendaftaran baru</small><strong>{{ registration.new ?? '—' }}</strong><em>{{ registration.processing ?? 0 }} sedang diproses</em></Link>
                    <Link href="/platform/platform-visit-schedules" class="lqd-clean-metric" prefetch="hover"><span class="lqd-clean-metric-icon"><PlatformIcon name="calendar" /></span><small>Pendampingan</small><strong>{{ mentoring.scheduled ?? '—' }}</strong><em>{{ mentoring.waiting_contact ?? 0 }} menunggu dihubungi</em></Link>
                    <Link href="/platform/central-chat-conversations" class="lqd-clean-metric" prefetch="hover"><span class="lqd-clean-metric-icon"><PlatformIcon name="chat" /></span><small>Antrean petugas</small><strong>{{ chat.handoff_count ?? 0 }}</strong><em>percakapan menunggu respons</em></Link>
                </div>

                <div id="ringkasan" class="platform-dashboard-overview lqd-dashboard-bento">
                    <section class="lqd-dashboard-hero" aria-labelledby="workspace-health-title">
                        <div class="lqd-dashboard-hero-copy">
                            <p class="platform-eyebrow">Pusat operasi pesantren</p>
                            <h2 id="workspace-health-title">Ruang kerja tetap terkendali.</h2>
                            <p>Semua sinyal mitra, pendaftaran, dan layanan dirangkum di satu tempat agar tim dapat bergerak lebih cepat.</p>
                        </div>
                        <div class="lqd-dashboard-hero-status">
                            <span class="lqd-dashboard-status-ring"><strong>{{ totalAttention }}</strong><small>perhatian</small></span>
                            <span><b>{{ totalAttention ? 'Perlu ditinjau' : 'Semua aman' }}</b><small>Diperbarui {{ checkedAt }}</small></span>
                        </div>
                        <Link class="lqd-dashboard-hero-action" href="/platform/log-gangguan" prefetch="hover">Buka pusat gangguan <PlatformIcon name="arrow" /></Link>
                    </section>
                    <section class="platform-stats-grid" aria-label="Ringkasan utama">
                        <Link href="/platform/tenants" class="platform-stat-card platform-stat-card--green" prefetch="hover">
                            <span class="platform-stat-icon"><PlatformIcon name="users" /></span><span class="platform-stat-label">Mitra aktif</span>
                            <strong>{{ tenants.enabled ?? '—' }}</strong><small>{{ tenants.total ?? '—' }} total terdaftar</small>
                        </Link>
                        <Link href="/platform/platform-institution-leads" class="platform-stat-card platform-stat-card--cream" prefetch="hover">
                            <span class="platform-stat-icon"><PlatformIcon name="clipboard" /></span><span class="platform-stat-label">Pendaftaran baru</span>
                            <strong>{{ registration.new ?? '—' }}</strong><small>{{ registration.processing ?? 0 }} sedang diproses</small>
                        </Link>
                        <Link href="/platform/platform-visit-schedules" class="platform-stat-card platform-stat-card--blue" prefetch="hover">
                            <span class="platform-stat-icon"><PlatformIcon name="calendar" /></span><span class="platform-stat-label">Pendampingan</span>
                            <strong>{{ mentoring.scheduled ?? '—' }}</strong><small>{{ mentoring.waiting_contact ?? 0 }} menunggu dihubungi</small>
                        </Link>
                        <Link href="/platform/central-chat-conversations" class="platform-stat-card platform-stat-card--orange" prefetch="hover">
                            <span class="platform-stat-icon"><PlatformIcon name="chat" /></span><span class="platform-stat-label">Antrean petugas</span>
                            <strong>{{ chat.handoff_count ?? 0 }}</strong><small>percakapan menunggu respons</small>
                        </Link>
                    </section>
                </div>

                <section class="platform-scope-strip" aria-label="Tahap aktif">
                    <PlatformIcon name="layers" />
                    <span><strong>Tahap aktif:</strong> Website pusat &amp; Panel Admin Pusat — demo publik ditunda.</span>
                    <Link class="platform-scope-strip-link" href="/platform/katalog-modul" prefetch="hover">Katalog modul <PlatformIcon name="arrow" /></Link>
                </section>

                <section class="platform-content-grid">
                    <div id="mitra" class="platform-panel platform-panel--wide platform-dashboard-tenant-panel">
                        <div class="platform-panel-header">
                            <div><p class="platform-eyebrow">Peta mitra</p><h2>Yang perlu perhatian</h2></div>
                            <div class="platform-segmented" role="tablist" aria-label="Filter mitra">
                                <button id="platform-tenants-tab" type="button" role="tab" aria-controls="platform-tenant-list" :aria-selected="activeSection === 'semua'" :class="{ 'is-active': activeSection === 'semua' }" @click="selectSection('semua')">Semua mitra</button>
                                <button id="platform-attention-tab" type="button" role="tab" aria-controls="platform-tenant-list" :aria-selected="activeSection === 'attention'" :class="{ 'is-active': activeSection === 'attention' }" @click="selectSection('attention')">Perlu perhatian</button>
                            </div>
                        </div>
                        <div id="platform-tenant-list" class="platform-table-wrap platform-dashboard-tenant-table-wrap" role="tabpanel" :aria-labelledby="activeSection === 'semua' ? 'platform-tenants-tab' : 'platform-attention-tab'">
                            <table class="platform-table platform-dashboard-tenant-table">
                                <colgroup>
                                    <col class="platform-dashboard-tenant-col-name" />
                                    <col class="platform-dashboard-tenant-col-status" />
                                    <col class="platform-dashboard-tenant-col-domain" />
                                    <col class="platform-dashboard-tenant-col-issues" />
                                    <col class="platform-dashboard-tenant-col-visit" />
                                    <col class="platform-dashboard-tenant-col-action" />
                                </colgroup>
                                <thead><tr><th scope="col">Mitra</th><th scope="col">Status</th><th scope="col">Domain</th><th scope="col">Kendala aktif</th><th scope="col">Kunjungan berikutnya</th><th scope="col"><span class="platform-sr-only">Aksi</span></th></tr></thead>
                                <tbody>
                                    <tr v-for="tenant in displayedTenants.slice(0, 8)" :key="tenant.id">
                                        <td data-label="Mitra"><div class="platform-tenant-name"><span class="platform-avatar platform-avatar--tenant">{{ tenant.name?.slice(0, 1) }}</span><strong>{{ tenant.name }}</strong></div></td>
                                        <td data-label="Status"><span class="platform-status" :class="tenant.status === 'active' ? 'is-ok' : 'is-neutral'"><i></i>{{ tenant.status_label }}</span></td>
                                        <td data-label="Domain"><span class="platform-domain">{{ tenant.primary_domain || 'Belum ada domain' }}</span></td>
                                        <td data-label="Kendala"><span v-if="tenant.issues?.length" class="platform-issue-summary"><strong>{{ tenant.issues.length }} kendala</strong><small>{{ issueLabel(tenant.issues[0]) }}</small></span><span v-else class="platform-muted">Tidak ada</span></td>
                                        <td data-label="Kunjungan"><span v-if="tenant.next_visit">{{ formatDate(tenant.next_visit.scheduled_at) }}</span><span v-else class="platform-muted">Belum dijadwalkan</span></td>
                                        <td data-label="Aksi"><Link :href="`/platform/tenants/${tenant.id}`" class="platform-row-action" :aria-label="`Buka ${tenant.name}`" prefetch="hover"><PlatformIcon name="arrow" /></Link></td>
                                    </tr>
                                    <tr v-if="!displayedTenants.length"><td colspan="6"><PlatformState compact :variant="activeSection === 'attention' && tenantsTable.length ? 'no-results' : 'empty'" :title="activeSection === 'attention' && tenantsTable.length ? 'Tidak ada mitra yang perlu perhatian' : 'Belum ada mitra untuk ditampilkan'" :message="activeSection === 'attention' && tenantsTable.length ? 'Semua mitra tercatat tanpa kendala aktif pada snapshot ini.' : 'Mitra akan muncul setelah terdaftar di platform.'"><template #action><button v-if="activeSection === 'attention' && tenantsTable.length" type="button" class="platform-row-action" @click="selectSection('semua')">Tampilkan semua mitra</button></template></PlatformState></td></tr>
                                </tbody>
                            </table>
                        </div>
                        <div class="platform-panel-footer"><Link href="/platform/tenants" prefetch="hover">Lihat seluruh mitra <span>→</span></Link><span>{{ tenants.total ?? 0 }} mitra terdaftar</span></div>
                    </div>

                    <div id="layanan" class="platform-panel platform-panel--health">
                        <div class="platform-panel-header"><div><p class="platform-eyebrow">Kondisi layanan</p><h2>Semua sistem</h2></div><span class="platform-health-ring" :class="{ 'has-attention': attentionCount }">{{ attentionCount ? attentionCount : '✓' }}</span></div>
                        <div class="platform-health-list">
                            <div v-for="check in checks.slice(0, 7)" :key="check.label" class="platform-health-row">
                                <span class="platform-health-indicator" :class="statusClass(check.status)" aria-hidden="true"></span>
                                <div class="platform-health-copy">
                                    <div class="platform-health-heading"><strong>{{ check.label }}</strong><em :class="statusClass(check.status)">{{ statusLabel(check.status) }}</em></div>
                                    <small class="platform-health-detail">{{ check.detail }}</small>
                                    <small v-if="check.source" class="platform-health-source">Sumber: {{ check.source }} · {{ formatDate(check.measured_at) }}</small>
                                </div>
                                <a v-if="check.action_url" class="platform-health-action" :href="check.action_url" :aria-label="`Tindak lanjut: ${check.label}`">Tindak lanjut <PlatformIcon name="arrow" /></a>
                            </div>
                            <PlatformState v-if="!checks.length" compact variant="empty" title="Pemeriksaan belum tersedia" message="Sumber pemeriksaan operasional belum mengirimkan data." />
                        </div>
                        <Link href="/platform/server" class="platform-panel-link" prefetch="hover">Buka pusat server <span>→</span></Link>
                    </div>
                </section>

                <section id="aksi" class="platform-bottom-grid platform-bottom-grid--single">
                    <div class="platform-panel platform-panel--compact">
                        <div class="platform-panel-header"><div><p class="platform-eyebrow">Pekerjaan cepat</p><h2>Lanjutkan dari sini</h2></div></div>
                        <div class="platform-quick-links platform-quick-links--row"><Link href="/platform/tenants/create" prefetch="hover"><span><PlatformIcon name="plus" /></span>Tambah mitra</Link><Link href="/platform/platform-institution-leads" prefetch="hover"><span><PlatformIcon name="clipboard" /></span>Tinjau pendaftaran</Link><Link href="/platform/central-articles" prefetch="hover"><span><PlatformIcon name="book" /></span>Kelola Blog Pusat</Link><Link href="/platform/platform-broadcasts" prefetch="hover"><span><PlatformIcon name="bell" /></span>Kirim broadcast</Link></div>
                    </div>
                </section>
        </div>
    </PlatformAppLayout>
</template>
