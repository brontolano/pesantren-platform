<script setup>
import '../../../css/platform-knowledge.css';
import { computed, reactive, ref } from 'vue';
import { Head, router, usePage } from '@inertiajs/vue3';
import PlatformAppLayout from '@/Layouts/PlatformAppLayout.vue';
import PlatformIcon from '@/Components/Platform/PlatformIcon.vue';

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

const sources = computed(() => props.sources || []);
const flashSuccess = computed(() => page.props.flash?.success || '');
const errors = computed(() => page.props.errors || {});
const hasError = computed(() => Object.keys(errors.value).length > 0);
const approvedCount = computed(() => sources.value.filter((source) => source.status === 'approved').length);
const pendingCount = computed(() => sources.value.filter((source) => source.status === 'pending_approval').length);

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

function post(url, data, key, onSuccess = null) {
    busyAction.value = key;
    router.post(url, data, {
        preserveScroll: true,
        onSuccess,
        onFinish: () => { busyAction.value = ''; },
    });
}

function saveDraft() {
    post('/platform/knowledge-resmi', draft, 'draft', () => { draft.title = ''; draft.content = ''; });
}

function submitSource(source) {
    post(`/platform/knowledge-resmi/${source.id}/submit`, {}, `submit-${source.id}`);
}

function approveSource(source) {
    post(`/platform/knowledge-resmi/${source.id}/approve`, {}, `approve-${source.id}`);
}

function beginReject(source) {
    rejection.sourceId = source.id;
    rejection.reason = '';
}

function cancelReject() {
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
    revision.sourceId = source.id;
    revision.version = Number(source.version || 0) + 1;
    revision.title = source.title;
    revision.content = source.content;
}

