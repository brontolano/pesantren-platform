<script setup>
import '../../../css/platform-ai-provider-configs.css';
import { computed, reactive, ref } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import PlatformAppLayout from '@/Layouts/PlatformAppLayout.vue';
import PlatformIcon from '@/Components/Platform/PlatformIcon.vue';

const props = defineProps({
    operator: { type: Object, required: true },
    navigation: { type: Array, required: true },
    legacyPanelUrl: { type: String, required: true },
    mode: { type: String, default: 'list' },
    filters: { type: Object, default: () => ({ q: '' }) },
    configs: { type: Object, default: null },
    record: { type: Object, default: null },
    tenants: { type: Array, default: () => [] },
    actions: { type: Object, default: () => ({}) },
});

const page = usePage();
const query = ref(props.filters?.q || '');
const checkingId = ref(null);
const saving = ref(false);
const errors = computed(() => page.props.errors || {});
const flashMessage = computed(() => page.props.flash?.success || '');
const isEditor = computed(() => props.mode === 'create' || props.mode === 'edit');
const pageTitle = computed(() => props.mode === 'edit' ? 'Edit provider AI tenant' : props.mode === 'create' ? 'Buat provider AI tenant' : 'Provider AI tenant');
const configRows = computed(() => props.configs?.data || []);
const pagination = computed(() => props.configs || {});

const form = reactive({
    tenant_id: props.record?.tenant_id || '',
    provider: props.record?.provider || 'compatible',
    endpoint: props.record?.endpoint || '',
    api_key: '',
    models: {
        ekonomis: props.record?.models?.ekonomis || '',
        standar: props.record?.models?.standar || '',
        premium: props.record?.models?.premium || '',
        embedding: props.record?.models?.embedding || '',
    },
    is_enabled: props.record?.is_enabled ?? true,
});

function errorFor(key) {
    return errors.value[key]?.[0] || '';
}

function statusLabel(status) {
    return { ok: 'Sehat', error: 'Gagal', skipped: 'Dilewati', unknown: 'Belum tersedia' }[status] || 'Belum diperiksa';
}

function statusClass(status) {
    return ['ok', 'error', 'skipped', 'unknown'].includes(status) ? `is-${status}` : 'is-unknown';
}

