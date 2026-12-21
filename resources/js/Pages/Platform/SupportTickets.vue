<script setup>
import '../../../css/platform-support.css';
import { computed, ref, watch } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import PlatformAppLayout from '@/Layouts/PlatformAppLayout.vue';
import PlatformIcon from '@/Components/Platform/PlatformIcon.vue';
import PlatformState from '@/Components/Platform/PlatformState.vue';
import { usePlatformUrlFilterSync } from '@/Shared/usePlatformUrlFilterSync';

const props = defineProps({ operator: Object, navigation: Array, legacyPanelUrl: String, filters: Object, summary: Object, tickets: Array, selected: Object, staff: Array, actions: Object });
const searchTerm = ref(props.filters?.q || '');
usePlatformUrlFilterSync(() => { searchTerm.value = props.filters?.q || ''; });
const loading = ref(false);
const requestError = ref(false);
const requestUnauthorized = ref(false);
const saving = ref(false);
const startingContentAccess = ref(false);
const contentReason = ref('');
const contentAccessError = ref('');
const replyBody = ref('');
const internalNote = ref(false);
const status = ref('open');
const priority = ref('normal');
const category = ref('teknis');
const assignedTo = ref('');
const hasFilters = computed(() => Boolean(props.filters?.q) || (props.filters?.status || 'all') !== 'all');
const statusTabs = [{ key: 'all', label: 'Semua', count: 'all' }, { key: 'open', label: 'Terbuka', count: 'open' }, { key: 'waiting', label: 'Menunggu', count: 'waiting' }, { key: 'closed', label: 'Selesai', count: 'closed' }];

