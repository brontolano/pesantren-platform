<script setup>
import '../../../css/platform-tenants.css';
import { computed, ref } from 'vue';
import { Head, router, usePage } from '@inertiajs/vue3';
import PlatformAppLayout from '@/Layouts/PlatformAppLayout.vue';
import PlatformIcon from '@/Components/Platform/PlatformIcon.vue';
import PlatformState from '@/Components/Platform/PlatformState.vue';
import { useDialogFocus } from '@/Shared/useDialogFocus';

const props = defineProps({ operator: Object, navigation: Array, legacyPanelUrl: String, tenant: Object, credentials: Object, domainChallenge: Object, supportTickets: { type: Array, default: () => [] }, permissions: Object, actions: Object });
const page = usePage();
const requestedTab = typeof window !== 'undefined' ? new URLSearchParams(window.location.search).get('tab') : null;
const activeTab = ref(['overview', 'information', 'location', 'issues'].includes(requestedTab) ? requestedTab : 'overview');
const statusOpen = ref(false); const statusDialog = ref(null);
const status = ref(props.tenant.status);
const reason = ref('');
const isSaving = ref(false);
const requestError = ref(false);
const requestUnauthorized = ref(false);
const startingSupportAccess = ref(false);
const supportTicketId = ref('');
const supportJustification = ref('');
const domainActionLoading = ref({});
const challengeCopied = ref(false);
const tabs = [{ key: 'overview', label: 'Ringkasan' }, { key: 'information', label: 'Informasi' }, { key: 'location', label: 'Lokasi' }, { key: 'issues', label: 'Kendala & Kunjungan' }];
const statusOptions = [{ key: 'registered', label: 'Terdaftar' }, { key: 'active', label: 'Aktif' }, { key: 'suspended', label: 'Ditangguhkan' }, { key: 'inactive', label: 'Nonaktif' }];
useDialogFocus(statusOpen, statusDialog, () => { statusOpen.value = false; });
const isReasonRequired = computed(() => ['suspended', 'inactive'].includes(status.value));
const statusClass = (value) => `is-${value || 'unknown'}`;
const formatDate = (value, withTime = false) => { if (!value) return 'Belum ada data'; const date = new Date(value); return Number.isNaN(date.getTime()) ? 'Belum ada data' : new Intl.DateTimeFormat('id-ID', withTime ? { day: 'numeric', month: 'long', year: 'numeric', hour: '2-digit', minute: '2-digit' } : { day: 'numeric', month: 'long', year: 'numeric' }).format(date); };
const statusLabel = (value) => statusOptions.find((item) => item.key === value)?.label || 'Belum ada data';
const priorityLabel = (value) => ({ mendesak: 'Mendesak', penting: 'Penting', urgent: 'Mendesak', high: 'Tinggi', normal: 'Biasa', low: 'Rendah' })[value] || value || 'Biasa';
const supportStatusLabel = (value) => ({ open: 'Terbuka', waiting: 'Menunggu', closed: 'Selesai' })[value] || value || 'Belum ada data';
const supportAccess = computed(() => page.props.supportAccess || null);
const supportAccessErrorFor = (key) => {
    const value = page.props.errors?.[key];
    return Array.isArray(value) ? value[0] || '' : typeof value === 'string' ? value : '';
};
function handleHttpException(response) {
    requestUnauthorized.value = [401, 403].includes(response.status);
    requestError.value = !requestUnauthorized.value;
    return false;
}
function handleNetworkError() { requestError.value = true; return false; }
function selectTab(key) { activeTab.value = key; const url = new URL(window.location.href); url.searchParams.set('tab', key); window.history.replaceState({}, '', url); }
function handleTabKey(event, index) {
    const keys = ['ArrowRight', 'ArrowDown', 'ArrowLeft', 'ArrowUp', 'Home', 'End'];
    if (!keys.includes(event.key)) return;
    event.preventDefault();
    const nextIndex = event.key === 'Home' ? 0 : event.key === 'End' ? tabs.length - 1 : (index + (event.key === 'ArrowRight' || event.key === 'ArrowDown' ? 1 : -1) + tabs.length) % tabs.length;
    selectTab(tabs[nextIndex].key);
    requestAnimationFrame(() => document.getElementById(`tenant-tab-${tabs[nextIndex].key}`)?.focus());
}
function saveStatus() { if (requestUnauthorized.value || (isReasonRequired.value && !reason.value.trim())) return; isSaving.value = true; requestError.value = false; router.post(actions.status, { status: status.value, reason: reason.value }, { preserveScroll: true, onHttpException: handleHttpException, onNetworkError: handleNetworkError, onFinish: () => { isSaving.value = false; statusOpen.value = false; } }); }
function startSupportAccess() { if (requestUnauthorized.value || startingSupportAccess.value || !supportTicketId.value || supportJustification.value.trim().length < 20) return; startingSupportAccess.value = true; requestError.value = false; router.post(actions.support_access_start, { ticket_id: supportTicketId.value, reason: supportJustification.value.trim() }, { preserveScroll: true, onHttpException: handleHttpException, onNetworkError: handleNetworkError, onFinish: () => { startingSupportAccess.value = false; } }); }
function verifyDomain(domain) { if (requestUnauthorized.value || domainActionLoading.value[domain.id]) return; domainActionLoading.value[domain.id] = true; requestError.value = false; router.post(domain.verification_action, { action: 'check' }, { preserveScroll: true, onHttpException: handleHttpException, onNetworkError: handleNetworkError, onFinish: () => { domainActionLoading.value[domain.id] = false; } }); }
function rotateDomainChallenge(domain) { if (requestUnauthorized.value || domainActionLoading.value[domain.id]) return; if (!window.confirm(`Memutar token akan membatalkan verifikasi ${domain.domain}. Akses publik atau login pada domain ini ditolak sampai bukti TXT baru terverifikasi. Lanjutkan?`)) return; domainActionLoading.value[domain.id] = true; requestError.value = false; router.post(domain.verification_action, { action: 'rotate', confirmation: 'PUTAR' }, { preserveScroll: true, onHttpException: handleHttpException, onNetworkError: handleNetworkError, onFinish: () => { domainActionLoading.value[domain.id] = false; } }); }
async function copyDomainChallenge() { if (!props.domainChallenge?.txt_value || !navigator.clipboard) return; try { await navigator.clipboard.writeText(props.domainChallenge.txt_value); challengeCopied.value = true; window.setTimeout(() => { challengeCopied.value = false; }, 1800); } catch { challengeCopied.value = false; } }
</script>