function formatDate(value) {
    if (!value) return 'Belum diperiksa';
    const date = new Date(value);
    if (Number.isNaN(date.getTime())) return 'Belum diperiksa';
    return new Intl.DateTimeFormat('id-ID', { day: '2-digit', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' }).format(date);
}

function modelCount(models) {
    return Object.values(models || {}).filter((value) => value).length;
}

function search() {
    router.get('/platform/platform-ai-provider-configs', { q: query.value || undefined }, { preserveState: true, preserveScroll: true, replace: true });
}

function checkHealth(config) {
    if (checkingId.value) return;
    checkingId.value = config.id;
    router.post(`/platform/platform-ai-provider-configs/${config.id}/health`, {}, {
        preserveScroll: true,
        onFinish: () => { checkingId.value = null; },
    });
}

function save() {
    if (saving.value) return;
    saving.value = true;
    const data = {
        tenant_id: form.tenant_id,
        provider: form.provider,
        endpoint: form.endpoint,
        api_key: form.api_key || undefined,
        models: form.models,
        is_enabled: form.is_enabled,
    };
    if (props.mode === 'edit') data._method = 'patch';
    router.post(props.actions.save, data, { preserveScroll: true, onFinish: () => { saving.value = false; } });
}
</script>

<template>
    <Head :title="pageTitle" />
    <PlatformAppLayout :operator="operator" :navigation="navigation" :legacy-panel-url="legacyPanelUrl" breadcrumb-group="AI Khadim Digital" :breadcrumb-page="pageTitle">
        <div class="platform-content platform-ai-provider-page">
            <template v-if="!isEditor">
                <section class="platform-page-heading platform-ai-provider-heading">
                    <div><p class="platform-eyebrow">AI Khadim Digital / konfigurasi</p><h1>Provider AI tenant</h1><p>Kelola koneksi AI mandiri tiap pesantren tanpa membuka API key ke browser atau tenant lain.</p></div>
                    <Link class="platform-primary-action" :href="actions.create" prefetch="hover"><PlatformIcon name="plus" />Buat provider</Link>
                </section>

                <div v-if="flashMessage" class="platform-ai-provider-notice is-success" role="status"><PlatformIcon name="check" /><span>{{ flashMessage }}</span></div>
                <section class="platform-ai-provider-intro platform-panel">
                    <div class="platform-ai-provider-intro-icon"><PlatformIcon name="server" /></div>
                    <div><p class="platform-eyebrow">Batas aman</p><h2>Satu konfigurasi untuk satu pesantren</h2><p>Provider mandiri dipakai hanya saat runtime tenant mengaktifkannya. Jika health gagal atau kuota habis, AI pusat tetap menjadi rekomendasi fallback sesuai kebijakan.</p></div>
                    <div class="platform-ai-provider-intro-meta"><strong>{{ pagination.total || 0 }}</strong><span>konfigurasi</span></div>
                </section>

                <section class="platform-panel platform-ai-provider-list-card">
                    <div class="platform-panel-header platform-ai-provider-list-header"><div><p class="platform-eyebrow">Registry pusat</p><h2>Daftar provider terdaftar</h2></div><form class="platform-ai-provider-search" @submit.prevent="search"><PlatformIcon name="search" /><input v-model="query" type="search" placeholder="Cari nama pesantren" aria-label="Cari nama pesantren" /><button type="submit">Cari</button></form></div>
                    <div v-if="configRows.length" class="platform-ai-provider-table-wrap"><table class="platform-table platform-ai-provider-table"><thead><tr><th scope="col">Pesantren</th><th scope="col">Provider dan endpoint</th><th scope="col">Tier model</th><th scope="col">Status</th><th scope="col">Health</th><th scope="col">Terakhir diperiksa</th><th scope="col"><span class="platform-sr-only">Aksi</span></th></tr></thead><tbody><tr v-for="config in configRows" :key="config.id"><td data-label="Pesantren"><div class="platform-ai-provider-tenant"><span class="platform-ai-provider-avatar">{{ config.tenant_name?.slice(0, 1) || 'P' }}</span><strong>{{ config.tenant_name }}</strong></div></td><td data-label="Provider dan endpoint"><strong>{{ config.provider === 'compatible' ? 'OpenAI-compatible' : config.provider }}</strong><span class="platform-ai-provider-endpoint">{{ config.endpoint }}</span><span class="platform-ai-provider-key"><i :class="{ 'is-set': config.has_api_key }"></i>{{ config.has_api_key ? 'API key tersimpan' : 'API key belum diisi' }}</span></td><td data-label="Tier model"><span class="platform-ai-provider-model-count">{{ modelCount(config.models) }} tier tersedia</span><small>{{ Object.keys(config.models || {}).filter((key) => config.models[key]).join(' · ') || 'Belum ada model' }}</small></td><td data-label="Status"><span class="platform-ai-provider-toggle" :class="{ 'is-on': config.is_enabled }"><i></i>{{ config.is_enabled ? 'Aktif' : 'Nonaktif' }}</span></td><td data-label="Health"><span class="platform-ai-provider-health" :class="statusClass(config.health?.status)"><i></i>{{ statusLabel(config.health?.status) }}</span><small>{{ config.health?.detail || 'Belum ada pembacaan health.' }}</small></td><td data-label="Terakhir diperiksa" class="platform-ai-provider-date">{{ formatDate(config.health?.last_health_at) }}</td><td data-label="Aksi"><div class="platform-ai-provider-actions"><button type="button" class="platform-icon-button" :disabled="checkingId === config.id" :aria-label="checkingId === config.id ? 'Memeriksa health' : 'Periksa health'" @click="checkHealth(config)"><PlatformIcon name="activity" /></button><Link class="platform-icon-button" :href="`/platform/platform-ai-provider-configs/${config.id}/edit`" prefetch="hover" aria-label="Edit provider"><PlatformIcon name="edit" /></Link></div></td></tr></tbody></table></div>
                    <div v-else class="platform-ai-provider-empty"><PlatformIcon name="server" /><strong>Belum ada provider AI tenant</strong><span>Buat konfigurasi pertama untuk menghubungkan AI mandiri pesantren.</span><Link class="platform-secondary-action" :href="actions.create" prefetch="hover"><PlatformIcon name="plus" />Buat provider pertama</Link></div>
                    <div v-if="pagination.last_page > 1" class="platform-panel-footer platform-ai-provider-pagination"><span>Menampilkan {{ configRows.length }} dari {{ pagination.total }} konfigurasi</span><div><Link v-if="pagination.prev_page_url" :href="pagination.prev_page_url" prefetch="hover">Sebelumnya</Link><span>Halaman {{ pagination.current_page }} / {{ pagination.last_page }}</span><Link v-if="pagination.next_page_url" :href="pagination.next_page_url" prefetch="hover">Berikutnya</Link></div></div>
                </section>
            </template>

            <template v-else>
                <div class="platform-ai-provider-topline"><Link class="platform-editor-back" :href="actions.list" prefetch="hover"><PlatformIcon name="arrow-left" />Kembali ke Provider AI Tenant</Link><span class="platform-ai-provider-mode"><i></i>{{ mode === 'edit' ? 'Mengedit konfigurasi' : 'Konfigurasi baru' }}</span></div>
                <section class="platform-page-heading platform-ai-provider-heading"><div><p class="platform-eyebrow">AI Khadim Digital / provider tenant</p><h1>{{ pageTitle }}</h1><p>Hubungkan endpoint AI mandiri dengan batas aman yang diperiksa di server.</p></div><button type="button" class="platform-primary-action" :disabled="saving" @click="save"><PlatformIcon name="check" />{{ saving ? 'Menyimpan…' : 'Simpan konfigurasi' }}</button></section>
                <div v-if="errors.tenant_id || errors.endpoint || errors.provider || errors.models" class="platform-ai-provider-notice is-error" role="alert"><PlatformIcon name="alert" /><span>Periksa kolom yang ditandai. Konfigurasi belum disimpan.</span></div>
                <div class="platform-ai-provider-editor-layout">
                    <main class="platform-ai-provider-editor-main">
                        <section class="platform-panel platform-ai-provider-form-card"><div class="platform-ai-provider-section-heading"><div><p class="platform-eyebrow">Identitas koneksi</p><h2>Pesantren dan endpoint</h2></div><span>01</span></div><label class="platform-editor-field"><span>Pesantren</span><select v-model="form.tenant_id" :disabled="mode === 'edit'"><option value="">Pilih pesantren</option><option v-for="tenant in tenants" :key="tenant.id" :value="tenant.id">{{ tenant.name }}</option></select><small v-if="errorFor('tenant_id')" class="platform-field-error">{{ errorFor('tenant_id') }}</small><small v-else>Setiap pesantren hanya memiliki satu provider mandiri.</small></label><label class="platform-editor-field"><span>Jenis provider</span><select v-model="form.provider"><option value="compatible">OpenAI-compatible</option></select><small v-if="errorFor('provider')" class="platform-field-error">{{ errorFor('provider') }}</small></label><label class="platform-editor-field"><span>Endpoint dasar</span><input v-model="form.endpoint" type="url" placeholder="https://ai.example.test/v1" autocomplete="url" /><small>Endpoint harus memenuhi allowlist platform dan kebijakan HTTPS. Jalur /chat/completions, /embeddings, dan /models diperiksa oleh gateway.</small><small v-if="errorFor('endpoint')" class="platform-field-error">{{ errorFor('endpoint') }}</small></label><label class="platform-editor-field"><span>API key <em>{{ mode === 'edit' ? '(opsional saat edit)' : '(wajib diisi di server)' }}</em></span><input v-model="form.api_key" type="password" placeholder="Masukkan API key provider" autocomplete="new-password" /><small>{{ mode === 'edit' && record?.has_api_key ? 'API key tersimpan terenkripsi. Kosongkan untuk mempertahankan key lama.' : 'Nilai disimpan terenkripsi dan tidak pernah ditampilkan kembali.' }}</small></label></section>
                        <section class="platform-panel platform-ai-provider-form-card"><div class="platform-ai-provider-section-heading"><div><p class="platform-eyebrow">Routing model</p><h2>Model per tier</h2></div><span>02</span></div><p class="platform-ai-provider-form-helper">Isi hanya model yang benar-benar tersedia pada endpoint. Nama tier dipakai oleh runtime tenant saat memilih kualitas jawaban.</p><div class="platform-ai-provider-model-grid"><label v-for="tier in ['ekonomis', 'standar', 'premium', 'embedding']" :key="tier" class="platform-editor-field"><span>{{ tier.charAt(0).toUpperCase() + tier.slice(1) }}</span><input v-model="form.models[tier]" type="text" :placeholder="tier === 'embedding' ? 'text-embedding-3-small' : `model-${tier}`" maxlength="180" /><small v-if="errorFor(`models.${tier}`)" class="platform-field-error">{{ errorFor(`models.${tier}`) }}</small></label></div></section>
                        <section class="platform-panel platform-ai-provider-form-card"><div class="platform-ai-provider-section-heading"><div><p class="platform-eyebrow">Runtime</p><h2>Aktifkan provider</h2></div><span>03</span></div><label class="platform-ai-provider-switch"><input v-model="form.is_enabled" type="checkbox" /><span class="platform-ai-provider-switch-track"><i></i></span><span><strong>{{ form.is_enabled ? 'Provider aktif' : 'Provider nonaktif' }}</strong><small>Nonaktifkan sementara tanpa menghapus endpoint atau model.</small></span></label></section>
                    </main>
                    <aside class="platform-ai-provider-editor-side"><section class="platform-panel platform-ai-provider-side-card"><div class="platform-ai-provider-side-icon"><PlatformIcon name="check" /></div><p class="platform-eyebrow">Pemeriksaan sebelum aktif</p><h2>Jaga koneksi tetap terukur</h2><ul><li>Endpoint divalidasi terhadap allowlist server.</li><li>API key disimpan terenkripsi dan tidak dikirim ke halaman.</li><li>Health check berjalan dalam konteks database tenant.</li><li>AI pusat tetap menjadi fallback sesuai runtime.</li></ul></section><section class="platform-panel platform-ai-provider-preview"><p class="platform-eyebrow">Ringkasan</p><strong>{{ tenants.find((tenant) => tenant.id === form.tenant_id)?.name || record?.tenant_name || 'Pesantren belum dipilih' }}</strong><span>{{ form.endpoint || 'Endpoint belum diisi' }}</span><span>{{ modelCount(form.models) }} tier model diisi</span><span :class="{ 'is-muted': !form.api_key && !record?.has_api_key }">{{ form.api_key || record?.has_api_key ? 'API key tersedia' : 'API key belum diisi' }}</span></section></aside>
                </div>
            </template>
        </div>
    </PlatformAppLayout>
</template>
