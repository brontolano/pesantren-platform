<script setup>
import '../../../css/platform-media.css';
import { computed, ref, watch } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import PlatformAppLayout from '@/Layouts/PlatformAppLayout.vue';
import PlatformIcon from '@/Components/Platform/PlatformIcon.vue';
import PlatformState from '@/Components/Platform/PlatformState.vue';
import { usePlatformUrlFilterSync } from '@/Shared/usePlatformUrlFilterSync';
import { uploadWithProgress } from '@/Support/platformUpload';

const props = defineProps({ operator: Object, navigation: Array, legacyPanelUrl: String, filters: Object, summary: Object, media: Object, permissions: Object, actions: Object });
const search = ref(props.filters.q || '');
usePlatformUrlFilterSync(() => { search.value = props.filters.q || ''; });
const uploadInput = ref(null);
const uploadAlt = ref('');
const isUploading = ref(false);
const uploadProgress = ref(0);
const canRetry = ref(false);
const uploadError = ref('');
const savingId = ref(null);
const mediaRows = ref([...(props.media?.data || [])]);
const loading = ref(false);
const requestError = ref(false);
const activeKind = computed(() => props.filters.kind || 'all');
const activeStatus = computed(() => props.filters.status || 'all');
const rows = computed(() => mediaRows.value);
const hasFilters = computed(() => activeKind.value !== 'all' || activeStatus.value !== 'all' || Boolean(props.filters?.q));
const kinds = [{ key: 'all', label: 'Semua' }, { key: 'image', label: 'Gambar' }, { key: 'document', label: 'Dokumen' }, { key: 'audio', label: 'Audio' }, { key: 'video', label: 'Video' }];

watch(() => props.media?.data, (items) => { mediaRows.value = [...(items || [])]; });

function filter(kind = activeKind.value, status = activeStatus.value, q = search.value) {
    loading.value = true; requestError.value = false;
    router.get('/platform/central-media-files', { kind: kind === 'all' ? undefined : kind, status: status === 'all' ? undefined : status, q: q.trim() || undefined }, { preserveState: true, preserveScroll: true, replace: true, onHttpException: () => { requestError.value = true; return false; }, onNetworkError: () => { requestError.value = true; return false; }, onFinish: () => { loading.value = false; } });
}

function retry() { filter(); }
function clearFilters() { search.value = ''; filter('all', 'all', ''); }

function formatDate(value) {
    if (!value) return 'Belum ada data';
    const date = new Date(value);
    return Number.isNaN(date.getTime()) ? 'Belum ada data' : new Intl.DateTimeFormat('id-ID', { day: 'numeric', month: 'short', year: 'numeric' }).format(date);
}

function iconFor(kind) { return kind === 'image' ? 'book' : kind === 'audio' ? 'activity' : kind === 'video' ? 'arrow' : 'layers'; }
function statusClass(status) { return status === 'ready' ? 'is-ready' : status === 'scanning' ? 'is-scanning' : 'is-rejected'; }

async function upload() {
    const file = uploadInput.value?.files?.[0];
    if (!file || isUploading.value || !props.permissions.write) return;
    isUploading.value = true; canRetry.value = false; uploadProgress.value = 0; uploadError.value = '';
    try {
        const data = await uploadWithProgress({ url: props.actions.upload, file, fields: { alt_text: uploadAlt.value }, onProgress: (value) => { uploadProgress.value = value; } });
        mediaRows.value = [data, ...mediaRows.value.filter((item) => item.id !== data.id)]; uploadAlt.value = ''; if (uploadInput.value) uploadInput.value.value = '';
    } catch (error) { canRetry.value = true; uploadError.value = error.message || 'Upload media belum berhasil.'; } finally { isUploading.value = false; }
}

function saveAlt(item) {
    if (!props.permissions.write || savingId.value === item.id) return;
    savingId.value = item.id;
    router.patch(`/platform/central-media-files/${item.id}`, { alt_text: item.alt_text || '' }, { preserveScroll: true, onFinish: () => { savingId.value = null; } });
}
</script>

