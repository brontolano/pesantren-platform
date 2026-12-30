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
const support = computed(() => snapshot.value.support || {});
const focusItems = computed(() => [
    {
        label: 'Pendaftaran baru', action: 'Buka antrean', href: '/platform/platform-institution-leads',
        count: available('registration') ? registration.value.new : null,
    },
    {
        label: 'Tiket yang perlu ditindaklanjuti', action: 'Lihat tiket', href: '/platform/support-desk',
        count: support.value.available ? support.value.open : null,
    },
    {
        label: 'Pendampingan menunggu kontak', action: 'Atur jadwal', href: '/platform/platform-visit-schedules',
        count: available('mentoring') ? mentoring.value.waiting_contact : null,
    },
    {
        label: 'Gangguan aktif', action: 'Buka log gangguan', href: '/platform/log-gangguan',
        count: available('incidents') ? activeIncidents.value.length : null,
    },
]);

const applications = [
    { title: 'Mitra', detail: 'Data dan status lembaga', icon: 'users', href: '/platform/tenants' },
    { title: 'Customer Service', detail: 'Percakapan dengan mitra', icon: 'chat', href: '/platform/central-chat-conversations' },
    { title: 'Blog Pusat', detail: 'Kelola artikel website', icon: 'book', href: '/platform/central-articles' },
    { title: 'Broadcast', detail: 'Kirim pengumuman', icon: 'bell', href: '/platform/platform-broadcasts' },
];

const recentEvents = computed(() => [
    ...activeIncidents.value.map(item => ({
        key: 'incident-' + item.id, label: item.service_scope + ' terganggu', time: item.started_at,
    })),
    ...(snapshot.value.recovered_incidents || []).map(item => ({
        key: 'resolved-' + item.id, label: 'Layanan kembali normal', time: item.resolved_at,
    })),
    ...criticalAlerts.value.map(item => ({
        key: 'alert-' + item.id, label: item.title, time: item.created_at,
    })),
].filter(event => event.time).sort((a, b) => Date.parse(b.time) - Date.parse(a.time)).slice(0, 3));

function available(source) {
    return snapshot.value.data_status?.[source]?.status === 'ok';
}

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

function handleSectionKey(event) {
    if (!['ArrowRight', 'ArrowLeft', 'Home', 'End'].includes(event.key)) return;
    event.preventDefault();
    const sections = ['semua', 'attention'];
    const current = sections.indexOf(activeSection.value);
    const next = event.key === 'Home' ? 0 : event.key === 'End' ? sections.length - 1 : (current + (event.key === 'ArrowRight' ? 1 : -1) + sections.length) % sections.length;
    selectSection(sections[next]);
    requestAnimationFrame(() => document.getElementById(`platform-${sections[next] === 'semua' ? 'tenants' : 'attention'}-tab`)?.focus());
}

</script>

