<script setup>
import '../../../css/platform-visits.css';
import { computed, nextTick, ref } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import PlatformAppLayout from '@/Layouts/PlatformAppLayout.vue';
import PlatformIcon from '@/Components/Platform/PlatformIcon.vue';
import PlatformState from '@/Components/Platform/PlatformState.vue';
import { useDialogFocus } from '@/Shared/useDialogFocus';
import { usePlatformUrlFilterSync } from '@/Shared/usePlatformUrlFilterSync';

const props = defineProps({ operator: Object, navigation: Array, legacyPanelUrl: String, filters: Object, summary: Object, visits: Array, calendar: Object, staff: Array, actions: Object });
const searchTerm = ref(props.filters?.q || '');
usePlatformUrlFilterSync(() => { searchTerm.value = props.filters?.q || ''; });
const loading = ref(false);
const requestError = ref(false);
const requestUnauthorized = ref(false);
const busy = ref(false);
const modal = ref(null); const modalDialog = ref(null);
const modalError = ref('');
const modalFieldErrors = ref({});
const modalText = ref('');
const modalDate = ref('');
const modalPriority = ref('normal');
const report = ref({ objective: '', activities: '', results: '', follow_up: '', documentation: '' });
const statusTabs = [{ key: 'all', label: 'Semua', count: 'all' }, { key: 'waiting_contact', label: 'Menunggu dihubungi', count: 'waiting_contact' }, { key: 'coordinating', label: 'Koordinasi', count: 'coordinating' }, { key: 'scheduled', label: 'Terjadwal', count: 'scheduled' }, { key: 'completed', label: 'Selesai', count: 'completed' }];
const activeView = computed(() => props.filters?.view || 'month');
const activeStatus = computed(() => props.filters?.status || 'all');
const hasFilters = computed(() => activeStatus.value !== 'all' || Boolean(props.filters?.q));
const modalOpen = computed(() => Boolean(modal.value));
useDialogFocus(modalOpen, modalDialog, closeModal);