watch(() => props.selected?.id, syncForm, { immediate: true });
watch(() => props.selected?.content_access, (granted) => {
    if (granted) {
        contentReason.value = '';
        contentAccessError.value = '';
    }
});
function syncForm() { status.value = props.selected?.status || 'open'; priority.value = props.selected?.priority || 'normal'; category.value = props.selected?.category || 'teknis'; assignedTo.value = props.selected?.assigned_to_user_id || ''; replyBody.value = ''; internalNote.value = false; contentReason.value = ''; contentAccessError.value = ''; }
function handleHttpException(response) {
    requestUnauthorized.value = [401, 403].includes(response.status);
    requestError.value = !requestUnauthorized.value;
    return false;
}
function handleNetworkError() { requestError.value = true; return false; }
function go(statusFilter = props.filters?.status || 'all', q = searchTerm.value, ticket = props.selected?.id) {
    if (requestUnauthorized.value) return;
    loading.value = true;
    requestError.value = false;
    router.get(props.actions.index, { status: statusFilter === 'all' ? undefined : statusFilter, q: q.trim() || undefined, ticket: ticket || undefined }, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
        onHttpException: handleHttpException,
        onNetworkError: handleNetworkError,
        onFinish: () => { loading.value = false; },
    });
}
function selectTicket(ticket) { go(props.filters?.status || 'all', searchTerm.value, ticket.id); }
function clearFilters() { searchTerm.value = ''; go('all', '', props.selected?.id); }
function retry() { go(); }
function formatDate(value) { if (!value) return 'Belum ada data'; const date = new Date(value); return Number.isNaN(date.getTime()) ? 'Belum ada data' : new Intl.DateTimeFormat('id-ID', { day: 'numeric', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' }).format(date); }
function statusClass(value) { return `is-${value || 'unknown'}`; }
 function updateTicket() { if (!props.selected || saving.value || requestUnauthorized.value) return; saving.value = true; requestError.value = false; router.post(`${props.actions.update_base}/${props.selected.id}/update`, { status: status.value, priority: priority.value, category: category.value, assigned_to_user_id: assignedTo.value || null }, { preserveScroll: true, onHttpException: handleHttpException, onNetworkError: handleNetworkError, onFinish: () => { saving.value = false; } }); }
function requestContentAccess() {
    if (!props.selected?.can_request_content_access || startingContentAccess.value || contentReason.value.trim().length < 20) return;
    startingContentAccess.value = true;
    contentAccessError.value = '';
    router.post(`${props.actions.content_access_base}/${props.selected.id}/content-access`, { reason: contentReason.value.trim() }, {
        preserveScroll: true,
        onHttpException: handleHttpException,
        onNetworkError: handleNetworkError,
        onError: (errors) => { contentAccessError.value = errors.reason?.[0] || 'Akses isi tiket belum dapat diaktifkan.'; },
        onFinish: () => { startingContentAccess.value = false; },
    });
}
function reply() { if (!props.selected || saving.value || requestUnauthorized.value || !replyBody.value.trim()) return; saving.value = true; requestError.value = false; router.post(`${props.actions.reply_base}/${props.selected.id}/reply`, { body: replyBody.value, internal_note: internalNote.value }, { preserveScroll: true, onHttpException: handleHttpException, onNetworkError: handleNetworkError, onFinish: () => { saving.value = false; } }); }
</script>

<template>
    <Head title="Tiket Sistem" />
    <PlatformAppLayout :operator="operator" :navigation="navigation" :legacy-panel-url="legacyPanelUrl" breadcrumb-group="Dukungan & Komunikasi" breadcrumb-page="Tiket Sistem">
        <div class="platform-content platform-support-page">
            <section class="platform-page-heading platform-support-heading"><div><p class="platform-eyebrow">Operasional / dukungan</p><h1>Tiket Sistem</h1><p>Satukan laporan pengguna, gangguan otomatis, dan tindak lanjut kunjungan dalam satu ruang kerja yang bisa ditelusuri.</p></div><div class="platform-support-heading-note"><PlatformIcon name="ticket" /><span>Catatan internal tidak terlihat oleh mitra</span></div></section>
            <section v-if="!requestUnauthorized" class="platform-support-stats" aria-label="Ringkasan tiket"><div class="platform-support-stat"><span class="is-blue"><PlatformIcon name="ticket" /></span><div><small>Semua kasus</small><strong>{{ summary.all }}</strong></div></div><div class="platform-support-stat"><span class="is-green"><PlatformIcon name="activity" /></span><div><small>Terbuka</small><strong>{{ summary.open }}</strong></div></div><div class="platform-support-stat"><span class="is-amber"><PlatformIcon name="clock" /></span><div><small>Menunggu</small><strong>{{ summary.waiting }}</strong></div></div><div class="platform-support-stat"><span class="is-muted"><PlatformIcon name="check" /></span><div><small>Selesai</small><strong>{{ summary.closed }}</strong></div></div></section>
            <PlatformState v-if="requestUnauthorized" class="platform-panel platform-support-access-state" variant="unauthorized" title="Akses ke tiket pusat tidak tersedia" message="Sesi atau izin Anda tidak lagi memberi akses. Data tiket disembunyikan." />
            <section v-if="!requestUnauthorized" class="platform-panel platform-support-workspace">
                <div class="platform-support-list-panel">
                    <div class="platform-support-list-header">
                        <div><p class="platform-eyebrow">Antrean dukungan</p><h2>Kasus masuk</h2></div>
                        <form class="platform-support-search" role="search" @submit.prevent="go()">
                            <PlatformIcon name="search" />
                            <label class="platform-sr-only" for="support-search">Cari tiket</label>
                            <input id="support-search" v-model="searchTerm" type="search" placeholder="Cari nomor tiket atau mitra" />
                            <button v-if="searchTerm" type="button" aria-label="Hapus pencarian" @click="clearFilters">×</button>
                        </form>
                    </div>
                    <div class="platform-support-status-tabs" role="group" aria-label="Filter status tiket">
                        <button v-for="tab in statusTabs" :key="tab.key" type="button" :aria-pressed="(filters.status || 'all') === tab.key" :class="{ 'is-active': (filters.status || 'all') === tab.key }" @click="go(tab.key)">{{ tab.label }} <span>{{ summary[tab.count] }}</span></button>
                    </div>
                    <PlatformState v-if="loading && !tickets?.length" variant="loading" title="Memuat antrean tiket" message="Mengambil daftar kasus dukungan." />
                    <PlatformState v-else-if="requestError && !tickets?.length" variant="error" title="Antrean gagal dimuat" message="Periksa koneksi lalu coba lagi. Data tiket tidak berubah."><template #action><button type="button" class="platform-support-save" @click="retry">Coba lagi</button></template></PlatformState>
                    <template v-else>
                        <PlatformState v-if="loading && tickets?.length" compact variant="loading" title="Memperbarui antrean" message="Daftar tiket sedang dimuat." />
                        <PlatformState v-else-if="requestError && tickets?.length" compact variant="stale" title="Pembaruan gagal" message="Daftar menampilkan data terakhir yang berhasil dimuat." />
                        <div v-if="tickets?.length" class="platform-support-ticket-list">
                            <button v-for="ticket in tickets" :key="ticket.id" type="button" class="platform-support-ticket-card" :class="{ 'is-selected': selected?.id === ticket.id }" @click="selectTicket(ticket)">
                                <span class="platform-support-ticket-top"><small>{{ ticket.ticket_number }}</small><span class="platform-support-status" :class="statusClass(ticket.status)"><i></i>{{ ticket.status_label }}</span></span>
                                <strong>Kasus {{ ticket.category }}</strong><span>{{ ticket.tenant }}</span>
                                <small>{{ ticket.assigned_to || 'Belum ditugaskan' }} · {{ formatDate(ticket.last_activity_at) }}</small>
                            </button>
                        </div>
                        <PlatformState v-else :variant="hasFilters ? 'no-results' : 'empty'" :title="hasFilters ? 'Tiket tidak ditemukan' : 'Belum ada kasus dukungan'" :message="hasFilters ? 'Ubah atau hapus filter untuk melihat antrean lain.' : 'Kasus dukungan yang masuk akan muncul di sini.'"><template #action><button v-if="hasFilters" type="button" class="platform-support-save" @click="clearFilters">Hapus filter</button></template></PlatformState>
                    </template>
                </div>
                <div class="platform-support-detail-panel"><template v-if="selected"><header class="platform-support-detail-header"><div><p class="platform-eyebrow">{{ selected.ticket_number }} · {{ selected.tenant }}</p><h2>{{ selected.content_access ? selected.subject : 'Konten tiket dilindungi' }}</h2><p>Dampak: {{ selected.impact_label }} · {{ selected.reply_count }} balasan</p></div><span class="platform-support-status" :class="statusClass(selected.status)"><i></i>{{ selected.status_label }}</span></header><div class="platform-support-detail-controls"><label>Penanggung jawab<select v-model="assignedTo"><option value="">Belum ditugaskan</option><option v-for="person in staff" :key="person.id" :value="person.id">{{ person.name }}</option></select></label><label>Kategori<select v-model="category"><option value="akun">Akun dan akses</option><option value="website">Website pesantren</option><option value="modul">Fitur atau modul</option><option value="teknis">Gangguan teknis</option><option value="lainnya">Lainnya</option></select></label><label>Status<select v-model="status"><option value="open">Terbuka</option><option value="waiting">Menunggu</option><option value="closed">Selesai</option></select></label><label>Prioritas<select v-model="priority"><option value="low">Rendah</option><option value="normal">Normal</option><option value="high">Tinggi</option><option value="urgent">Mendesak</option></select></label><button type="button" class="platform-support-save" :disabled="saving" @click="updateTicket">{{ saving ? 'Menyimpan…' : 'Simpan perubahan' }}</button></div>
                    <section v-if="!selected.content_access" class="platform-support-content-gate" aria-labelledby="support-content-gate-title"><PlatformIcon name="shield" /><div><h3 id="support-content-gate-title">Isi tiket dibatasi per petugas</h3><p>Isi dan lampiran hanya tersedia bagi petugas yang ditugaskan setelah grant baca-saja dengan alasan, step-up kata sandi, dan audit. Data operasional tenant di luar tiket tetap tertutup.</p><p v-if="selected.content_access_unavailable">Kasus pusat/tamu belum memiliki konteks tenant untuk grant konten. Isi tetap disembunyikan.</p><p v-else-if="selected.content_access_requires_approval">Kontrak tenant mewajibkan persetujuan admin. Alur persetujuan belum tersedia, jadi konten tiket tidak dapat dibuka.</p><p v-else-if="selected.active_grant_for_other_scope">Akhiri grant dukungan yang sedang aktif dari banner sebelum meminta grant untuk kasus ini.</p><p v-else-if="!selected.can_request_content_access">Tugaskan tiket kepada akun Anda, simpan perubahan, lalu minta akses sesuai kebutuhan penanganan.</p><form v-else class="platform-support-content-form" @submit.prevent="requestContentAccess"><label for="support-content-reason">Alasan akses (20–500 karakter)</label><textarea id="support-content-reason" v-model="contentReason" rows="3" maxlength="500" minlength="20" required :aria-invalid="Boolean(contentAccessError)" :aria-describedby="contentAccessError ? 'support-content-help support-content-error' : 'support-content-help'" placeholder="Jelaskan pemeriksaan yang perlu dilakukan pada tiket ini."></textarea><small id="support-content-help">Jelaskan tindakan teknis yang diperlukan. Jangan masukkan nama santri, kontak pribadi, kata sandi, token/API key, atau salinan isi tiket. Alasan disimpan terenkripsi; audit hanya mencatat ID dan tindakan. Step-up meminta kata sandi saat ini. Akses berakhir maksimal 30 menit atau saat tiket ditutup/dipindahkan.</small><small v-if="contentAccessError" id="support-content-error" class="platform-field-error" role="alert">{{ contentAccessError }}</small><button type="submit" class="platform-support-save" :disabled="startingContentAccess || contentReason.trim().length < 20">{{ startingContentAccess ? 'Mengaktifkan…' : 'Aktifkan akses 30 menit' }}</button></form></div></section>
                    <template v-else><div class="platform-support-description"><small>Deskripsi kasus</small><p>{{ selected.description }}</p></div><section class="platform-support-history" aria-labelledby="support-status-history-title"><div><h3 id="support-status-history-title">Riwayat status</h3><small>Jejak transisi status tiket · terbaru lebih dulu</small></div><ol v-if="selected.status_changes?.length"><li v-for="change in selected.status_changes" :key="change.id"><strong v-if="change.event_type === 'baseline'">{{ change.event_type_label }}: {{ change.to_status_label }} · {{ change.actor_name }}</strong><strong v-else-if="change.event_type === 'created'">{{ change.event_type_label }} · {{ change.to_status_label }}</strong><strong v-else>{{ change.from_status_label }} → {{ change.to_status_label }}</strong><span v-if="change.event_type !== 'baseline'">{{ change.actor_name }} · {{ formatDate(change.created_at) }}</span><span v-else>{{ formatDate(change.created_at) }}</span></li></ol><p v-else>Riwayat status belum tersedia.</p></section><div v-if="selected.attachments?.length" class="platform-support-attachments"><small>Lampiran</small><a v-for="attachment in selected.attachments" :key="attachment.id" :href="attachment.url" target="_blank" rel="noopener"><PlatformIcon name="link" /> {{ attachment.name }}</a></div><div class="platform-support-thread" aria-label="Percakapan kasus"><article v-for="replyItem in selected.replies" :key="replyItem.id" class="platform-support-message" :class="{ 'is-internal': replyItem.is_internal }"><div><strong>{{ replyItem.author_name }}</strong><span v-if="replyItem.is_internal"> · Catatan internal</span><time>{{ formatDate(replyItem.created_at) }}</time></div><p>{{ replyItem.body }}</p></article><div v-if="!selected.replies?.length" class="platform-support-thread-empty">Belum ada balasan.</div></div><form class="platform-support-reply" @submit.prevent="reply"><label for="support-reply">Balas atau catat tindak lanjut</label><textarea id="support-reply" v-model="replyBody" rows="4" maxlength="10000" placeholder="Tulis informasi yang membantu menyelesaikan kasus ini."></textarea><label class="platform-support-check"><input v-model="internalNote" type="checkbox" /> <span>Catatan internal (tidak terlihat oleh tenant)</span></label><div><button type="submit" class="platform-support-save" :disabled="saving || !replyBody.trim()">{{ saving ? 'Mengirim…' : 'Kirim' }}</button></div></form></template></template><div v-else class="platform-support-detail-empty"><PlatformIcon name="ticket" /><h2>Pilih kasus dukungan</h2><p>Metadata kasus tampil di sini; isi memerlukan grant terbatas.</p></div></div>
            </section>
        </div>
    </PlatformAppLayout>
</template>