function cancelRevision() {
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
        breadcrumb-group="AI Khadim Digital"
        breadcrumb-page="Knowledge Resmi"
    >
        <div class="platform-content platform-knowledge-page">
            <section class="platform-page-heading platform-knowledge-heading">
                <div>
                    <p class="platform-eyebrow">AI Khadim Digital / knowledge</p>
                    <h1>Knowledge Resmi</h1>
                    <p>Korpus resmi yang boleh menjadi konteks Live Chat publik. Knowledge tenant tidak pernah dibaca dari halaman ini.</p>
                </div>
                <div class="platform-heading-meta"><span class="platform-live-dot"></span><span>{{ approvedCount }} sumber aktif<br><strong>{{ pendingCount }} menunggu persetujuan</strong></span></div>
            </section>

            <div v-if="flashSuccess" class="platform-knowledge-alert is-success" role="status"><PlatformIcon name="check" /><span>{{ flashSuccess }}</span></div>
            <div v-if="hasError" class="platform-knowledge-alert is-error" role="alert"><PlatformIcon name="alert" /><span>{{ errors.action || errors.content || errors.reason || 'Perubahan belum tersimpan.' }}</span></div>

            <section class="platform-knowledge-create platform-panel" aria-labelledby="knowledge-create-title">
                <div class="platform-panel-header"><div><p class="platform-eyebrow">Sumber baru</p><h2 id="knowledge-create-title">Tambah draf knowledge resmi</h2><p>Approval wajib dilakukan oleh pengguna berbeda dari pembuat draf.</p></div><span class="platform-knowledge-lock"><PlatformIcon name="book" /> Central only</span></div>
                <form class="platform-knowledge-form" @submit.prevent="saveDraft">
                    <label><span>Judul</span><input v-model="draft.title" maxlength="180" required placeholder="Contoh: Tentang Pesantren.online" /></label>
                    <label><span>Isi resmi</span><textarea v-model="draft.content" rows="7" required placeholder="Tulis fakta resmi platform. Jangan masukkan data internal tenant atau data pribadi."></textarea><small>Isi ini tidak aktif untuk Chat publik sampai disetujui.</small></label>
                    <div class="platform-knowledge-form-actions"><button type="submit" class="platform-knowledge-primary" :disabled="busyAction === 'draft'" :aria-busy="busyAction === 'draft'"><PlatformIcon name="plus" />{{ busyAction === 'draft' ? 'Menyimpan…' : 'Simpan draf' }}</button></div>
                </form>
            </section>

            <section class="platform-knowledge-list platform-panel" aria-labelledby="knowledge-list-title">
                <div class="platform-panel-header"><div><p class="platform-eyebrow">Lifecycle approval</p><h2 id="knowledge-list-title">Sumber dan status approval</h2><p>Setiap perubahan menyimpan audit lifecycle dan versi yang dapat ditelusuri.</p></div></div>
                <div v-if="sources.length" class="platform-table-wrap">
                    <table class="platform-table platform-knowledge-table">
                        <thead><tr><th scope="col">Sumber</th><th scope="col">Status</th><th scope="col">Versi</th><th scope="col">Audit</th><th scope="col">Aksi</th></tr></thead>
                        <tbody>
                            <template v-for="source in sources" :key="source.id">
                                <tr>
                                    <td data-label="Sumber"><div class="platform-knowledge-source-title"><strong>{{ source.title }}</strong><span>v{{ source.version }} · {{ source.created_by }}</span></div><p class="platform-knowledge-preview">{{ source.content_preview }}</p><dl><div><dt>Asal</dt><dd>{{ source.source_type }}</dd></div><div><dt>Audience</dt><dd>{{ source.audience }}</dd></div></dl><p v-if="source.rejection_reason" class="platform-knowledge-rejection">Alasan: {{ source.rejection_reason }}</p></td>
                                    <td data-label="Status"><span class="platform-knowledge-status" :class="statusClass(source.status)"><i></i>{{ source.status_label }}</span></td>
                                    <td data-label="Versi">v{{ source.version }}</td>
                                    <td data-label="Audit"><strong>{{ source.audit_count }}</strong><small> event</small><details class="platform-knowledge-audits"><summary>Lihat jejak</summary><ol><li v-for="(audit, index) in source.audits" :key="`${source.id}-${index}`"><strong>{{ audit.action }}</strong><span v-if="audit.from_status || audit.to_status">({{ audit.from_status || '—' }} → {{ audit.to_status || '—' }})</span><small>{{ formatDate(audit.created_at) }} · {{ audit.actor }}</small></li></ol></details></td>
                                    <td data-label="Aksi"><div class="platform-knowledge-actions"><button v-if="['draft', 'rejected'].includes(source.status)" type="button" class="platform-knowledge-button is-neutral" :disabled="busyAction === `submit-${source.id}`" @click="submitSource(source)">{{ busyAction === `submit-${source.id}` ? 'Mengajukan…' : 'Ajukan' }}</button><button v-if="source.status === 'pending_approval'" type="button" class="platform-knowledge-button is-primary" :disabled="busyAction === `approve-${source.id}`" @click="approveSource(source)">{{ busyAction === `approve-${source.id}` ? 'Menyetujui…' : 'Setujui' }}</button><button v-if="source.status === 'pending_approval'" type="button" class="platform-knowledge-button is-danger" @click="beginReject(source)">Tolak</button><button v-if="source.status === 'approved'" type="button" class="platform-knowledge-button is-neutral" @click="beginRevision(source)">Buat revisi</button><button v-if="source.status === 'approved'" type="button" class="platform-knowledge-button is-danger" :disabled="busyAction === `revoke-${source.id}`" @click="revokeSource(source)">{{ busyAction === `revoke-${source.id}` ? 'Mencabut…' : 'Cabut' }}</button></div></td>
                                </tr>
                                <tr v-if="rejection.sourceId === source.id" class="platform-knowledge-inline-row"><td colspan="5"><form class="platform-knowledge-inline-form" @submit.prevent="rejectSource"><label><span>Alasan penolakan</span><textarea v-model="rejection.reason" rows="3" required placeholder="Jelaskan alasan agar pembuat dapat memperbaiki draf."></textarea></label><div><button type="submit" class="platform-knowledge-button is-danger" :disabled="busyAction === `reject-${source.id}`">{{ busyAction === `reject-${source.id}` ? 'Menyimpan…' : 'Konfirmasi tolak' }}</button><button type="button" class="platform-knowledge-button is-neutral" @click="cancelReject">Batal</button></div></form></td></tr>
                            </template>
                        </tbody>
                    </table>
                </div>
                <div v-else class="platform-knowledge-empty"><PlatformIcon name="book" /><strong>Belum ada knowledge resmi</strong><span>Buat draf pertama untuk memulai lifecycle approval.</span></div>
            </section>

            <section v-if="revision.sourceId" class="platform-knowledge-revision platform-panel" aria-labelledby="knowledge-revision-title">
                <div class="platform-panel-header"><div><p class="platform-eyebrow">Versi baru</p><h2 id="knowledge-revision-title">Buat revisi v{{ revision.version }}</h2><p>Revisi disimpan sebagai draf dan tidak menggantikan versi publik sampai disetujui.</p></div><button type="button" class="platform-knowledge-close" aria-label="Batal membuat revisi" @click="cancelRevision">×</button></div>
                <form class="platform-knowledge-form" @submit.prevent="saveRevision"><label><span>Judul revisi</span><input v-model="revision.title" maxlength="180" required /></label><label><span>Isi revisi</span><textarea v-model="revision.content" rows="8" required></textarea></label><div class="platform-knowledge-form-actions"><button type="submit" class="platform-knowledge-primary" :disabled="busyAction === `revision-${revision.sourceId}`">{{ busyAction === `revision-${revision.sourceId}` ? 'Menyimpan…' : 'Simpan revisi sebagai draf' }}</button><button type="button" class="platform-knowledge-button is-neutral" @click="cancelRevision">Batal</button></div></form>
            </section>
        </div>
    </PlatformAppLayout>
</template>
