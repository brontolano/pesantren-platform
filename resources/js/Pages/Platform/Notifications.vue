<script setup>
import '../../../css/platform-notifications.css';
import { computed, ref } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import PlatformAppLayout from '@/Layouts/PlatformAppLayout.vue';
import PlatformIcon from '@/Components/Platform/PlatformIcon.vue';
import PlatformState from '@/Components/Platform/PlatformState.vue';
import { useDialogFocus } from '@/Shared/useDialogFocus';
import { usePlatformUrlFilterSync } from '@/Shared/usePlatformUrlFilterSync';

const props = defineProps({
    operator: Object,
    navigation: Array,
    legacyPanelUrl: String,
    activeTab: String,
    filters: Object,
    summary: Object,
    broadcasts: Object,
    maintenance: Object,
    permissions: Object,
    actions: Object,
});

const searchTerm = ref(props.filters?.q || '');
usePlatformUrlFilterSync(() => { searchTerm.value = props.filters?.q || ''; });
const loading = ref(false);
const requestError = ref(false);
const requestUnauthorized = ref(false);
const busy = ref(false);
const modal = ref(null);
const modalDialog = ref(null);
const modalNote = ref('');
const manualWhatsapp = ref('');
const confirmRecipient = ref(false);
const modalOpen = computed(() => Boolean(modal.value));
useDialogFocus(modalOpen, modalDialog, closeModal);

const isBroadcast = computed(() => props.activeTab === 'broadcasts');
const rows = computed(() => (isBroadcast.value ? props.broadcasts?.data : props.maintenance?.data) || []);
const currentStatus = computed(() => props.filters?.status || 'all');
const hasFilters = computed(() => currentStatus.value !== 'all' || Boolean(props.filters?.q));
const statusTabs = computed(() => isBroadcast.value
    ? [{ key: 'all', label: 'Semua', count: 'all' }, { key: 'draft', label: 'Draf', count: 'draft' }, { key: 'published', label: 'Terbit', count: 'published' }, { key: 'withdrawn', label: 'Ditarik', count: 'withdrawn' }]
    : [{ key: 'all', label: 'Semua', count: 'all' }, { key: 'draft', label: 'Draf', count: 'draft' }, { key: 'scheduled', label: 'Terjadwal', count: 'scheduled' }, { key: 'active', label: 'Berlangsung', count: 'active' }, { key: 'completed', label: 'Pulih', count: 'completed' }, { key: 'cancelled', label: 'Dibatalkan', count: 'cancelled' }]);

function go(status = currentStatus.value, q = searchTerm.value) {
    if (requestUnauthorized.value) return;
    loading.value = true;
    requestError.value = false;
    const url = isBroadcast.value ? props.actions.broadcasts : props.actions.maintenance;
    router.get(url, { status: status === 'all' ? undefined : status, q: q.trim() || undefined }, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
        onHttpException: handleHttpException,
        onNetworkError: handleNetworkError,
        onFinish: () => { loading.value = false; },
    });
}

function handleHttpException(response) {
    requestUnauthorized.value = [401, 403].includes(response.status);
    requestError.value = !requestUnauthorized.value;
    return false;
}

function handleNetworkError() { requestError.value = true; return false; }

function retry() { go(); }

function switchTab(tab) {
    if (requestUnauthorized.value) return;
    searchTerm.value = '';
    loading.value = true;
    requestError.value = false;
    router.get(tab === 'broadcasts' ? props.actions.broadcasts : props.actions.maintenance, {}, {
        preserveState: false,
        onHttpException: handleHttpException,
        onNetworkError: handleNetworkError,
        onFinish: () => { loading.value = false; },
    });
}

function clearFilters() {
    searchTerm.value = '';
    go('all', '');
}