<template>
    <Head :title="requestUnauthorized ? 'Akses detail mitra ditolak' : `Detail ${tenant.public_name || tenant.name}`" />
    <PlatformAppLayout :operator="operator" :navigation="navigation" :legacy-panel-url="legacyPanelUrl" breadcrumb-group="Mitra & Onboarding" :breadcrumb-page="tenant.public_name || tenant.name">
        <div class="platform-content platform-tenant-detail-page">
            <div class="platform-tenant-detail-back"><a :href="actions.list"><PlatformIcon name="arrow-left" />Kembali ke Mitra</a></div>
            <PlatformState v-if="requestUnauthorized" class="platform-panel" variant="unauthorized" title="Akses detail mitra tidak tersedia" message="Sesi atau izin Anda tidak lagi memberi akses. Informasi tenant disembunyikan." />
            <template v-else>
            <section class="platform-page-heading platform-tenant-detail-heading"><div><p class="platform-eyebrow">Detail mitra</p><h1>{{ tenant.public_name || tenant.name }}</h1><p>{{ tenant.public_name && tenant.public_name !== tenant.name ? `Nama resmi: ${tenant.name} · ` : '' }}{{ tenant.id }} · Bergabung {{ formatDate(tenant.created_at) }}</p></div><div class="platform-tenant-detail-actions"><span class="platform-tenant-status" :class="statusClass(tenant.status)"><i></i>{{ tenant.status_label }}</span><a v-if="permissions.manage" :href="actions.edit" class="platform-tenant-edit-button">Edit profil</a><button v-if="permissions.manage" type="button" class="platform-tenant-status-button" @click="statusOpen = true">Ubah status</button></div></section>
            <PlatformState v-if="requestError" compact variant="stale" title="Pembaruan detail gagal" message="Detail menampilkan data terakhir yang berhasil dimuat. Periksa antrean atau sumber operasional sebelum mengulangi tindakan." />
            <section v-if="credentials?.password" class="platform-tenant-credentials" role="alert"><PlatformIcon name="check" /><div><strong>Admin awal berhasil dibuat</strong><p>Simpan kredensial ini sekarang. Password hanya ditampilkan satu kali.</p><dl><div><dt>Email</dt><dd>{{ credentials.email }}</dd></div><div><dt>Password sementara</dt><dd><code>{{ credentials.password }}</code></dd></div></dl></div></section>
            <section v-if="tenant.issue_count" class="platform-tenant-alert"><PlatformIcon name="alert" /><div><strong>{{ tenant.issue_count }} kendala aktif perlu perhatian</strong><p>Perubahan status kendala dilakukan dari modul sumbernya. Panel ini hanya merangkum kondisi mitra.</p></div></section>
            <section v-if="permissions.manage" class="platform-panel platform-tenant-support-access" aria-labelledby="tenant-support-access-title">
                <div><p class="platform-eyebrow">Dukungan terbatas</p><h2 id="tenant-support-access-title">Akses diagnostik JIT</h2><p>Maksimal 30 menit untuk melihat status DNS/HTTPS, kuota dan ukuran agregat, jumlah pengiriman/tiket/insiden, serta nama modul aktif. Tidak membuka isi data atau file tenant. Akses konten memerlukan persetujuan admin tenant melalui alur terpisah yang belum tersedia.</p></div>
                <div v-if="supportAccess && supportAccess.tenant_id === String(tenant.id)" class="platform-tenant-support-access-active">
                    <span>Akses aktif untuk tiket {{ supportAccess.ticket_number }}. Berakhir {{ formatDate(supportAccess.expires_at, true) }}.</span>
                    <a :href="supportAccess.show_url" class="platform-tenant-primary-action">Buka diagnostik</a>
                </div>
                <div v-else-if="supportAccess" class="platform-tenant-support-access-active">
                    <span>Grant lain masih aktif untuk {{ supportAccess.tenant_name }} dan tiket {{ supportAccess.ticket_number }}.</span>
                    <a :href="supportAccess.show_url" class="platform-tenant-primary-action">Buka grant aktif</a>
                </div>
                <form v-else class="platform-tenant-support-access-form" @submit.prevent="startSupportAccess">
                    <label for="support-access-ticket">Tiket terbuka atau menunggu</label>
                    <select id="support-access-ticket" v-model="supportTicketId" :disabled="!supportTickets.length || startingSupportAccess" :aria-invalid="Boolean(supportAccessErrorFor('ticket_id'))" :aria-describedby="supportAccessErrorFor('ticket_id') ? 'support-access-ticket-error' : 'support-access-ticket-help'">
                        <option value="">Pilih tiket untuk tenant ini</option>
                        <option v-for="ticket in supportTickets" :key="ticket.id" :value="ticket.id">{{ ticket.ticket_number }} · {{ supportStatusLabel(ticket.status) }} · {{ ticket.category }} · {{ priorityLabel(ticket.priority) }}</option>
                    </select>
                    <small id="support-access-ticket-help">{{ supportTickets.length ? 'Tiket selesai atau milik tenant lain tidak dapat dipakai.' : 'Belum ada tiket terbuka atau menunggu untuk tenant ini.' }}</small>
                    <small v-if="supportAccessErrorFor('ticket_id')" id="support-access-ticket-error" class="platform-field-error">{{ supportAccessErrorFor('ticket_id') }}</small>
                    <label for="support-access-reason">Alasan teknis</label>
                    <textarea id="support-access-reason" v-model="supportJustification" rows="3" minlength="20" maxlength="500" :disabled="startingSupportAccess" placeholder="Jelaskan pemeriksaan teknis. Jangan masukkan data pribadi tenant atau rahasia." :aria-invalid="Boolean(supportAccessErrorFor('reason'))" :aria-describedby="supportAccessErrorFor('reason') ? 'support-access-reason-error' : 'support-access-reason-help'"></textarea>
                    <small id="support-access-reason-help">Alasan disimpan terenkripsi. Grant berakhir dalam 30 menit dan dapat Anda akhiri lebih awal.</small>
                    <small v-if="supportAccessErrorFor('reason')" id="support-access-reason-error" class="platform-field-error">{{ supportAccessErrorFor('reason') }}</small>
                    <small id="support-access-step-up-help">Saat diaktifkan, sistem akan meminta kata sandi saat ini.</small>
                    <button type="submit" class="platform-tenant-primary-action" :disabled="startingSupportAccess || !supportTicketId || supportJustification.trim().length < 20"><PlatformIcon name="shield" />{{ startingSupportAccess ? 'Mengaktifkan…' : 'Aktifkan akses 30 menit' }}</button>
                </form>
            </section>
            <section class="platform-tenant-detail-tabs" role="tablist" aria-label="Detail mitra"><button v-for="(tab, index) in tabs" :id="`tenant-tab-${tab.key}`" :key="tab.key" type="button" role="tab" :aria-controls="`tenant-panel-${tab.key}`" :aria-selected="activeTab === tab.key" :tabindex="activeTab === tab.key ? 0 : -1" :class="{ 'is-active': activeTab === tab.key }" @click="selectTab(tab.key)" @keydown="handleTabKey($event, index)">{{ tab.label }}</button></section>

            <section v-if="activeTab === 'overview'" id="tenant-panel-overview" class="platform-tenant-overview" role="tabpanel" aria-labelledby="tenant-tab-overview" tabindex="0">
                <div class="platform-tenant-detail-grid">
                    <article class="platform-panel platform-tenant-info-card">
                        <div class="platform-tenant-card-heading"><div><p class="platform-eyebrow">Ringkasan pusat</p><h2>Kondisi tenant</h2></div><PlatformIcon name="layers" /></div>
                        <dl class="platform-tenant-definition-list"><div><dt>Status lifecycle</dt><dd><span class="platform-tenant-status" :class="statusClass(tenant.status)"><i></i>{{ tenant.status_label }}</span></dd></div><div><dt>Modul aktif</dt><dd>{{ tenant.overview?.modules?.total || 0 }}</dd></div><div><dt>Aktivitas tercatat terakhir</dt><dd>{{ formatDate(tenant.overview?.activity?.last_at, true) }}</dd></div><div><dt>Makna aktivitas</dt><dd class="platform-tenant-overview-definition">{{ tenant.overview?.activity?.definition || 'Belum ada definisi aktivitas.' }}</dd></div></dl>
                    </article>
                    <article class="platform-panel platform-tenant-modules-card">
                        <div class="platform-tenant-card-heading"><div><p class="platform-eyebrow">Domain &amp; website</p><h2>Status kanal</h2></div><a :href="actions.edit" class="platform-tenant-module-manage">Tinjau</a></div>
                        <dl class="platform-tenant-definition-list"><div><dt>Total domain</dt><dd>{{ tenant.overview?.domains?.total || 0 }}</dd></div><div><dt>Terverifikasi</dt><dd>{{ tenant.overview?.domains?.verified || 0 }}</dd></div><div><dt>Menunggu bukti</dt><dd>{{ tenant.overview?.domains?.pending || 0 }}</dd></div><div><dt>Health perlu ditinjau</dt><dd>{{ tenant.overview?.domains?.health_attention || 0 }}</dd></div></dl>
                        <small class="platform-tenant-overview-note">Pemeriksaan terakhir: {{ formatDate(tenant.overview?.domains?.last_checked_at, true) }}</small>
                        <div v-if="page.props.flash?.success || page.props.flash?.warning || page.props.flash?.info || page.props.flash?.error" class="platform-tenant-domain-feedback" :class="{ 'is-warning': page.props.flash?.warning, 'is-error': page.props.flash?.error }" role="status">{{ page.props.flash?.success || page.props.flash?.warning || page.props.flash?.info || page.props.flash?.error }}</div>
                        <div v-if="domainChallenge" class="platform-tenant-domain-challenge" role="status" aria-label="Instruksi verifikasi DNS TXT">
                            <strong>Tambahkan record TXT untuk {{ domainChallenge.domain }}</strong>
                            <code>{{ domainChallenge.txt_value }}</code>
                            <button type="button" @click="copyDomainChallenge">{{ challengeCopied ? 'Nilai tersalin' : 'Salin nilai TXT' }}</button>
                            <small>Setelah DNS diperbarui, gunakan tombol periksa pada domain ini. Challenge tidak dimasukkan ke URL atau catatan audit.</small>
                        </div>
                        <div v-if="tenant.overview?.domains?.items?.length" class="platform-tenant-domain-list" aria-label="Status setiap domain">
                            <div v-for="domain in tenant.overview.domains.items" :key="domain.domain" class="platform-tenant-domain-item">
                                <strong>{{ domain.domain }}</strong>
                                <small>{{ domain.purpose }} · {{ domain.verification }}</small>
                                <small>{{ domain.next_action }}</small>
                                <small>Pemilik: {{ domain.owner }} · Kondisi layanan: {{ domain.health_label }}</small>
                                <small>DNS: {{ domain.dns_status }} · HTTPS: {{ domain.https_status }} · Berlaku sampai {{ formatDate(domain.https_expires_at) }}</small>
                                <div v-if="permissions.manage && domain.type !== 'subdomain'" class="platform-tenant-domain-actions">
                                    <button type="button" :disabled="domainActionLoading[domain.id]" @click="domain.verified ? rotateDomainChallenge(domain) : verifyDomain(domain)">{{ domainActionLoading[domain.id] ? 'Memproses…' : domain.verified ? 'Putar challenge TXT' : domain.has_challenge ? 'Periksa bukti TXT' : 'Terbitkan dan periksa TXT' }}</button>
                                    <small v-if="domain.verified">Rotasi memerlukan verifikasi ulang sebelum domain menerima trafik.</small>
                                </div>
                            </div>
                        </div>
                    </article>
                </div>
                <div class="platform-tenant-detail-grid">
                    <article class="platform-panel platform-tenant-issues-card">
                        <div class="platform-tenant-card-heading"><div><p class="platform-eyebrow">Dukungan</p><h2>Kasus support</h2></div><a href="/platform/support-desk" class="platform-tenant-module-manage">Buka antrean</a></div>
                        <dl class="platform-tenant-definition-list"><div><dt>Terbuka</dt><dd>{{ tenant.overview?.support?.open || 0 }}</dd></div><div><dt>Menunggu</dt><dd>{{ tenant.overview?.support?.waiting || 0 }}</dd></div><div><dt>Mendesak</dt><dd>{{ tenant.overview?.support?.urgent || 0 }}</dd></div><div><dt>Total tercatat</dt><dd>{{ tenant.overview?.support?.total || 0 }}</dd></div></dl>
                        <div v-if="tenant.overview?.support?.latest?.length" class="platform-tenant-issue-list"><div v-for="ticket in tenant.overview.support.latest" :key="ticket.id"><span class="platform-tenant-issue-impact" :class="ticket.priority === 'urgent' ? 'is-critical' : ''">{{ priorityLabel(ticket.priority) }}</span><span><strong>Kasus {{ ticket.ticket_number }}</strong><small>{{ supportStatusLabel(ticket.status) }} · {{ formatDate(ticket.last_activity_at, true) }}</small></span></div></div><div v-else class="platform-tenant-inline-empty">Belum ada kasus support.</div>
                    </article>
                    <article class="platform-panel platform-tenant-visits-card">
                        <div class="platform-tenant-card-heading"><div><p class="platform-eyebrow">Informasi penting</p><h2>Notifikasi tenant</h2></div><a href="/platform/platform-broadcasts" class="platform-tenant-module-manage">Buka pusat</a></div>
                        <p class="platform-tenant-overview-count"><strong>{{ tenant.overview?.notifications?.important || 0 }}</strong> pesan penting yang sedang terlihat oleh tenant.</p>
                        <div v-if="tenant.overview?.notifications?.latest?.length" class="platform-tenant-visit-list"><div v-for="notice in tenant.overview.notifications.latest" :key="notice.id"><span class="platform-tenant-visit-date">{{ priorityLabel(notice.priority) }}</span><span><strong>{{ notice.title }}</strong><small>{{ notice.category }} · {{ formatDate(notice.published_at, true) }}</small></span></div></div><div v-else class="platform-tenant-inline-empty">Tidak ada notifikasi penting yang sedang terlihat.</div>
                    </article>
                </div>
                <article class="platform-panel platform-tenant-history-card"><div class="platform-tenant-card-heading"><div><p class="platform-eyebrow">Jejak perubahan pusat</p><h2>Riwayat tenant</h2></div><PlatformIcon name="history" /></div><div v-if="tenant.overview?.history?.length" class="platform-tenant-visit-list"><div v-for="item in tenant.overview.history" :key="item.id"><span class="platform-tenant-visit-date">{{ formatDate(item.created_at) }}</span><span><strong>{{ item.action_label }} · {{ item.subject_label }}</strong><small>{{ item.actor }} · {{ formatDate(item.created_at, true) }}</small></span></div></div><div v-else class="platform-tenant-inline-empty">Belum ada perubahan pusat yang tercatat.</div></article>
                <article class="platform-panel platform-tenant-overview-next"><div class="platform-tenant-card-heading"><div><p class="platform-eyebrow">Tindak lanjut</p><h2>Langkah berikutnya</h2></div><PlatformIcon name="arrow" /></div><div class="platform-tenant-overview-next-list"><a v-for="item in tenant.overview?.next_steps || []" :key="item.label" :href="item.href"><span><strong>{{ item.label }}</strong><small>{{ item.detail }}</small></span><PlatformIcon name="arrow" /></a></div></article>
            </section>

            <section v-else-if="activeTab === 'information'" id="tenant-panel-information" class="platform-tenant-detail-grid" role="tabpanel" aria-labelledby="tenant-tab-information" tabindex="0"><article class="platform-panel platform-tenant-info-card"><div class="platform-tenant-card-heading"><div><p class="platform-eyebrow">Identitas lembaga</p><h2>Informasi dasar</h2></div><span class="platform-tenant-monogram is-large">{{ (tenant.public_name || tenant.name)?.slice(0, 1) || 'M' }}</span></div><dl class="platform-tenant-definition-list"><div><dt>Nama resmi</dt><dd>{{ tenant.name }}</dd></div><div><dt>Nama publik</dt><dd>{{ tenant.public_name || tenant.name }}</dd></div><div><dt>Status mitra</dt><dd><span class="platform-tenant-status" :class="statusClass(tenant.status)"><i></i>{{ tenant.status_label }}</span></dd></div><div><dt>Admin utama</dt><dd>{{ tenant.primary_admin?.name || 'Belum ditentukan' }}<small v-if="tenant.primary_admin?.source === 'registry_pic'">Kontak PIC registry</small></dd></div><div><dt>Email admin</dt><dd>{{ tenant.primary_admin?.email || tenant.contact?.email || 'Belum ada data' }}</dd></div><div><dt>Telepon admin</dt><dd>{{ tenant.primary_admin?.phone || tenant.contact?.phone || 'Belum ada data' }}</dd></div><div><dt>Aktif sejak</dt><dd>{{ formatDate(tenant.created_at) }}</dd></div></dl></article><article class="platform-panel platform-tenant-modules-card"><div class="platform-tenant-card-heading"><div><p class="platform-eyebrow">Aktivasi layanan</p><h2>Modul aktif</h2></div><div class="platform-tenant-module-card-actions"><span class="platform-tenant-module-count">{{ tenant.modules?.length || 0 }}</span><a v-if="permissions.manage" :href="actions.modules" class="platform-tenant-module-manage">Kelola modul</a></div></div><div v-if="tenant.modules?.length" class="platform-tenant-module-list"><div v-for="module in tenant.modules" :key="module.name"><span class="platform-tenant-module-icon"><PlatformIcon name="check" /></span><span><strong>{{ module.name }}</strong><small>Aktif {{ formatDate(module.installed_at) }}</small></span></div></div><div v-else class="platform-tenant-inline-empty">Belum ada modul aktif</div></article></section>

            <section v-else-if="activeTab === 'location'" id="tenant-panel-location" class="platform-tenant-detail-grid" role="tabpanel" aria-labelledby="tenant-tab-location" tabindex="0"><article class="platform-panel platform-tenant-info-card"><div class="platform-tenant-card-heading"><div><p class="platform-eyebrow">Lokasi lembaga</p><h2>Alamat dan titik peta</h2></div><PlatformIcon name="map" /></div><dl class="platform-tenant-definition-list"><div><dt>Alamat lengkap</dt><dd>{{ tenant.contact?.address || 'Belum ada data' }}</dd></div><div><dt>Koordinat</dt><dd>{{ tenant.location?.coordinates || 'Belum ada data' }}</dd></div><div><dt>Google Maps</dt><dd><a v-if="tenant.location?.maps_url" :href="tenant.location.maps_url" target="_blank" rel="noreferrer">Buka arah di Google Maps <PlatformIcon name="arrow" /></a><span v-else>Belum ada data</span></dd></div><div><dt>Domain</dt><dd><span v-for="domain in tenant.domains" :key="domain.domain" class="platform-tenant-domain-line"><strong>{{ domain.domain }}</strong><small>{{ domain.type }} · {{ domain.verified ? 'Terverifikasi' : 'Belum diverifikasi' }}</small></span><span v-if="!tenant.domains?.length">Belum ada domain</span></dd></div></dl></article><article class="platform-panel platform-tenant-history-card"><div class="platform-tenant-card-heading"><div><p class="platform-eyebrow">Jejak perubahan</p><h2>Riwayat lokasi</h2></div><PlatformIcon name="history" /></div><ul v-if="tenant.location?.history?.length"><li v-for="item in tenant.location.history" :key="item">{{ item }}</li></ul><div v-else class="platform-tenant-inline-empty">Belum ada riwayat lokasi.</div></article></section>

            <section v-else id="tenant-panel-issues" class="platform-tenant-issues-layout" role="tabpanel" aria-labelledby="tenant-tab-issues" tabindex="0"><article class="platform-panel platform-tenant-issues-card"><div class="platform-tenant-card-heading"><div><p class="platform-eyebrow">Kondisi saat ini</p><h2>Kendala aktif</h2></div><span class="platform-tenant-issue-count">{{ tenant.issue_count }}</span></div><div v-if="tenant.issues?.length" class="platform-tenant-issue-list"><div v-for="item in tenant.issues" :key="`${item.category}-${item.label}`"><span class="platform-tenant-issue-impact" :class="`is-${item.impact}`">{{ item.impact === 'critical' ? 'Kritis' : item.impact === 'high' ? 'Tinggi' : item.impact === 'medium' ? 'Sedang' : 'Rendah' }}</span><span><strong>{{ item.label }}</strong><small>{{ item.category === 'domain' ? 'Domain & Website' : item.category === 'system' ? 'Tiket Sistem' : 'Pendampingan' }}</small></span></div></div><div v-else class="platform-tenant-inline-empty">Tidak ada kendala aktif.</div></article><article class="platform-panel platform-tenant-visits-card"><div class="platform-tenant-card-heading"><div><p class="platform-eyebrow">Agenda lapangan</p><h2>Kunjungan mendatang</h2></div><PlatformIcon name="calendar" /></div><div v-if="tenant.visits?.length" class="platform-tenant-visit-list"><div v-for="visit in tenant.visits" :key="`${visit.type}-${visit.scheduled_at}`"><span class="platform-tenant-visit-date">{{ formatDate(visit.scheduled_at) }}</span><span><strong>{{ visit.type || 'Pendampingan' }}</strong><small>{{ visit.officer || 'Petugas belum ditentukan' }} · {{ visit.location || 'Lokasi dari profil tenant' }}</small></span></div></div><div v-else class="platform-tenant-inline-empty">Belum ada kunjungan terjadwal.</div></article></section>
        <div v-if="statusOpen" class="platform-tenant-modal-backdrop" @click.self="statusOpen = false"><section ref="statusDialog" class="platform-tenant-modal" role="dialog" aria-modal="true" aria-labelledby="status-modal-title" tabindex="-1"><button class="platform-tenant-modal-close" type="button" aria-label="Tutup" @click="statusOpen = false">×</button><p class="platform-eyebrow">Status mitra</p><h2 id="status-modal-title">Perbarui {{ tenant.name }}</h2><p>Pilih status operasional baru. Perubahan dicatat bersama petugas dan alasan.</p><label>Status<select v-model="status"><option v-for="option in statusOptions" :key="option.key" :value="option.key">{{ option.label }}</option></select></label><label v-if="isReasonRequired">Alasan<textarea v-model="reason" rows="3" placeholder="Jelaskan alasan perubahan"></textarea></label><div class="platform-tenant-modal-actions"><button type="button" class="platform-tenant-secondary-action" @click="statusOpen = false">Batal</button><button type="button" class="platform-tenant-primary-action" :disabled="isSaving || (isReasonRequired && !reason.trim())" @click="saveStatus">{{ isSaving ? 'Menyimpan…' : 'Simpan status' }}</button></div></section></div>
            </template>
        </div>
    </PlatformAppLayout>
</template>
