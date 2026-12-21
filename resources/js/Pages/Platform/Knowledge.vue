<script setup>
import '../../../css/platform-knowledge.css';
import { computed, reactive, ref } from 'vue';
import { Head, router, usePage } from '@inertiajs/vue3';
import PlatformAppLayout from '@/Layouts/PlatformAppLayout.vue';
import PlatformIcon from '@/Components/Platform/PlatformIcon.vue';
import PlatformState from '@/Components/Platform/PlatformState.vue';

const props = defineProps({
    operator: { type: Object, required: true },
    navigation: { type: Array, required: true },
    legacyPanelUrl: { type: String, required: true },
    sources: { type: Array, default: () => [] },
});

const page = usePage();
const draft = reactive({ title: '', content: '' });
const revision = reactive({ sourceId: null, version: 0, title: '', content: '' });
const rejection = reactive({ sourceId: null, reason: '' });
const busyAction = ref('');
const validationContext = ref('');
const validationErrors = ref({});
const requestError = ref(false);
const requestUnauthorized = ref(false);
const showDraftDrawer = ref(false);
const statusFilter = ref('all');

const sources = computed(() => props.sources || []);
const filteredSources = computed(() => statusFilter.value === 'all'
    ? sources.value
    : sources.value.filter((source) => source.status === statusFilter.value));
const statusTabs = computed(() => [
    { key: 'all', label: 'Semua', count: sources.value.length },
    { key: 'pending_approval', label: 'Menunggu', count: sources.value.filter((s) => s.status === 'pending_approval').length },
    { key: 'approved', label: 'Disetujui', count: sources.value.filter((s) => s.status === 'approved').length },
    { key: 'draft', label: 'Draf', count: sources.value.filter((s) => s.status === 'draft').length },
    { key: 'rejected', label: 'Ditolak', count: sources.value.filter((s) => s.status === 'rejected').length },
]);
const flashSuccess = computed(() => page.props.flash?.success || '');
const errors = computed(() => page.props.errors || {});
const hasError = computed(() => Object.keys(errors.value).length > 0);
const approvedCount = computed(() => sources.value.filter((source) => source.status === 'approved').length);
const pendingCount = computed(() => sources.value.filter((source) => source.status === 'pending_approval').length);

function fieldError(context, key) {
    return validationContext.value === context ? validationErrors.value[key] || '' : '';
}

function fieldErrorId(context, key, owner = '') {
    return `knowledge-${context}-${owner ? `${owner}-` : ''}${key}-error`;
}

function clearValidationErrors() {
    validationContext.value = '';
    validationErrors.value = {};
}

function statusClass(status) {
    if (status === 'approved') return 'is-approved';
    if (status === 'pending_approval') return 'is-pending';
    if (status === 'rejected') return 'is-rejected';
    if (status === 'revoked') return 'is-revoked';
    return 'is-draft';
}