function handleHttpException(response) {
    requestUnauthorized.value = [401, 403].includes(response.status);
    requestError.value = !requestUnauthorized.value;

    return false;
}
function go(status = activeStatus.value, q = searchTerm.value, extra = {}) {
    if (requestUnauthorized.value) return;

    loading.value = true;
    requestError.value = false;
    router.get(props.actions.index, { status: status === 'all' ? undefined : status, q: q.trim() || undefined, view: extra.view || activeView.value, month: extra.month || props.filters.month }, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
        onHttpException: handleHttpException,
        onNetworkError: () => { requestError.value = true; return false; },
        onFinish: () => { loading.value = false; },
    });
}
function retry() { go(); }
function clearFilters() { searchTerm.value = ''; go('all', ''); }
function moveMonth(amount) { const value = new Date(`${props.filters.month}-01T00:00:00`); value.setMonth(value.getMonth() + amount); go(activeStatus.value, searchTerm.value, { month: `${value.getFullYear()}-${String(value.getMonth() + 1).padStart(2, '0')}` }); }
function setView(view) { go(activeStatus.value, searchTerm.value, { view }); }
function formatDate(value) { if (!value) return 'Belum dijadwalkan'; const date = new Date(value); return Number.isNaN(date.getTime()) ? 'Belum ada data' : new Intl.DateTimeFormat('id-ID', { day: 'numeric', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' }).format(date); }
function statusClass(value) { return `is-${value || 'unknown'}`; }
function fieldError(field) {
    const value = modalFieldErrors.value[field];

    return Array.isArray(value) ? value[0] || '' : (typeof value === 'string' ? value : '');
}
function setModalError(message, errors = {}) {
    modalError.value = message;
    modalFieldErrors.value = errors;
    nextTick(() => modalDialog.value?.querySelector('[aria-invalid="true"]')?.focus());
}
function openModal(kind, visit) { modal.value = { kind, visit }; modalError.value = ''; modalFieldErrors.value = {}; modalText.value = ''; modalDate.value = ''; modalPriority.value = 'normal'; report.value = { objective: '', activities: '', results: '', follow_up: '', documentation: '' }; }
function closeModal() { if (!busy.value) { modal.value = null; modalError.value = ''; modalFieldErrors.value = {}; } }
function performSimple(url, message) { if (busy.value || !window.confirm(message)) return; busy.value = true; router.post(url, {}, { preserveScroll: true, onFinish: () => { busy.value = false; } }); }
function submitModal() {
    if (!modal.value || busy.value) return;

    const { kind, visit } = modal.value;
    let url = visit.cancel_url;
    let data = { reason: modalText.value };

    if (kind === 'reschedule') {
        url = visit.reschedule_url;
        data = { scheduled_at: modalDate.value, reason: modalText.value };
    }
    if (kind === 'report') {
        url = visit.report_url;
        data = report.value;
    }
    if (kind === 'follow-up') {
        url = visit.follow_up_url;
        data = { subject: report.value.objective, description: report.value.activities, priority: modalPriority.value };
    }

    if ((kind === 'cancel' || kind === 'reschedule') && (!modalText.value.trim() || (kind === 'reschedule' && !modalDate.value))) {
        const errors = {
            ...(kind === 'reschedule' && !modalDate.value ? { scheduled_at: 'Tanggal dan waktu pengganti wajib diisi.' } : {}),
            ...(!modalText.value.trim() ? { reason: kind === 'reschedule' ? 'Alasan perubahan wajib diisi.' : 'Alasan pembatalan wajib diisi.' } : {}),
        };
        setModalError(kind === 'reschedule' ? 'Lengkapi tanggal dan alasan perubahan.' : 'Lengkapi alasan pembatalan.', errors);
        return;
    }
    if (kind === 'report' && (!report.value.objective.trim() || !report.value.activities.trim() || !report.value.results.trim())) {
        setModalError('Lengkapi tujuan, kegiatan, dan hasil laporan.', {
            ...(!report.value.objective.trim() ? { objective: 'Tujuan laporan wajib diisi.' } : {}),
            ...(!report.value.activities.trim() ? { activities: 'Kegiatan wajib diisi.' } : {}),
            ...(!report.value.results.trim() ? { results: 'Hasil laporan wajib diisi.' } : {}),
        });
        return;
    }
    if (kind === 'follow-up' && (!report.value.objective.trim() || !report.value.activities.trim())) {
        setModalError('Lengkapi ringkasan dan uraian tindak lanjut.', {
            ...(!report.value.objective.trim() ? { subject: 'Ringkasan tiket wajib diisi.' } : {}),
            ...(!report.value.activities.trim() ? { description: 'Uraian tindak lanjut wajib diisi.' } : {}),
        });
        return;
    }

    modalError.value = '';
    modalFieldErrors.value = {};
    busy.value = true;
    router.post(url, data, {
        preserveScroll: true,
        onSuccess: () => { modal.value = null; },
        onError: (errors) => {
            const firstError = Object.values(errors).find((value) => typeof value === 'string' && value.trim());
            setModalError(firstError || 'Perubahan belum tersimpan. Periksa isian lalu coba lagi.', errors);
        },
        onHttpException: () => {
            setModalError('Layanan menolak perubahan ini. Periksa akses Anda lalu coba lagi.');
            return false;
        },
        onNetworkError: () => {
            setModalError('Koneksi terputus. Isian tetap tersedia; coba kirim kembali.');
            return false;
        },
        onFinish: () => { busy.value = false; },
    });
}
</script>

<template>
    <Head title="Pendampingan" />
    <PlatformAppLayout :operator="operator" :navigation="navigation" :legacy-panel-url="legacyPanelUrl" breadcrumb-group="Dukungan & Komunikasi" breadcrumb-page="Pendampingan">
        <div class="platform-content platform-visits-page">
            <section class="platform-page-heading platform-visits-heading"><div><p class="platform-eyebrow">Operasional / kunjungan onsite</p><h1>Pendampingan</h1><p>Kelola permintaan kunjungan, koordinasi jadwal, laporan, dan tindak lanjut dalam satu alur.</p></div><span class="platform-visits-heading-note"><PlatformIcon name="calendar" /> Satu hari hanya untuk satu kunjungan aktif</span></section>
            <PlatformState v-if="requestUnauthorized" class="platform-panel" variant="unauthorized" title="Akses pendampingan tidak tersedia" message="Sesi atau izin Anda tidak lagi memberi akses. Data pendampingan disembunyikan." />
            <section v-if="!requestUnauthorized" class="platform-visits-stats" aria-label="Ringkasan pendampingan"><div class="platform-visits-stat"><span class="is-blue"><PlatformIcon name="calendar" /></span><div><small>Semua pengajuan</small><strong>{{ summary.all }}</strong></div></div><div class="platform-visits-stat"><span class="is-amber"><PlatformIcon name="clock" /></span><div><small>Menunggu dihubungi</small><strong>{{ summary.waiting_contact }}</strong></div></div><div class="platform-visits-stat"><span class="is-green"><PlatformIcon name="activity" /></span><div><small>Terjadwal</small><strong>{{ summary.scheduled }}</strong></div></div><div class="platform-visits-stat"><span class="is-muted"><PlatformIcon name="check" /></span><div><small>Selesai</small><strong>{{ summary.completed }}</strong></div></div></section>
            <section v-if="!requestUnauthorized" class="platform-panel platform-visits-panel"><div class="platform-visits-list"><div class="platform-visits-list-header"><div><p class="platform-eyebrow">Antrean dan riwayat</p><h2>Pengajuan pendampingan</h2></div><form class="platform-visits-search" role="search" @submit.prevent="go()"><PlatformIcon name="search" /><label class="platform-sr-only" for="visits-search">Cari kunjungan</label><input id="visits-search" v-model="searchTerm" type="search" placeholder="Cari mitra atau jenis kunjungan" /><button v-if="searchTerm" type="button" aria-label="Hapus pencarian" @click="clearFilters">×</button></form></div><div class="platform-visits-status-tabs" role="group" aria-label="Filter status pendampingan"><button v-for="tab in statusTabs" :key="tab.key" type="button" :aria-pressed="activeStatus === tab.key" :class="{ 'is-active': activeStatus === tab.key }" @click="go(tab.key)">{{ tab.label }} <span>{{ summary[tab.count] }}</span></button></div><PlatformState v-if="loading && visits?.length" compact variant="loading" title="Memuat daftar" message="Memperbarui pengajuan." /><PlatformState v-else-if="requestError && visits?.length" compact variant="stale" title="Pembaruan gagal" message="Daftar menampilkan data terakhir yang berhasil dimuat."><template #action><button type="button" class="platform-visits-state-action" @click="retry">Muat ulang</button></template></PlatformState><PlatformState v-if="loading && !visits?.length" variant="loading" title="Memuat pengajuan" message="Mengambil antrean pendampingan." /><PlatformState v-else-if="requestError && !visits?.length" variant="error" title="Pengajuan gagal dimuat" message="Periksa koneksi lalu coba lagi. Data pendampingan tidak berubah."><template #action><button type="button" class="platform-visits-state-action" @click="retry">Coba lagi</button></template></PlatformState><div v-if="visits?.length" class="platform-visits-items"><article v-for="visit in visits" :key="visit.id" class="platform-visit-card"><div class="platform-visit-card-main"><div class="platform-visit-card-top"><small>{{ visit.type_label }}</small><span class="platform-visit-status" :class="statusClass(visit.status)"><i></i>{{ visit.status_label }}</span></div><h3>{{ visit.tenant }}</h3><p>{{ visit.needs || 'Belum ada uraian kebutuhan' }}</p><small class="platform-visit-date">{{ visit.pending_scheduled_at ? 'Pengganti: ' + formatDate(visit.pending_scheduled_at) : formatDate(visit.scheduled_at) }} · {{ visit.officer || 'Petugas belum ditetapkan' }}</small></div><div class="platform-visit-actions"><button v-if="['scheduled', 'coordinating'].includes(visit.status)" type="button" class="is-quiet" @click="openModal('reschedule', visit)">Jadwal ulang</button><button v-if="visit.status === 'coordinating'" type="button" class="is-primary" @click="performSimple(visit.confirm_url, 'Konfirmasi tanggal pengganti ini?')">Konfirmasi</button><button v-if="visit.status === 'scheduled'" type="button" class="is-primary" @click="openModal('report', visit)">Simpan laporan</button><button v-if="visit.status === 'completed' && !visit.support_ticket_id" type="button" class="is-quiet" @click="openModal('follow-up', visit)">Buat tiket</button><button v-if="!['completed', 'cancelled'].includes(visit.status)" type="button" class="is-danger" @click="openModal('cancel', visit)">Batalkan</button></div></article></div><PlatformState v-else-if="!loading && !requestError" :variant="hasFilters ? 'no-results' : 'empty'" :title="hasFilters ? 'Pengajuan tidak ditemukan' : 'Belum ada pengajuan pendampingan'" :message="hasFilters ? 'Ubah status atau hapus pencarian untuk melihat pengajuan lain.' : 'Pengajuan pendampingan yang masuk akan muncul di sini.'"><template #action><button v-if="hasFilters" type="button" class="platform-visits-state-action" @click="clearFilters">Hapus filter</button></template></PlatformState></div><div class="platform-visits-calendar"><div class="platform-visits-calendar-header"><div><p class="platform-eyebrow">Jadwal resmi</p><h2>{{ calendar.label }}</h2></div><div class="platform-visits-calendar-tools"><button type="button" :class="{ 'is-active': activeView === 'week' }" @click="setView('week')">Pekan</button><button type="button" :class="{ 'is-active': activeView === 'month' }" @click="setView('month')">Bulan</button><button type="button" aria-label="Bulan sebelumnya" @click="moveMonth(-1)">‹</button><button type="button" aria-label="Bulan berikutnya" @click="moveMonth(1)">›</button></div></div><div class="platform-visits-calendar-grid"><div v-for="day in calendar.days" :key="day.date" class="platform-visit-day" :class="{ 'is-outside': !day.is_current_month, 'is-today': day.is_today }"><div><small>{{ day.weekday }}</small><strong>{{ day.label }}</strong></div><a v-for="item in day.visits" :key="item.id" :href="`#visit-${item.id}`" class="platform-visit-day-item">{{ item.tenant }}<small>{{ item.type_label }}</small></a></div></div></div></section>
        </div>
        <div v-if="modal" class="platform-visit-modal-backdrop" @click.self="closeModal"><section ref="modalDialog" class="platform-visit-modal" role="dialog" aria-modal="true" aria-labelledby="visit-modal-purpose visit-modal-tenant" :aria-describedby="modalError ? 'visit-modal-description visit-modal-error' : 'visit-modal-description'" tabindex="-1"><button type="button" class="platform-visit-modal-close" aria-label="Tutup" @click="closeModal">×</button><p id="visit-modal-purpose" class="platform-eyebrow">{{ modal.kind === 'reschedule' ? 'Jadwal pengganti' : modal.kind === 'report' ? 'Laporan kunjungan' : modal.kind === 'follow-up' ? 'Tiket tindak lanjut' : 'Pembatalan kunjungan' }}</p><h2 id="visit-modal-tenant">{{ modal.visit.tenant }}</h2><p id="visit-modal-description">{{ modal.visit.type_label }} · {{ modal.visit.status_label }}</p><label v-if="modal.kind === 'reschedule'" class="platform-visit-field">Tanggal dan waktu pengganti<input id="visit-modal-date" v-model="modalDate" type="datetime-local" :aria-invalid="Boolean(fieldError('scheduled_at'))" :aria-describedby="fieldError('scheduled_at') ? 'visit-modal-date-error' : undefined" /><small v-if="fieldError('scheduled_at')" id="visit-modal-date-error" class="platform-visit-modal-error">{{ fieldError('scheduled_at') }}</small></label><template v-if="modal.kind === 'report'"><label class="platform-visit-field">Tujuan<textarea id="visit-report-objective" v-model="report.objective" rows="2" :aria-invalid="Boolean(fieldError('objective'))" :aria-describedby="fieldError('objective') ? 'visit-report-objective-error' : undefined"></textarea><small v-if="fieldError('objective')" id="visit-report-objective-error" class="platform-visit-modal-error">{{ fieldError('objective') }}</small></label><label class="platform-visit-field">Kegiatan<textarea id="visit-report-activities" v-model="report.activities" rows="3" placeholder="Satu kegiatan per baris" :aria-invalid="Boolean(fieldError('activities'))" :aria-describedby="fieldError('activities') ? 'visit-report-activities-error' : undefined"></textarea><small v-if="fieldError('activities')" id="visit-report-activities-error" class="platform-visit-modal-error">{{ fieldError('activities') }}</small></label><label class="platform-visit-field">Hasil<textarea id="visit-report-results" v-model="report.results" rows="3" placeholder="Satu hasil per baris" :aria-invalid="Boolean(fieldError('results'))" :aria-describedby="fieldError('results') ? 'visit-report-results-error' : undefined"></textarea><small v-if="fieldError('results')" id="visit-report-results-error" class="platform-visit-modal-error">{{ fieldError('results') }}</small></label><label class="platform-visit-field">Tindak lanjut<textarea id="visit-report-follow-up" v-model="report.follow_up" rows="2" :aria-invalid="Boolean(fieldError('follow_up'))" :aria-describedby="fieldError('follow_up') ? 'visit-report-follow-up-error' : undefined"></textarea><small v-if="fieldError('follow_up')" id="visit-report-follow-up-error" class="platform-visit-modal-error">{{ fieldError('follow_up') }}</small></label><label class="platform-visit-field">Dokumentasi<textarea id="visit-report-documentation" v-model="report.documentation" rows="2" :aria-invalid="Boolean(fieldError('documentation'))" :aria-describedby="fieldError('documentation') ? 'visit-report-documentation-error' : undefined"></textarea><small v-if="fieldError('documentation')" id="visit-report-documentation-error" class="platform-visit-modal-error">{{ fieldError('documentation') }}</small></label></template><template v-else-if="modal.kind === 'follow-up'"><label class="platform-visit-field">Ringkasan tiket<textarea id="visit-follow-up-subject" v-model="report.objective" rows="2" :aria-invalid="Boolean(fieldError('subject'))" :aria-describedby="fieldError('subject') ? 'visit-follow-up-subject-error' : undefined"></textarea><small v-if="fieldError('subject')" id="visit-follow-up-subject-error" class="platform-visit-modal-error">{{ fieldError('subject') }}</small></label><label class="platform-visit-field">Uraian tindak lanjut<textarea id="visit-follow-up-description" v-model="report.activities" rows="4" :aria-invalid="Boolean(fieldError('description'))" :aria-describedby="fieldError('description') ? 'visit-follow-up-description-error' : undefined"></textarea><small v-if="fieldError('description')" id="visit-follow-up-description-error" class="platform-visit-modal-error">{{ fieldError('description') }}</small></label><label class="platform-visit-field">Prioritas<select v-model="modalPriority"><option value="low">Rendah</option><option value="normal">Normal</option><option value="high">Tinggi</option><option value="urgent">Mendesak</option></select></label></template><label v-else class="platform-visit-field">{{ modal.kind === 'reschedule' ? 'Alasan perubahan' : 'Alasan pembatalan' }}<textarea id="visit-modal-reason" v-model="modalText" rows="4" :aria-invalid="Boolean(fieldError('reason'))" :aria-describedby="fieldError('reason') ? 'visit-modal-reason-error' : undefined"></textarea><small v-if="fieldError('reason')" id="visit-modal-reason-error" class="platform-visit-modal-error">{{ fieldError('reason') }}</small></label><p v-if="modalError" id="visit-modal-error" class="platform-visit-modal-error" role="alert">{{ modalError }}</p><div class="platform-visit-modal-actions"><button type="button" class="platform-visit-action is-quiet" @click="closeModal">Batal</button><button type="button" class="platform-visit-action is-primary" :disabled="busy" @click="submitModal">{{ busy ? 'Memproses…' : modal.kind === 'report' ? 'Simpan laporan' : modal.kind === 'follow-up' ? 'Buat tiket' : modal.kind === 'reschedule' ? 'Simpan jadwal' : 'Batalkan kunjungan' }}</button></div></section></div>
    </PlatformAppLayout>
</template>