function formatDate(value) {
    if (!value) return 'Belum dijadwalkan';
    const date = new Date(value);
    return Number.isNaN(date.getTime()) ? 'Belum ada data' : new Intl.DateTimeFormat('id-ID', { day: 'numeric', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' }).format(date);
}

function statusClass(value) { return `is-${value || 'unknown'}`; }

function openModal(kind, row) {
    modal.value = { kind, row };
    modalNote.value = '';
    manualWhatsapp.value = '';
    confirmRecipient.value = false;
}

function closeModal() {
    if (!busy.value) modal.value = null;
}

function performSimple(url, message) {
    if (busy.value || requestUnauthorized.value || !window.confirm(message)) return;
    busy.value = true;
    requestError.value = false;
    router.post(url, {}, {
        preserveScroll: true,
        onHttpException: handleHttpException,
        onNetworkError: handleNetworkError,
        onFinish: () => { busy.value = false; },
    });
}

function submitModal() {
    if (!modal.value || busy.value || requestUnauthorized.value) return;
    const { kind, row } = modal.value;
    let url = row.publish_url;
    let data = { manual_whatsapp: manualWhatsapp.value || undefined, confirm_recipient: confirmRecipient.value };

    if (kind === 'recover') {
        url = row.recover_url;
        data = { recovery_note: modalNote.value || undefined };
    }
    if (kind === 'cancel') {
        url = row.cancel_url;
        data = { cancellation_reason: modalNote.value };
    }
    if (kind === 'publish' && !confirmRecipient.value) return;
    if (kind === 'cancel' && !modalNote.value.trim()) return;

    busy.value = true;
    requestError.value = false;
    router.post(url, data, {
        preserveScroll: true,
        onHttpException: handleHttpException,
        onNetworkError: handleNetworkError,
        onFinish: () => { busy.value = false; modal.value = null; },
    });
}
</script>

<template>
    <Head title="Pusat Notifikasi" />
    <PlatformAppLayout :operator="operator" :navigation="navigation" :legacy-panel-url="legacyPanelUrl" breadcrumb-group="Dukungan & Komunikasi" breadcrumb-page="Pusat Notifikasi">
        <div class="platform-content platform-notifications-page">
            <section class="platform-page-heading platform-notifications-heading">
                <div><p class="platform-eyebrow">Komunikasi / pusat kendali</p><h1>Pusat Notifikasi</h1><p>Siapkan pengumuman dan jadwal layanan dengan penerima, kanal, dan jejak delivery yang jelas.</p></div>
                <a v-if="!requestUnauthorized" class="platform-notification-create" :href="isBroadcast ? actions.create_broadcast : actions.create_maintenance"><PlatformIcon name="plus" /><span>{{ isBroadcast ? 'Buat broadcast' : 'Buat jadwal' }}</span></a>
            </section>

            <nav v-if="!requestUnauthorized" class="platform-notification-tabs" aria-label="Jenis notifikasi">
                <a :href="actions.broadcasts" :class="{ 'is-active': isBroadcast }" :aria-current="isBroadcast ? 'page' : undefined"><PlatformIcon name="bell" /><span>Pesan Broadcast</span><b>{{ isBroadcast ? summary.all : ' ' }}</b></a>
                <a :href="actions.maintenance" :class="{ 'is-active': !isBroadcast }" :aria-current="!isBroadcast ? 'page' : undefined"><PlatformIcon name="calendar" /><span>Jadwal Pemeliharaan</span><b>{{ !isBroadcast ? summary.all : ' ' }}</b></a>
            </nav>

            <PlatformState v-if="requestUnauthorized" class="platform-panel" variant="unauthorized" title="Akses notifikasi pusat tidak tersedia" message="Sesi atau izin Anda tidak lagi memberi akses. Data notifikasi disembunyikan." />
            <section v-if="!requestUnauthorized" class="platform-notification-stats" aria-label="Ringkasan pusat notifikasi">
                <div class="platform-notification-stat"><span class="is-green"><PlatformIcon name="bell" /></span><div><small>Total</small><strong>{{ summary.all }}</strong></div></div>
                <div class="platform-notification-stat"><span class="is-amber"><PlatformIcon name="edit" /></span><div><small>{{ isBroadcast ? 'Draf' : 'Terjadwal' }}</small><strong>{{ isBroadcast ? summary.draft : summary.scheduled }}</strong></div></div>
                <div class="platform-notification-stat"><span class="is-blue"><PlatformIcon name="activity" /></span><div><small>{{ isBroadcast ? 'Terbit' : 'Berlangsung' }}</small><strong>{{ isBroadcast ? summary.published : summary.active }}</strong></div></div>
                <div class="platform-notification-stat"><span class="is-muted"><PlatformIcon name="check" /></span><div><small>{{ isBroadcast ? 'Ditarik' : 'Pulih' }}</small><strong>{{ isBroadcast ? summary.withdrawn : summary.completed }}</strong></div></div>
            </section>

            <section v-if="!requestUnauthorized" class="platform-panel platform-notifications-panel">
                <div class="platform-panel-header platform-notifications-panel-header"><div><p class="platform-eyebrow">{{ isBroadcast ? 'Riwayat pesan' : 'Kalender layanan' }}</p><h2>{{ isBroadcast ? 'Pesan broadcast' : 'Jadwal pemeliharaan' }}</h2><p>{{ isBroadcast ? 'Pratinjau sebelum terbit. Delivery setiap kanal tetap tercatat terpisah.' : 'Pengumuman hanya dikirim kepada pengguna layanan yang terdampak.' }}</p></div><form class="platform-notification-search" role="search" @submit.prevent="go()"><PlatformIcon name="search" /><label class="platform-sr-only" for="notification-search">Cari notifikasi</label><input id="notification-search" v-model="searchTerm" type="search" :placeholder="isBroadcast ? 'Cari judul atau isi pesan' : 'Cari judul atau layanan'" /><button v-if="searchTerm" type="button" aria-label="Hapus pencarian" @click="clearFilters">×</button></form></div>
                <div class="platform-notifications-toolbar"><div class="platform-notifications-status-tabs" role="group" :aria-label="isBroadcast ? 'Filter status broadcast' : 'Filter status pemeliharaan'"><button v-for="tab in statusTabs" :key="tab.key" type="button" :aria-pressed="currentStatus === tab.key" :class="{ 'is-active': currentStatus === tab.key }" @click="go(tab.key)">{{ tab.label }} <span>{{ summary[tab.count] ?? 0 }}</span></button></div><span v-if="loading" class="platform-notification-loading" role="status">Memuat…</span></div>

                <PlatformState v-if="loading && !rows.length" variant="loading" title="Memuat data notifikasi" message="Mengambil pesan dan jadwal layanan." />
                <PlatformState v-else-if="requestError && !rows.length" variant="error" title="Data notifikasi gagal dimuat" message="Periksa koneksi lalu coba lagi. Data tersimpan tidak berubah."><template #action><button type="button" class="platform-notification-empty-action" @click="retry">Coba lagi</button></template></PlatformState>
                <template v-else>
                    <PlatformState v-if="loading && rows.length" compact variant="loading" title="Memperbarui daftar" message="Daftar notifikasi sedang dimuat." />
                    <PlatformState v-else-if="requestError && rows.length" compact variant="stale" title="Pembaruan gagal" message="Daftar menampilkan data terakhir yang berhasil dimuat." />
                    <div v-if="rows.length" class="platform-notification-list">
                        <article v-for="row in rows" :key="row.id" class="platform-notification-row">
                            <div class="platform-notification-main">
                                <span class="platform-notification-icon" :class="isBroadcast ? 'is-broadcast' : 'is-maintenance'"><PlatformIcon :name="isBroadcast ? 'bell' : 'calendar'" /></span>
                                <div class="platform-notification-content">
                                    <div class="platform-notification-title-line"><h3>{{ row.title }}</h3><span class="platform-notification-status" :class="statusClass(row.status)"><i></i>{{ row.status_label }}</span></div>
                                    <p v-if="!isBroadcast" class="platform-notification-service">{{ row.service_label }} · {{ row.target }}</p>
                                    <p v-else class="platform-notification-service">{{ row.target }} · {{ row.priority_label }}</p>
                                    <p class="platform-notification-meta">{{ isBroadcast ? row.channels?.join(' · ') + (row.ends_at ? ' · Berlaku sampai ' + formatDate(row.ends_at) : ' · Tanpa batas waktu') : formatDate(row.starts_at) + (row.ends_at ? ' — ' + formatDate(row.ends_at) : '') }}<template v-if="isBroadcast"> · {{ row.delivery_count }} delivery · {{ row.delivery_processing_count }} diproses · {{ row.delivery_sent_count }} terkirim · {{ row.delivery_failed_count }} gagal · {{ row.read_count }} dibaca</template><span v-else-if="row.delivery_count"> · {{ row.delivery_count }} delivery</span></p>
                                    <p v-if="isBroadcast" class="platform-notification-delivery">Antrean pengiriman: {{ row.delivery_dispatch_status_label }}<span v-if="row.delivery_dispatch_completed_at"> · {{ formatDate(row.delivery_dispatch_completed_at) }}</span></p>
                                    <ul v-if="isBroadcast && row.delivery_channels?.length" class="platform-notification-channel-list"><li v-for="channel in row.delivery_channels" :key="channel.channel"><strong>{{ channel.label }}</strong>: {{ channel.delivery_count }} tercatat, {{ channel.processing_count }} diproses, {{ channel.sent_count }} terkirim, {{ channel.failed_count }} gagal<span v-if="channel.read_count !== null">, {{ channel.read_count }} dibaca</span></li></ul>
                                    <p v-if="isBroadcast && row.internal_note" class="platform-notification-internal-note"><strong>Catatan internal:</strong> {{ row.internal_note }}</p>
                                </div>
                            </div>
                            <div class="platform-notification-row-actions"><a v-if="row.edit_url && ((isBroadcast && row.status === 'draft') || (!isBroadcast && ['draft', 'scheduled'].includes(row.status)))" :href="row.edit_url" class="platform-notification-action is-quiet"><PlatformIcon name="edit" /> Edit</a><button v-if="isBroadcast && row.status === 'draft'" type="button" class="platform-notification-action is-primary" @click="openModal('publish', row)"><PlatformIcon name="arrow" /> Terbitkan</button><button v-if="isBroadcast && row.status === 'published' && row.retryable_failed_count && !row.retry_dispatch_available" type="button" class="platform-notification-action is-primary" @click="performSimple(row.retry_url, 'Coba kirim ulang delivery yang gagal? Delivery yang sudah berhasil tidak akan dikirim ulang.')">Coba kirim ulang ({{ row.retryable_failed_count }})</button><button v-if="isBroadcast && row.status === 'published' && row.retry_dispatch_available" type="button" class="platform-notification-action is-primary" @click="performSimple(row.retry_url, 'Worker gagal. Jalankan ulang pengiriman yang belum selesai?')">Ulangi pengiriman</button><button v-if="isBroadcast && row.status === 'published'" type="button" class="platform-notification-action is-warning" @click="performSimple(row.withdraw_url, 'Tarik pesan ini dari kotak masuk?')">Tarik terbitan</button><button v-if="!isBroadcast && row.status === 'draft'" type="button" class="platform-notification-action is-primary" @click="performSimple(row.schedule_url, 'Umumkan jadwal pemeliharaan ini?')">Umumkan jadwal</button><button v-if="!isBroadcast && row.status === 'scheduled'" type="button" class="platform-notification-action is-primary" @click="performSimple(row.start_url, 'Tandai pemeliharaan ini sedang berlangsung?')"><PlatformIcon name="play" /> Mulai</button><button v-if="!isBroadcast && row.status === 'active'" type="button" class="platform-notification-action is-primary" @click="openModal('recover', row)"><PlatformIcon name="check" /> Tandai pulih</button><button v-if="!isBroadcast && ['draft', 'scheduled', 'active'].includes(row.status)" type="button" class="platform-notification-action is-danger" @click="openModal('cancel', row)">Batalkan</button></div>
                        </article>
                    </div>
                    <PlatformState v-else :variant="hasFilters ? 'no-results' : 'empty'" :title="hasFilters ? 'Tidak ada data yang cocok' : (isBroadcast ? 'Belum ada pesan broadcast' : 'Belum ada jadwal pemeliharaan')" :message="hasFilters ? 'Ubah atau hapus filter untuk melihat data lain.' : 'Buat item pertama dari tombol di kanan atas.'"><template #action><button v-if="hasFilters" type="button" class="platform-notification-empty-action" @click="clearFilters">Hapus filter</button></template></PlatformState>
                    <div v-if="rows.length && (isBroadcast ? broadcasts : maintenance)?.last_page > 1" class="platform-notifications-pagination"><span>Halaman {{ (isBroadcast ? broadcasts : maintenance).current_page }} dari {{ (isBroadcast ? broadcasts : maintenance).last_page }}</span><div><a v-if="(isBroadcast ? broadcasts : maintenance).prev_page_url" :href="(isBroadcast ? broadcasts : maintenance).prev_page_url">Sebelumnya</a><a v-if="(isBroadcast ? broadcasts : maintenance).next_page_url" :href="(isBroadcast ? broadcasts : maintenance).next_page_url">Berikutnya</a></div></div>
                </template>
            </section>
        </div>

        <div v-if="modal" class="platform-notification-modal-backdrop" @click.self="closeModal"><section ref="modalDialog" class="platform-notification-modal" role="dialog" aria-modal="true" :aria-labelledby="`notification-modal-${modal.kind}`" tabindex="-1"><button type="button" class="platform-notification-modal-close" aria-label="Tutup" @click="closeModal">×</button><p class="platform-eyebrow">{{ modal.kind === 'publish' ? 'Konfirmasi penerima' : modal.kind === 'recover' ? 'Catatan pemulihan' : 'Alasan pembatalan' }}</p><h2 :id="`notification-modal-${modal.kind}`">{{ modal.row.title }}</h2><template v-if="modal.kind === 'publish'"><p><strong>{{ modal.row.target }}</strong> · {{ modal.row.priority_label }} · {{ modal.row.channels?.join(' · ') }}</p><p class="platform-notification-preview">{{ modal.row.body }}</p><p>{{ modal.row.ends_at ? 'Berlaku sampai ' + formatDate(modal.row.ends_at) : 'Tidak memiliki tanggal kedaluwarsa.' }} Pengiriman antrean dihentikan setelah batas waktu; pesan eksternal yang sudah terkirim tidak dapat ditarik.</p></template><p v-else>{{ modal.kind === 'recover' ? 'Catatan ini dikirim bersama pembaruan layanan pulih.' : 'Pembatalan perlu alasan agar riwayat operasional tetap jelas.' }}</p><label v-if="modal.kind === 'publish'" class="platform-notification-field">Nomor WhatsApp tambahan (opsional)<input v-model="manualWhatsapp" type="tel" maxlength="24" placeholder="Tidak disimpan setelah pengiriman" /></label><label v-if="modal.kind !== 'publish'" class="platform-notification-field">{{ modal.kind === 'recover' ? 'Catatan pemulihan' : 'Alasan pembatalan' }}<textarea v-model="modalNote" rows="4" :required="modal.kind === 'cancel'"></textarea></label><label v-if="modal.kind === 'publish'" class="platform-notification-check"><input v-model="confirmRecipient" type="checkbox" /> <span>Saya sudah memeriksa isi pesan dan memastikan penerima bersedia menerima pesan ini.</span></label><div class="platform-notification-modal-actions"><button type="button" class="platform-notification-action is-quiet" @click="closeModal">Batal</button><button type="button" class="platform-notification-action is-primary" :disabled="busy || (modal.kind === 'publish' && !confirmRecipient) || (modal.kind === 'cancel' && !modalNote.trim())" @click="submitModal">{{ busy ? 'Memproses…' : modal.kind === 'publish' ? 'Terbitkan' : modal.kind === 'recover' ? 'Tandai pulih' : 'Batalkan jadwal' }}</button></div></section></div>
    </PlatformAppLayout>
</template>