<template>
    <Head title="Pustaka Media" />
    <PlatformAppLayout :operator="operator" :navigation="navigation" :legacy-panel-url="legacyPanelUrl" breadcrumb-group="AI & Konten" breadcrumb-page="Pustaka Media">
        <div class="platform-content platform-media-page">
            <section class="platform-page-heading platform-media-heading"><div><p class="platform-eyebrow">AI &amp; Konten · Blog Pusat</p><h1>Pustaka Media</h1><p>Satu ruang untuk menyimpan gambar, dokumen, audio, dan video pusat. File tetap privat sampai dipakai versi publik.</p></div><div class="platform-media-heading-actions"><a class="platform-media-back" :href="actions.list"><PlatformIcon name="book" />Kembali ke Blog Pusat</a></div></section>
            <nav class="platform-subnav-links" aria-label="Area media pusat">
                <a href="/platform/central-media-files" class="is-active" aria-current="page">Pustaka Media</a>
                <a v-if="permissions.write" :href="actions.failed_uploads">Upload Gagal<span v-if="summary.failed_uploads"> ({{ summary.failed_uploads }})</span></a>
                <a v-if="permissions.settings" :href="actions.settings">Kuota Media</a>
            </nav>
            <section class="platform-media-stats"><div><span class="is-green"><PlatformIcon name="layers" /></span><small>Total file</small><strong>{{ summary.all }}</strong></div><div><span class="is-teal"><PlatformIcon name="check" /></span><small>Siap dipakai</small><strong>{{ summary.ready }}</strong></div><div><span class="is-gold"><PlatformIcon name="clock" /></span><small>Sedang dipindai</small><strong>{{ summary.scanning }}</strong></div><div><span class="is-blue"><PlatformIcon name="link" /></span><small>Dipakai artikel</small><strong>{{ summary.used }}</strong></div></section>
            <section v-if="permissions.write" class="platform-panel platform-media-upload"><div><p class="platform-eyebrow">Tambahkan media</p><h2>Unggah ke Pustaka Media Pusat</h2><p>Validasi MIME, ukuran, quota, dan scanner tetap dilakukan di server.</p></div><div class="platform-media-upload-controls"><label class="platform-media-alt"><span>Teks alternatif opsional</span><input v-model="uploadAlt" type="text" maxlength="500" placeholder="Untuk gambar informatif" /></label><label class="platform-media-upload-button"><input ref="uploadInput" type="file" :disabled="isUploading" @change="upload" /> <PlatformIcon name="plus" />{{ isUploading ? `Mengunggah ${uploadProgress}%` : 'Pilih file' }}</label></div><div v-if="isUploading || uploadError" class="platform-upload-progress" role="status" aria-live="polite"><div><span>Progress upload</span><strong>{{ uploadProgress }}%</strong></div><progress max="100" :value="uploadProgress">{{ uploadProgress }}%</progress></div><div v-if="uploadError" class="platform-media-upload-feedback"><p class="platform-media-upload-error" role="alert">{{ uploadError }}</p><button v-if="canRetry" type="button" class="platform-upload-retry" @click="upload">Coba lagi</button></div></section>
            <section class="platform-panel platform-media-library"><div class="platform-panel-header platform-media-library-header"><div><p class="platform-eyebrow">Library</p><h2>Media tersimpan</h2><p>Preview terautentikasi hanya tersedia untuk akun pusat berizin.</p></div><form class="platform-media-search" @submit.prevent="filter()"><PlatformIcon name="search" /><label class="platform-sr-only" for="media-search">Cari media</label><input id="media-search" v-model="search" type="search" placeholder="Cari nama file atau alt text" /></form></div><div class="platform-media-toolbar"><div class="platform-media-tabs" role="group" aria-label="Filter jenis media"><button v-for="kind in kinds" :key="kind.key" type="button" :aria-pressed="activeKind === kind.key" :class="{ 'is-active': activeKind === kind.key }" @click="filter(kind.key)">{{ kind.label }}</button></div><select :value="activeStatus" aria-label="Filter status" @change="filter(activeKind, $event.target.value)"><option value="all">Semua status</option><option value="ready">Siap</option><option value="scanning">Sedang dipindai</option><option value="rejected">Ditolak</option></select></div><PlatformState v-if="loading && rows.length" compact variant="loading" title="Memuat pustaka" message="Memperbarui daftar media." /><PlatformState v-else-if="requestError && rows.length" compact variant="stale" title="Pembaruan gagal" message="Daftar menampilkan data terakhir yang berhasil dimuat." /><PlatformState v-if="loading && !rows.length" variant="loading" title="Memuat pustaka media" message="Mengambil daftar file pusat." /><PlatformState v-else-if="requestError && !rows.length" variant="error" title="Pustaka media gagal dimuat" message="Periksa koneksi lalu coba lagi. File tidak berubah."><template #action><button type="button" class="platform-upload-retry" @click="retry">Coba lagi</button></template></PlatformState><div v-if="rows.length" class="platform-media-grid"><article v-for="item in rows" :key="item.id" class="platform-media-card"><div class="platform-media-preview"><img v-if="item.kind === 'image'" :src="item.preview_url" :alt="item.alt_text || item.name" loading="lazy" /><PlatformIcon v-else :name="iconFor(item.kind)" /></div><div class="platform-media-card-body"><div class="platform-media-card-title"><strong>{{ item.name }}</strong><span class="platform-media-status" :class="statusClass(item.status)"><i></i>{{ item.status_label }}</span></div><small>{{ item.mime_type }} · {{ item.size_label }}<span v-if="item.dimensions"> · {{ item.dimensions }}</span></small><label class="platform-media-alt-edit"><span>Teks alternatif</span><input v-model="item.alt_text" type="text" maxlength="500" :readonly="!permissions.write" placeholder="Belum ada" @blur="saveAlt(item)" /></label><div class="platform-media-card-footer"><span>{{ item.references_count }} artikel · {{ formatDate(item.created_at) }}</span><a :href="item.preview_url" target="_blank" rel="noreferrer">Pratinjau ↗</a></div></div></article></div><PlatformState v-else-if="!loading && !requestError" :variant="hasFilters ? 'no-results' : 'empty'" :title="hasFilters ? 'Media tidak ditemukan' : 'Belum ada media pusat'" :message="hasFilters ? 'Ubah jenis, status, atau pencarian untuk melihat file lain.' : 'File yang diunggah dengan izin pusat akan muncul di pustaka ini.'"><template #action><button v-if="hasFilters" type="button" class="platform-upload-retry" @click="clearFilters">Hapus filter</button></template></PlatformState></section>
        </div>
    </PlatformAppLayout>
</template>