<template>
    <Head title="Ruang kendali" />
    <PlatformAppLayout
        :operator="operator"
        :navigation="navigation"
        :legacy-panel-url="legacyPanelUrl"
        :handoff-count="chat.handoff_count ?? 0"
        breadcrumb-group="Panel SaaS"
        breadcrumb-page="Tim Pusat"
    >
        <div class="platform-content platform-dashboard-content dashboard-content">
                <header class="dashboard-heading" id="clean-overview">
                    <div>
                        <p class="dashboard-eyebrow">Overview tim pusat</p>
                        <h1>Semua aplikasi dalam satu kendali.</h1>
                        <p>Pantau layanan platform, aktivitas lembaga, dan pekerjaan tim pusat.</p>
                    </div>
                    <Link href="/platform/tenants/create" class="dashboard-primary">
                        <PlatformIcon name="plus" /> Tambah mitra
                    </Link>
                </header>

                <section class="wire-stats" aria-label="Ringkasan operasional">
                    <Link href="/platform/tenants">
                        <small>Lembaga aktif</small>
                        <strong>{{ tenants.enabled ?? '—' }}</strong>
                        <em>{{ tenants.total ?? '—' }} mitra terdaftar</em>
                    </Link>
                    <Link href="/platform/server">
                        <small>Pengguna aktif</small>
                        <strong>{{ snapshot.server_health?.online_accounts_5min?.value ?? '—' }}</strong>
                        <em>Dalam 5 menit terakhir</em>
                    </Link>
                    <Link href="/platform/platform-visit-schedules">
                        <small>Pendampingan</small>
                        <strong>{{ available('mentoring') ? mentoring.scheduled : '—' }}</strong>
                        <em>Kunjungan terjadwal</em>
                    </Link>
                    <Link href="/platform/central-chat-conversations">
                        <small>Antrean petugas</small>
                        <strong>{{ chat.handoff_count ?? '—' }}</strong>
                        <em>Percakapan menunggu respons</em>
                    </Link>
                </section>

                <section class="dashboard-panel focus-panel" aria-labelledby="focus-title">
                    <div class="panel-heading">
                        <div>
                            <p class="dashboard-eyebrow">Fokus hari ini</p>
                            <h2 id="focus-title">Perhatian yang membutuhkan tindakan</h2>
                            <p>Mulai dari pekerjaan dengan dampak paling dekat ke mitra.</p>
                        </div>
                        <small>Diperbarui {{ checkedAt }}</small>
                    </div>
                    <div class="focus-grid">
                        <Link v-for="item in focusItems" :key="item.href" :href="item.href">
                            <strong v-if="item.count != null">{{ item.count }}</strong>
                            <small v-else>Data belum tersedia</small>
                            <span>{{ item.label }}</span>
                            <b>{{ item.action }} <PlatformIcon name="arrow" /></b>
                        </Link>
                    </div>
                    <Link v-if="support.available && support.urgent" class="urgent-link" href="/platform/support-desk">
                        {{ support.urgent }} tiket prioritas tinggi perlu segera ditinjau
                    </Link>
                </section>

                <div class="wire-main-grid">
                    <section id="aksi" class="dashboard-panel">
                        <div class="panel-heading">
                            <h2>Aplikasi terintegrasi</h2>
                            <Link href="/platform/katalog-modul">Katalog modul <PlatformIcon name="arrow" /></Link>
                        </div>
                        <div class="wire-app-list">
                            <Link v-for="app in applications" :key="app.href" :href="app.href">
                                <span><PlatformIcon :name="app.icon" /></span>
                                <div><strong>{{ app.title }}</strong><small>{{ app.detail }}</small></div>
                            </Link>
                        </div>
                    </section>
                    <section class="dashboard-panel">
                        <div class="panel-heading"><h2>Aktivitas terbaru</h2></div>
                        <ul v-if="recentEvents.length" class="wire-activity">
                            <li v-for="event in recentEvents" :key="event.key">
                                <strong>{{ event.label }}</strong>
                                <time :datetime="event.time">{{ formatDate(event.time) }}</time>
                            </li>
                        </ul>
                        <p v-else>{{ available('incidents') && available('critical_alerts')
                            ? 'Belum ada gangguan atau peringatan.' : 'Riwayat layanan belum tersedia.' }}</p>
                    </section>
                </div>

                <section class="platform-content-grid">
                    <div id="mitra" class="platform-panel platform-panel--wide platform-dashboard-tenant-panel">
                        <div class="platform-panel-header">
                            <div><p class="platform-eyebrow">Peta mitra</p><h2>Yang perlu perhatian</h2></div>
                            <div class="platform-segmented" role="tablist" aria-label="Filter mitra">
                                <button id="platform-tenants-tab" type="button" role="tab" aria-controls="platform-tenant-list" :aria-selected="activeSection === 'semua'" :tabindex="activeSection === 'semua' ? 0 : -1" :class="{ 'is-active': activeSection === 'semua' }" @click="selectSection('semua')" @keydown="handleSectionKey">Semua mitra</button>
                                <button id="platform-attention-tab" type="button" role="tab" aria-controls="platform-tenant-list" :aria-selected="activeSection === 'attention'" :tabindex="activeSection === 'attention' ? 0 : -1" :class="{ 'is-active': activeSection === 'attention' }" @click="selectSection('attention')" @keydown="handleSectionKey">Perlu perhatian</button>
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
                                        <td data-label="Status"><span class="platform-status" :class="tenant.status === 'active' ? 'is-active' : 'is-inactive'"><i aria-hidden="true"></i>{{ tenant.status_label || (tenant.status === 'active' ? 'Aktif' : 'Nonaktif') }}</span></td>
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
        </div>
    </PlatformAppLayout>
</template>