function formatDate(value) {
    if (!value) return 'Belum ada data';
    const date = new Date(value);
    if (Number.isNaN(date.getTime())) return 'Belum ada data';
    return new Intl.DateTimeFormat('id-ID', { day: '2-digit', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' }).format(date);
}

function handleHttpException(response) {
    requestUnauthorized.value = [401, 403].includes(response.status);
    requestError.value = !requestUnauthorized.value;
    return false;
}

function handleNetworkError() { requestError.value = true; return false; }

function retry() {
    if (requestUnauthorized.value) return;
    requestError.value = false;
    router.reload({ onHttpException: handleHttpException, onNetworkError: handleNetworkError });
}

function post(url, data, key, onSuccess = null) {
    if (requestUnauthorized.value) return;
    busyAction.value = key;
    requestError.value = false;
    clearValidationErrors();
    const context = key === 'draft' ? 'draft' : key.startsWith('reject-') ? 'reject' : key.startsWith('revision-') ? 'revision' : '';
    router.post(url, data, {
        preserveScroll: true,
        onSuccess: (...args) => {
            clearValidationErrors();
            onSuccess?.(...args);
        },
        onError: (serverErrors) => {
            validationContext.value = context;
            validationErrors.value = serverErrors;
        },
        onHttpException: handleHttpException,
        onNetworkError: handleNetworkError,
        onFinish: () => { busyAction.value = ''; },
    });
}

function saveDraft() {
    post('/platform/knowledge-resmi', draft, 'draft', () => {
        draft.title = '';
        draft.content = '';
        showDraftDrawer.value = false;
    });
}

function submitSource(source) {
    post(`/platform/knowledge-resmi/${source.id}/submit`, {}, `submit-${source.id}`);
}

function approveSource(source) {
    post(`/platform/knowledge-resmi/${source.id}/approve`, {}, `approve-${source.id}`);
}

function beginReject(source) {
    clearValidationErrors();
    rejection.sourceId = source.id;
    rejection.reason = '';
}

function cancelReject() {
    clearValidationErrors();
    rejection.sourceId = null;
    rejection.reason = '';
}

function rejectSource() {
    if (!rejection.sourceId) return;
    post(`/platform/knowledge-resmi/${rejection.sourceId}/reject`, { reason: rejection.reason }, `reject-${rejection.sourceId}`, cancelReject);
}

function revokeSource(source) {
    post(`/platform/knowledge-resmi/${source.id}/revoke`, {}, `revoke-${source.id}`);
}

function beginRevision(source) {
    clearValidationErrors();
    revision.sourceId = source.id;
    revision.version = Number(source.version || 0) + 1;
    revision.title = source.title;
    revision.content = source.content;
}

function cancelRevision() {
    clearValidationErrors();
    revision.sourceId = null;
    revision.version = 0;
    revision.title = '';
    revision.content = '';
}

function saveRevision() {
    if (!revision.sourceId) return;
    post(`/platform/knowledge-resmi/${revision.sourceId}/revision`, { title: revision.title, content: revision.content }, `revision-${revision.sourceId}`, cancelRevision);
}
</script>

<template>
    <Head title="Knowledge Resmi" />
    <PlatformAppLayout
        :operator="operator"
        :navigation="navigation"
        :legacy-panel-url="legacyPanelUrl"
        breadcrumb-group="AI & Konten"
        breadcrumb-page="Knowledge Resmi"
    >
        <div class="platform-content platform-knowledge-page">
            <section class="platform-page-heading platform-knowledge-heading">
                <div>
                    <p class="platform-eyebrow">AI &amp; Konten</p>
                    <h1>Knowledge Resmi</h1>
                    <p>Korpus resmi yang boleh menjadi konteks Live Chat publik. Knowledge tenant tidak pernah dibaca dari halaman ini.</p>
                </div>
                <div v-if="!requestUnauthorized" class="platform-knowledge-heading-actions" style="display:flex;align-items:center;gap:12px;flex-wrap:wrap;">
                    <div class="platform-heading-meta"><span class="platform-live-dot"></span><span>{{ approvedCount }} aktif · <strong>{{ pendingCount }} menunggu</strong></span></div>
                    <button type="button" class="platform-knowledge-primary" @click="showDraftDrawer = true"><PlatformIcon name="plus" />Tambah draf</button>
                </div>
            </section>

            <div v-if="flashSuccess" class="platform-knowledge-alert is-success" role="status"><PlatformIcon name="check" /><span>{{ flashSuccess }}</span></div>
            <div v-if="hasError" class="platform-knowledge-alert is-error" role="alert"><PlatformIcon name="alert" /><span>{{ errors.action || errors.title || errors.content || errors.reason || 'Perubahan belum tersimpan.' }}</span></div>
            <PlatformState v-if="requestUnauthorized" class="platform-panel" variant="unauthorized" title="Akses knowledge pusat tidak tersedia" message="Sesi atau izin Anda tidak lagi memberi akses. Sumber knowledge disembunyikan." />
            <template v-else>

            <nav class="platform-view-tabs" role="tablist" aria-label="Filter status knowledge">
                <button v-for="tab in statusTabs" :key="tab.key" type="button" role="tab" :aria-selected="statusFilter === tab.key" :class="{ 'is-active': statusFilter === tab.key }" @click="statusFilter = tab.key">
                    {{ tab.label }} <span>{{ tab.count }}</span>
                </button>
            </nav>

            <section class="platform-knowledge-list platform-panel" aria-labelledby="knowledge-list-title">
                <div class="platform-panel-header"><div><p class="platform-eyebrow">Lifecycle approval</p><h2 id="knowledge-list-title">Sumber dan status approval ({{ filteredSources.length }})</h2><p>Approval wajib dilakukan oleh pengguna berbeda dari pembuat draf. Setiap perubahan menyimpan audit lifecycle.</p></div><span class="platform-knowledge-lock"><PlatformIcon name="book" /> Central only</span></div>
                <PlatformState v-if="busyAction && !sources.length" variant="loading" title="Memproses knowledge" message="Perubahan sedang disimpan." />
                <PlatformState v-else-if="requestError && !sources.length" variant="error" title="Knowledge gagal dimuat" message="Periksa koneksi lalu coba lagi."><template #action><button type="button" class="platform-knowledge-button is-neutral" @click="retry">Coba lagi</button></template></PlatformState>
                <template v-else>
                <PlatformState v-if="busyAction && sources.length" compact variant="loading" title="Memperbarui knowledge" message="Perubahan sedang disimpan." />
                <PlatformState v-else-if="requestError && sources.length" compact variant="stale" title="Perubahan gagal" message="Daftar menampilkan sumber terakhir yang berhasil dimuat." />
                <div v-if="filteredSources.length" class="platform-table-wrap">
                    <table class="platform-table platform-knowledge-table">
                        <thead><tr><th scope="col">Sumber</th><th scope="col">Status</th><th scope="col">Versi</th><th scope="col">Audit</th><th scope="col">Aksi</th></tr></thead>
                        <tbody>
                            <template v-for="source in filteredSources" :key="source.id">
                                <tr>
                                    <td data-label="Sumber"><div class="platform-knowledge-source-title"><strong>{{ source.title }}</strong><span>v{{ source.version }} · {{ source.created_by }}</span></div><p class="platform-knowledge-preview">{{ source.content_preview }}</p><dl><div><dt>Asal</dt><dd>{{ source.source_type }}</dd></div><div><dt>Audience</dt><dd>{{ source.audience }}</dd></div></dl><p v-if="source.rejection_reason" class="platform-knowledge-rejection">Alasan: {{ source.rejection_reason }}</p></td>
                                    <td data-label="Status"><span class="platform-knowledge-status" :class="statusClass(source.status)"><i></i>{{ source.status_label }}</span></td>
                                    <td data-label="Versi">v{{ source.version }}</td>
                                    <td data-label="Audit"><strong>{{ source.audit_count }}</strong><small> event</small><details class="platform-knowledge-audits"><summary>Lihat jejak</summary><ol><li v-for="(audit, index) in source.audits" :key="`${source.id}-${index}`"><strong>{{ audit.action }}</strong><span v-if="audit.from_status || audit.to_status">({{ audit.from_status || '—' }} → {{ audit.to_status || '—' }})</span><small>{{ formatDate(audit.created_at) }} · {{ audit.actor }}</small></li></ol></details></td>
                                    <td data-label="Aksi"><div class="platform-knowledge-actions"><button v-if="['draft', 'rejected'].includes(source.status)" type="button" class="platform-knowledge-button is-neutral" :disabled="busyAction === `submit-${source.id}`" @click="submitSource(source)">{{ busyAction === `submit-${source.id}` ? 'Mengajukan…' : 'Ajukan' }}</button><button v-if="source.status === 'pending_approval'" type="button" class="platform-knowledge-button is-primary" :disabled="busyAction === `approve-${source.id}`" @click="approveSource(source)">{{ busyAction === `approve-${source.id}` ? 'Menyetujui…' : 'Setujui' }}</button><button v-if="source.status === 'pending_approval'" type="button" class="platform-knowledge-button is-danger" @click="beginReject(source)">Tolak</button><button v-if="source.status === 'approved'" type="button" class="platform-knowledge-button is-neutral" @click="beginRevision(source)">Buat revisi</button><button v-if="source.status === 'approved'" type="button" class="platform-knowledge-button is-danger" :disabled="busyAction === `revoke-${source.id}`" @click="revokeSource(source)">{{ busyAction === `revoke-${source.id}` ? 'Mencabut…' : 'Cabut' }}</button></div></td>
                                </tr>
                                <tr v-if="rejection.sourceId === source.id" class="platform-knowledge-inline-row"><td colspan="5"><form class="platform-knowledge-inline-form" @submit.prevent="rejectSource"><label><span>Alasan penolakan</span><textarea v-model="rejection.reason" rows="3" required placeholder="Jelaskan alasan agar pembuat dapat memperbaiki draf." :aria-invalid="Boolean(fieldError('reject', 'reason'))" :aria-describedby="fieldError('reject', 'reason') ? fieldErrorId('reject', 'reason', source.id) : undefined"></textarea><small v-if="fieldError('reject', 'reason')" :id="fieldErrorId('reject', 'reason', source.id)" class="platform-field-error">{{ fieldError('reject', 'reason') }}</small></label><div><button type="submit" class="platform-knowledge-button is-danger" :disabled="busyAction === `reject-${source.id}`">{{ busyAction === `reject-${source.id}` ? 'Menyimpan…' : 'Konfirmasi tolak' }}</button><button type="button" class="platform-knowledge-button is-neutral" @click="cancelReject">Batal</button></div></form></td></tr>
                            </template>
                        </tbody>
                    </table>
                </div>
                <PlatformState v-else variant="empty" title="Belum ada knowledge resmi" message="Buat draf pertama untuk memulai lifecycle approval." />
                </template>
            </section>

            <section v-if="revision.sourceId" class="platform-knowledge-revision platform-panel" aria-labelledby="knowledge-revision-title">
                <div class="platform-panel-header"><div><p class="platform-eyebrow">Versi baru</p><h2 id="knowledge-revision-title">Buat revisi v{{ revision.version }}</h2><p>Revisi disimpan sebagai draf dan tidak menggantikan versi publik sampai disetujui.</p></div><button type="button" class="platform-knowledge-close" aria-label="Batal membuat revisi" @click="cancelRevision">×</button></div>
                <form class="platform-knowledge-form" @submit.prevent="saveRevision"><label><span>Judul revisi</span><input v-model="revision.title" maxlength="180" required :aria-invalid="Boolean(fieldError('revision', 'title'))" :aria-describedby="fieldError('revision', 'title') ? fieldErrorId('revision', 'title', revision.sourceId) : undefined" /><small v-if="fieldError('revision', 'title')" :id="fieldErrorId('revision', 'title', revision.sourceId)" class="platform-field-error">{{ fieldError('revision', 'title') }}</small></label><label><span>Isi revisi</span><textarea v-model="revision.content" rows="8" required :aria-invalid="Boolean(fieldError('revision', 'content'))" :aria-describedby="fieldError('revision', 'content') ? fieldErrorId('revision', 'content', revision.sourceId) : undefined"></textarea><small v-if="fieldError('revision', 'content')" :id="fieldErrorId('revision', 'content', revision.sourceId)" class="platform-field-error">{{ fieldError('revision', 'content') }}</small></label><div class="platform-knowledge-form-actions"><button type="submit" class="platform-knowledge-primary" :disabled="busyAction === `revision-${revision.sourceId}`">{{ busyAction === `revision-${revision.sourceId}` ? 'Menyimpan…' : 'Simpan revisi sebagai draf' }}</button><button type="button" class="platform-knowledge-button is-neutral" @click="cancelRevision">Batal</button></div></form>
            </section>
            </template>
        </div>

        <div v-if="showDraftDrawer" class="platform-drawer-backdrop" @click.self="showDraftDrawer = false">
            <aside class="platform-drawer" role="dialog" aria-modal="true" aria-labelledby="knowledge-create-title">
                <header class="platform-drawer-head">
                    <div>
                        <p class="platform-eyebrow">Sumber baru</p>
                        <h2 id="knowledge-create-title">Tambah draf knowledge resmi</h2>
                        <p>Approval wajib dilakukan oleh pengguna berbeda dari pembuat draf.</p>
                    </div>
                    <button type="button" class="platform-drawer-close" aria-label="Tutup form draf" @click="showDraftDrawer = false">×</button>
                </header>
                <div class="platform-drawer-body">
                    <form class="platform-knowledge-form" @submit.prevent="saveDraft">
                        <label><span>Judul</span><input v-model="draft.title" maxlength="180" required placeholder="Contoh: Tentang Pesantren.online" :aria-invalid="Boolean(fieldError('draft', 'title'))" :aria-describedby="fieldError('draft', 'title') ? fieldErrorId('draft', 'title') : undefined" /><small v-if="fieldError('draft', 'title')" :id="fieldErrorId('draft', 'title')" class="platform-field-error">{{ fieldError('draft', 'title') }}</small></label>
                        <label><span>Isi resmi</span><textarea v-model="draft.content" rows="10" required placeholder="Tulis fakta resmi platform. Jangan masukkan data internal tenant atau data pribadi." :aria-invalid="Boolean(fieldError('draft', 'content'))" :aria-describedby="fieldError('draft', 'content') ? fieldErrorId('draft', 'content') : undefined"></textarea><small>Isi ini tidak aktif untuk Chat publik sampai disetujui.</small><small v-if="fieldError('draft', 'content')" :id="fieldErrorId('draft', 'content')" class="platform-field-error">{{ fieldError('draft', 'content') }}</small></label>
                        <div class="platform-knowledge-form-actions"><button type="submit" class="platform-knowledge-primary" :disabled="busyAction === 'draft'" :aria-busy="busyAction === 'draft'"><PlatformIcon name="plus" />{{ busyAction === 'draft' ? 'Menyimpan…' : 'Simpan draf' }}</button><button type="button" class="platform-knowledge-button is-neutral" @click="showDraftDrawer = false">Batal</button></div>
                    </form>
                </div>
            </aside>
        </div>
    </PlatformAppLayout>
</template>
