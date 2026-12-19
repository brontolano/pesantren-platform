<script setup>
import '../../../css/platform-blog.css';
import '../../../css/platform-blog-editor.css';
import { computed, nextTick, reactive, ref } from 'vue';
import { Head, router, usePage } from '@inertiajs/vue3';
import PlatformAppLayout from '@/Layouts/PlatformAppLayout.vue';
import PlatformIcon from '@/Components/Platform/PlatformIcon.vue';
import { uploadWithProgress } from '@/Support/platformUpload';

const props = defineProps({
    operator: { type: Object, required: true },
    navigation: { type: Array, required: true },
    legacyPanelUrl: { type: String, required: true },
    article: { type: Object, default: null },
    form: { type: Object, required: true },
    media: { type: Array, default: () => [] },
    permissions: { type: Object, required: true },
    actions: { type: Object, required: true },
});

const page = usePage();
const editor = ref(null);
const uploadInput = ref(null);
const editorHtml = ref(props.form.content || '<p></p>');
const mediaItems = ref([...(props.media || [])]);
const mediaSearch = ref('');
const isSaving = ref(false);
const isUploading = ref(false);
const uploadProgress = ref(0);
const canRetryUpload = ref(false);
const isPublishing = ref(false);
const isChangingPublication = ref(false);
const uploadError = ref('');
const showMedia = ref(true);
const data = reactive({ ...props.form, status: props.article?.status || 'draft' });
const tagsInput = ref((props.form.tags || []).join(', '));

const isNew = computed(() => !props.article);
const canWrite = computed(() => Boolean(props.permissions.write));
const flashSuccess = computed(() => page.props.flash?.success || '');
const errors = computed(() => page.props.errors || {});
const filteredMedia = computed(() => {
    const query = mediaSearch.value.trim().toLowerCase();
    if (!query) return mediaItems.value;
    return mediaItems.value.filter((item) => item.name.toLowerCase().includes(query) || item.mime_type.toLowerCase().includes(query));
});

function setEditorHtml() {
    if (editor.value && editor.value.innerHTML !== editorHtml.value) editor.value.innerHTML = editorHtml.value;
}

function updateContent() {
    editorHtml.value = editor.value?.innerHTML || '<p></p>';
}

function focusEditor() {
    editor.value?.focus();
}

function runCommand(command, value = null) {
    if (!canWrite.value) return;
    focusEditor();
    document.execCommand(command, false, value);
    updateContent();
}

function formatBlock(tag) {
    runCommand('formatBlock', tag);
}