<style scoped>
.platform-content.dashboard-content {
    width: 100%;
    max-width: 1320px;
    margin: 0 auto;
    padding: 32px 40px 64px;
    color: #17252e;
}
.dashboard-heading, .panel-heading {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
    flex-wrap: wrap;
}
.dashboard-heading h1 {
    margin: 0 0 8px;
    font-size: clamp(26px, 2.5vw, 32px);
    letter-spacing: -.045em;
    line-height: 1.2;
}
.dashboard-heading p, .dashboard-panel p { margin: 0; color: #586973; font-size: 14px; }
.dashboard-content .dashboard-eyebrow {
    margin-bottom: 8px;
    color: #08724f;
    font-size: 11px;
    font-weight: 800;
    letter-spacing: .12em;
    text-transform: uppercase;
}
.dashboard-primary, .panel-heading a, .focus-grid b {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    color: #08724f;
    font-size: 13px;
    font-weight: 700;
    text-decoration: none;
}
.dashboard-heading .dashboard-primary {
    min-height: 42px;
    padding: 0 17px;
    border-radius: 9px;
    background: #075e54;
    color: #fff;
}
.dashboard-primary:hover { background: #07483f; }
.wire-stats, .focus-grid, .wire-main-grid, .wire-app-list {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 14px;
}
.wire-stats { margin: 26px 0 18px; }
.wire-stats a, .focus-grid a, .wire-app-list a, .dashboard-panel {
    min-width: 0;
    padding: 18px;
    border: 1px solid #e4e9ec;
    border-radius: 13px;
    background: #fff;
    color: inherit;
    text-decoration: none;
}
.wire-stats a, .focus-grid a { display: grid; gap: 7px; }
.wire-stats small, .dashboard-panel small, .wire-activity time { color: #586973; font-size: 12px; }
.wire-stats strong, .focus-grid strong { font-size: 28px; line-height: 1.15; letter-spacing: -.04em; }
.wire-stats em { color: #08724f; font-size: 12px; font-style: normal; }
.dashboard-panel { padding: 22px; }
.panel-heading { margin-bottom: 18px; }
.panel-heading h2 { margin: 0; font-size: 18px; line-height: 1.4; }
.panel-heading h2 + p { margin-top: 5px; font-size: 13px; }
.focus-grid a { grid-template-rows: auto 1fr auto; gap: 10px; }
.focus-grid strong { color: #08724f; }
.focus-grid span { font-size: 14px; font-weight: 700; line-height: 1.4; }
.urgent-link { display: inline-block; margin-top: 14px; color: #984215; font-weight: 700; }
.wire-main-grid { margin: 20px 0; grid-template-columns: 2fr 1fr; gap: 20px; }
.wire-app-list { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px; }
.wire-app-list a { display: flex; align-items: center; gap: 12px; padding: 13px; }
.wire-app-list span {
    display: grid;
    place-items: center;
    width: 36px;
    height: 36px;
    flex-shrink: 0;
    background: #e9f7ef;
    color: #08724f;
    border-radius: 9px;
}
.wire-app-list strong, .wire-activity strong { display: block; font-size: 14px; }
.wire-activity { list-style: none; margin: 0; padding: 0; }
.wire-activity li { padding-inline-start: 13px; border-inline-start: 3px solid #a8ddbf; }
.wire-activity li + li { margin-top: 14px; }
:is(.wire-app-list, .focus-grid, .wire-stats) a:hover { border-color: #08724f; background: #f7fcf8; }
.dashboard-content .platform-content-grid { grid-template-columns: minmax(0, 2fr) minmax(300px, 1fr); gap: 20px; }
@media (max-width: 1190px) {
    .platform-content.dashboard-content { padding: 28px 20px; }
    .wire-stats, .focus-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    .wire-main-grid, .dashboard-content .platform-content-grid { grid-template-columns: minmax(0, 1fr); }
}
@media (max-width: 600px) {
    .platform-content.dashboard-content { padding: 22px 16px; }
    .dashboard-panel, .wire-stats a, .focus-grid a { padding: 14px; }
    .wire-stats { gap: 8px; }
    .focus-grid, .wire-app-list { grid-template-columns: minmax(0, 1fr); }
    .focus-grid a { grid-template-columns: 38px 1fr; grid-template-rows: auto auto; }
    .focus-grid strong { grid-row: 1 / 3; align-self: center; }
    .focus-grid small, .focus-grid small ~ span, .focus-grid small ~ b { grid-column: 1 / -1; }
}
</style>