function addLink() {
    const url = window.prompt('Masukkan URL tautan');
    if (url && /^https?:\/\//i.test(url)) runCommand('createLink', url);
}

function escapeAttribute(value) {
    return String(value || '').replace(/[&<>"']/g, (character) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[character]));
}

function insertMedia(item) {
    if (!canWrite.value || item.status !== 'ready') return;
    focusEditor();
    const html = `<p><img src="${escapeAttribute(item.preview_url)}" data-id="${escapeAttribute(item.key)}" alt="${escapeAttribute(item.alt_text || item.name)}"><br></p>`;
    document.execCommand('insertHTML', false, html);
    updateContent();
}

function chooseCover(item) {
    if (!canWrite.value || item.status !== 'ready') return;
    data.featured_media_id = item.id;
    data.featured_alt_text = item.alt_text || item.name;
}

function clearCover() {
    data.featured_media_id = null;
    data.featured_alt_text = '';
    data.featured_image_url = '';
}

function save() {
    if (!canWrite.value || isSaving.value) return;
    data.content = editorHtml.value;
    data.tags = [...new Set(tagsInput.value.split(',').map((tag) => tag.trim().toLocaleLowerCase('id-ID')).filter(Boolean))].slice(0, 10);
    data.editor_loaded_at = props.article?.editor_loaded_at || '';
    isSaving.value = true;
    const options = { preserveScroll: true, onFinish: () => { isSaving.value = false; } };
    if (isNew.value) router.post(props.actions.store, data, options);
    else router.patch(`/platform/central-articles/${props.article.id}`, data, options);
}

function publish() {
    if (!props.article || !props.permissions.publish || isPublishing.value) return;
    isPublishing.value = true;
    router.post(`/platform/central-articles/${props.article.id}/publish`, {}, { preserveScroll: true, onFinish: () => { isPublishing.value = false; } });
}

function changePublication(action, message) {
    if (!props.article || !props.permissions.publish || isChangingPublication.value || !window.confirm(message)) return;
    isChangingPublication.value = true;
    router.post(`/platform/central-articles/${props.article.id}/${action}`, {}, {
        preserveScroll: true,
        onFinish: () => { isChangingPublication.value = false; },
    });
}

async function uploadMedia() {
    const file = uploadInput.value?.files?.[0];
    if (!file || isUploading.value) return;
    isUploading.value = true;
    uploadProgress.value = 0;
    canRetryUpload.value = false;
    uploadError.value = '';
    try {
        const payload = await uploadWithProgress({ url: props.actions.upload_media, file, onProgress: (value) => { uploadProgress.value = value; } });
        mediaItems.value = [payload, ...mediaItems.value.filter((item) => item.id !== payload.id)];
        if (uploadInput.value) uploadInput.value.value = '';
    } catch (error) {
        canRetryUpload.value = true;
        uploadError.value = error.message || 'Media belum berhasil diunggah.';
    } finally {
        isUploading.value = false;
    }
}

function formatDate(value) {
    if (!value) return 'Belum ada data';
    const date = new Date(value);
    if (Number.isNaN(date.getTime())) return 'Belum ada data';
    return new Intl.DateTimeFormat('id-ID', { day: 'numeric', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' }).format(date);
}

nextTick(setEditorHtml);
</script>

<template>
    <Head :title="isNew ? 'Tulis artikel' : 'Edit artikel'" />
    <PlatformAppLayout :operator="operator" :navigation="navigation" :legacy-panel-url="legacyPanelUrl" breadcrumb-group="Konten / Blog Pusat" :breadcrumb-page="isNew ? 'Tulis artikel' : 'Edit artikel'">
        <div class="platform-content platform-blog-editor-page">
            <div class="platform-editor-topline">
                <a class="platform-editor-back" :href="actions.list"><PlatformIcon name="arrow" />Kembali ke Blog Pusat</a>
                <div class="platform-editor-top-actions">
                    <span class="platform-editor-state" :class="{ 'is-published': article?.status === 'published' }"><i></i>{{ article?.status_label || 'Draf baru' }}</span>
                    <a v-if="article && permissions.preview" :href="article.preview_url" target="_blank" rel="noreferrer" class="platform-blog-secondary-action"><PlatformIcon name="eye" />Pratinjau</a>
                    <a v-if="article?.public_url" :href="article.public_url" target="_blank" rel="noreferrer" class="platform-blog-secondary-action">Lihat publik <PlatformIcon name="arrow" /></a>
                    <button v-if="article && permissions.publish && article.has_draft_changes" type="button" class="platform-blog-primary-action" :disabled="isPublishing" @click="publish"><PlatformIcon name="check" />{{ isPublishing ? 'Menerbitkan…' : 'Terbitkan perubahan' }}</button>
                    <button v-if="article?.status === 'scheduled' && permissions.publish" type="button" class="platform-blog-secondary-action" :disabled="isChangingPublication" @click="changePublication('cancel-schedule', 'Batalkan jadwal artikel ini dan kembalikan menjadi draf?')">{{ isChangingPublication ? 'Membatalkan…' : 'Batalkan jadwal' }}</button>
                    <button v-if="article?.status === 'published' && permissions.publish" type="button" class="platform-blog-danger-action" :disabled="isChangingPublication" @click="changePublication('withdraw', 'Tarik artikel ini dari publik? URL publik tidak lagi dapat dibuka.')">{{ isChangingPublication ? 'Memproses…' : 'Tarik publikasi' }}</button>
                    <button v-if="canWrite" type="button" class="platform-blog-primary-action" :disabled="isSaving" :aria-busy="isSaving" @click="save"><PlatformIcon name="check" />{{ isSaving ? 'Menyimpan…' : 'Simpan draf' }}</button>
                </div>
            </div>

            <div v-if="flashSuccess" class="platform-editor-alert is-success" role="status"><PlatformIcon name="check" />{{ flashSuccess }}</div>
            <div v-if="errors.title || errors.slug || errors.content || errors.category || errors.tags || errors['tags.0'] || errors.action" class="platform-editor-alert is-error" role="alert"><PlatformIcon name="alert" />{{ errors.title || errors.slug || errors.content || errors.category || errors.tags || errors['tags.0'] || errors.action || 'Perubahan belum tersimpan.' }}</div>

            <div class="platform-editor-layout">
                <div class="platform-editor-main">
                    <section class="platform-panel platform-editor-canvas">
                        <div class="platform-editor-field platform-editor-title-field"><label for="article-title">Judul artikel</label><input id="article-title" v-model="data.title" type="text" maxlength="255" placeholder="Tulis judul yang jelas dan membantu pembaca" :readonly="!canWrite" :aria-invalid="Boolean(errors.title)" :aria-describedby="errors.title ? 'article-title-error' : undefined" /><small v-if="errors.title" id="article-title-error" class="platform-editor-upload-error">{{ errors.title }}</small></div>
                        <div class="platform-editor-field"><label for="article-slug">Slug URL</label><div class="platform-editor-slug"><span>/blog/</span><input id="article-slug" v-model="data.slug" type="text" maxlength="255" placeholder="akan-dibuat-dari-judul" :readonly="!canWrite" :aria-invalid="Boolean(errors.slug)" :aria-describedby="errors.slug ? 'article-slug-error' : undefined" /></div><small>URL lama tetap dipertahankan setelah artikel terbit.</small><small v-if="errors.slug" id="article-slug-error" class="platform-editor-upload-error">{{ errors.slug }}</small></div>
                        <div class="platform-editor-toolbar" role="toolbar" aria-label="Format isi artikel">
                            <button type="button" title="Paragraf" :disabled="!canWrite" @click="formatBlock('p')">P</button><button type="button" title="Subjudul" :disabled="!canWrite" @click="formatBlock('h2')">H2</button><button type="button" title="Tebal" :disabled="!canWrite" @click="runCommand('bold')"><strong>B</strong></button><button type="button" title="Miring" :disabled="!canWrite" @click="runCommand('italic')"><em>I</em></button><span></span><button type="button" title="Daftar" :disabled="!canWrite" @click="runCommand('insertUnorderedList')">• List</button><button type="button" title="Kutipan" :disabled="!canWrite" @click="formatBlock('blockquote')">“</button><button type="button" title="Tautan" :disabled="!canWrite" @click="addLink">↗</button><span></span><button type="button" title="Undo" :disabled="!canWrite" @click="runCommand('undo')">↶</button><button type="button" title="Redo" :disabled="!canWrite" @click="runCommand('redo')">↷</button>
                        </div>
                        <div ref="editor" class="platform-editor-content" :contenteditable="canWrite" role="textbox" aria-label="Isi artikel" aria-multiline="true" data-placeholder="Mulai menulis artikel…" :aria-invalid="Boolean(errors.content)" :aria-describedby="errors.content ? 'article-content-error' : undefined" @input="updateContent"></div>
                        <small v-if="errors.content" id="article-content-error" class="platform-editor-upload-error">{{ errors.content }}</small>
                        <p class="platform-editor-helper">Gunakan toolbar untuk menyusun artikel. Gambar yang disisipkan dari Pustaka Media tetap privat sampai versi artikel diterbitkan.</p>
                    </section>

                    <section class="platform-panel platform-editor-seo"><div class="platform-editor-section-heading"><div><p class="platform-eyebrow">Ringkasan</p><h2>Ringkasan dan SEO</h2></div><span>{{ (data.excerpt || '').length }}/500</span></div><label class="platform-editor-field" for="article-excerpt"><span>Ringkasan artikel</span><textarea id="article-excerpt" v-model="data.excerpt" rows="3" maxlength="500" placeholder="Satu atau dua kalimat untuk kartu artikel dan hasil pencarian" :readonly="!canWrite"></textarea></label><div class="platform-editor-seo-grid"><label class="platform-editor-field" for="meta-title"><span>Meta title</span><input id="meta-title" v-model="data.meta_title" maxlength="70" placeholder="Judul untuk mesin pencari" :readonly="!canWrite" /></label><label class="platform-editor-field" for="meta-description"><span>Meta description</span><input id="meta-description" v-model="data.meta_description" maxlength="160" placeholder="Deskripsi singkat halaman" :readonly="!canWrite" /></label></div></section>
                </div>

                <aside class="platform-editor-side">
                    <section class="platform-panel platform-editor-settings"><div class="platform-editor-section-heading"><div><p class="platform-eyebrow">Taksonomi</p><h2>Kategori dan tag</h2></div></div><label class="platform-editor-field" for="article-category"><span>Kategori</span><input id="article-category" v-model="data.category" type="text" maxlength="100" placeholder="Contoh: Tata Kelola Digital" :readonly="!canWrite" :aria-invalid="Boolean(errors.category)" :aria-describedby="errors.category ? 'article-category-error' : undefined" /><small v-if="errors.category" id="article-category-error" class="platform-editor-upload-error">{{ errors.category }}</small></label><label class="platform-editor-field" for="article-tags"><span>Tag</span><input id="article-tags" v-model="tagsInput" type="text" maxlength="500" placeholder="digitalisasi, tata kelola, website" :readonly="!canWrite" :aria-invalid="Boolean(errors.tags || errors['tags.0'])" :aria-describedby="errors.tags || errors['tags.0'] ? 'article-tags-error' : undefined" /><small>Pisahkan tag dengan koma, maksimal 10 tag.</small><small v-if="errors.tags || errors['tags.0']" id="article-tags-error" class="platform-editor-upload-error">{{ errors.tags || errors['tags.0'] }}</small></label></section>
                    <section class="platform-panel platform-editor-settings"><div class="platform-editor-section-heading"><div><p class="platform-eyebrow">Publikasi</p><h2>Pengaturan artikel</h2></div></div><label class="platform-editor-field" for="article-status"><span>Status</span><select id="article-status" v-model="data.status" :disabled="!permissions.publish || article?.status === 'published'"><option value="draft">Draf</option><option value="scheduled">Terjadwal</option><option value="published">Terbit</option></select></label><label v-if="data.status === 'scheduled'" class="platform-editor-field" for="article-date"><span>Waktu tayang</span><input id="article-date" v-model="data.published_at" type="datetime-local" :disabled="!canWrite" /></label><p class="platform-editor-note">Draf tidak terlihat publik. Artikel terbit yang diedit akan membuat versi draf baru agar halaman publik tetap aman.</p></section>
                    <section class="platform-panel platform-editor-settings"><div class="platform-editor-section-heading"><div><p class="platform-eyebrow">Sampul</p><h2>Gambar utama</h2></div></div><div v-if="data.featured_media_id || data.featured_image_url" class="platform-editor-cover-preview"><img :src="mediaItems.find((item) => item.id === Number(data.featured_media_id))?.preview_url || data.featured_image_url" :alt="data.featured_alt_text || 'Sampul artikel'" /><button type="button" @click="clearCover">Lepas sampul</button></div><p v-else class="platform-editor-empty-note">Belum ada sampul. Pilih dari pustaka di bawah.</p><label class="platform-editor-field" for="cover-alt"><span>Teks alternatif</span><input id="cover-alt" v-model="data.featured_alt_text" maxlength="500" placeholder="Jelaskan isi gambar" :readonly="!canWrite" /></label></section>
                    <section class="platform-panel platform-editor-media"><div class="platform-editor-section-heading"><div><p class="platform-eyebrow">Pustaka Media</p><h2>Sisipkan media</h2></div><button type="button" class="platform-editor-collapse" :aria-expanded="showMedia" @click="showMedia = !showMedia">{{ showMedia ? 'Tutup' : 'Buka' }}</button></div><div v-if="showMedia"><div class="platform-editor-media-tools"><input v-model="mediaSearch" type="search" placeholder="Cari media" aria-label="Cari media" /><label class="platform-editor-upload"><input ref="uploadInput" type="file" :disabled="!canWrite || isUploading" @change="uploadMedia" />{{ isUploading ? `Mengunggah ${uploadProgress}%` : 'Unggah media' }}</label></div><div v-if="isUploading || uploadError" class="platform-upload-progress" role="status" aria-live="polite"><div><span>Progress upload</span><strong>{{ uploadProgress }}%</strong></div><progress max="100" :value="uploadProgress">{{ uploadProgress }}%</progress></div><div v-if="uploadError" class="platform-editor-upload-feedback"><p class="platform-editor-upload-error" role="alert">{{ uploadError }}</p><button v-if="canRetryUpload" type="button" class="platform-upload-retry" @click="uploadMedia">Coba lagi</button></div><div v-if="filteredMedia.length" class="platform-editor-media-list"><article v-for="item in filteredMedia" :key="item.id" class="platform-editor-media-item"><div class="platform-editor-media-thumb"><img v-if="item.mime_type.startsWith('image/')" :src="item.preview_url" :alt="item.alt_text || item.name" /><PlatformIcon v-else name="layers" /></div><div><strong>{{ item.name }}</strong><small>{{ item.status === 'scanning' ? 'Sedang dipindai' : item.mime_type }}</small></div><button type="button" :disabled="!canWrite || item.status !== 'ready'" @click="insertMedia(item)">Sisipkan</button><button type="button" class="is-cover" :disabled="!canWrite || item.status !== 'ready'" @click="chooseCover(item)">Sampul</button></article></div><p v-else class="platform-editor-empty-note">Belum ada media pusat.</p><p class="platform-editor-media-note">Media yang masih dipindai dapat disisipkan untuk draf, tetapi belum dapat diterbitkan.</p></div></section>
                </aside>
            </div>
        </div>
    </PlatformAppLayout>
</template>
