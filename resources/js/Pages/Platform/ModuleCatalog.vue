<script setup>
import '../../../css/platform-module-catalog.css';
import { computed, nextTick, reactive, ref } from 'vue';
import { Head, router, usePage } from '@inertiajs/vue3';
import PlatformAppLayout from '@/Layouts/PlatformAppLayout.vue';
import PlatformIcon from '@/Components/Platform/PlatformIcon.vue';
import PlatformState from '@/Components/Platform/PlatformState.vue';

const props = defineProps({
    operator: Object,
    navigation: Array,
    legacyPanelUrl: String,
    modules: Array,
    statuses: Array,
    actions: Object,
});
const page = usePage();
const drafts = reactive(Object.fromEntries((props.modules || []).map((module) => [module.id, {
    status: module.status,
    version: module.version,
    availability_note: module.availability_note || '',
}] )));
const saving = reactive({});
const expanded = reactive({});
const reviewing = reactive({});
const validationErrors = reactive({});
const loading = ref(false);
const requestError = ref(false);
const requestUnauthorized = ref(false);
const flashMessage = computed(() => page.props.flash?.success || '');
const errors = computed(() => page.props.errors || {});

function fieldError(module, key) {
    return validationErrors[module.id]?.[key] || '';
}

function fieldErrorId(module, key) {
    const moduleKey = String(module.id).replace(/[^A-Za-z0-9_-]/g, '-');
    return `module-catalog-${moduleKey}-${key}-error`;
}

function fieldDescription(module, key, helpId) {
    return [helpId, fieldError(module, key) ? fieldErrorId(module, key) : null].filter(Boolean).join(' ');
}

const statusLabel = (value) => props.statuses?.find((status) => status.value === value)?.label || value;
const statusDescription = (value) => props.statuses?.find((status) => status.value === value)?.description || '';
const requirementLabel = (value) => ({
    lembaga: 'profil lembaga',
    periode: 'periode akademik',
    halaqah: 'data halaqah',
    asrama: 'data asrama',
    coa: 'bagan akun',
    pegawai: 'data pegawai',
}[value] || value);

function isDirty(module) {
    const draft = drafts[module.id];
    return draft && (draft.status !== module.status
        || draft.version !== module.version
        || draft.availability_note !== (module.availability_note || ''));
}

function toggleAffected(module) {
    expanded[module.id] = !expanded[module.id];
}

function review(module) {
    if (saving[module.id] || !isDirty(module)) return;
    reviewing[module.id] = true;
    nextTick(() => document.getElementById(`catalog-review-title-${module.id}`)?.focus());
}

function cancelReview(module) {
    reviewing[module.id] = false;
    nextTick(() => document.getElementById(`catalog-review-trigger-${module.id}`)?.focus());
}

function handleHttpException(response) {
    requestUnauthorized.value = [401, 403].includes(response.status);
    requestError.value = !requestUnauthorized.value;
    return false;
}

function handleNetworkError() { requestError.value = true; return false; }

function retry() {
    if (requestUnauthorized.value) return;
    loading.value = true;
    requestError.value = false;
    router.reload({ onHttpException: handleHttpException, onNetworkError: handleNetworkError, onFinish: () => { loading.value = false; } });
}

function apply(module) {
    if (saving[module.id] || !reviewing[module.id] || !isDirty(module)) return;
    saving[module.id] = true;
    requestError.value = false;
    delete validationErrors[module.id];
    router.patch(`${props.actions.updateBase}/${module.id}`, {
        ...drafts[module.id],
        confirmation: 'TERAPKAN',
    }, {
        preserveScroll: true,
        onHttpException: handleHttpException,
        onNetworkError: handleNetworkError,
        onError: (serverErrors) => { validationErrors[module.id] = serverErrors; },
        onSuccess: () => { delete validationErrors[module.id]; },
        onFinish: () => { saving[module.id] = false; },
    });
}
</script>

<template>
    <Head title="Katalog modul" />
    <PlatformAppLayout :operator="operator" :navigation="navigation" :legacy-panel-url="legacyPanelUrl" breadcrumb-group="Ruang kerja / Katalog" breadcrumb-page="Katalog modul">
        <div class="platform-content platform-module-catalog-page">
            <section class="platform-page-heading">
                <div>
                    <p class="platform-eyebrow">Governance modul</p>
                    <h1>Katalog modul</h1>
                    <p>Status, versi, prasyarat, dan tenant terdampak dikelola dari satu sumber pusat. Perubahan katalog tidak menyalakan atau mematikan tenant secara otomatis.</p>
                </div>
                <a class="platform-module-catalog-secondary" href="/platform/aktivasi-modul-tenant"><PlatformIcon name="layers" />Aktivasi per tenant</a>
            </section>

            <div v-if="flashMessage" class="platform-module-catalog-alert is-success" role="status"><PlatformIcon name="check" /><span>{{ flashMessage }}</span></div>
            <div v-if="errors.status || errors.version || errors.confirmation" class="platform-module-catalog-alert is-error" role="alert"><PlatformIcon name="alert" /><span>{{ errors.status || errors.version || errors.confirmation }}</span></div>

            <PlatformState v-if="requestUnauthorized" class="platform-panel" variant="unauthorized" title="Akses katalog modul tidak tersedia" message="Sesi atau izin Anda tidak lagi memberi akses. Data katalog disembunyikan." />
            <template v-else>
            <PlatformState v-if="loading && !modules?.length" variant="loading" title="Memuat katalog modul" message="Mengambil status dan prasyarat modul." />
            <PlatformState v-else-if="requestError && !modules?.length" variant="error" title="Katalog modul gagal dimuat" message="Periksa koneksi lalu coba lagi."><template #action><button type="button" class="platform-module-catalog-save" @click="retry">Coba lagi</button></template></PlatformState>
            <PlatformState v-if="loading && modules?.length" compact variant="loading" title="Memperbarui katalog" message="Data katalog sedang dimuat." />
            <PlatformState v-else-if="requestError && modules?.length" compact variant="stale" title="Pembaruan gagal" message="Katalog menampilkan data terakhir yang berhasil dimuat." />
            <section v-if="modules?.length" class="platform-module-catalog-intro platform-panel">
                <div><p class="platform-eyebrow">Cara membaca katalog</p><h2>Siap dipakai tidak sama dengan sudah aktif</h2><p>“Tersedia” berarti admin tenant boleh meminta aktivasi. Tenant yang terdampak ditampilkan agar operator dapat menilai dampak sebelum mengubah status atau versi.</p></div>
                <div class="platform-module-catalog-legend"><span v-for="status in statuses" :key="status.value"><i :class="`is-${status.value}`"></i>{{ status.label }}</span></div>
            </section>

            <section v-if="modules?.length" class="platform-module-catalog-list" aria-label="Daftar katalog modul">
                <article v-for="module in modules" :key="module.id" class="platform-panel platform-module-catalog-card" :class="{ 'is-core': module.is_core }">
                    <div class="platform-module-catalog-card-head">
                        <div><span class="platform-module-catalog-key">{{ module.key }}</span><h2>{{ module.label }}</h2><p>{{ module.is_core ? 'Modul inti, selalu aktif.' : 'Modul tenant yang statusnya dikendalikan platform.' }}</p></div>
                        <span class="platform-module-catalog-status" :class="`is-${module.status}`">{{ module.status_label }}</span>
                    </div>

                    <div class="platform-module-catalog-meta">
                        <div><span>Versi saat ini</span><strong>v{{ module.version }}</strong></div>
                        <div><span>Tenant aktif terdampak</span><strong>{{ module.affected_tenants.count }}</strong></div>
                        <div><span>Prasyarat modul</span><strong>{{ module.prerequisites.length ? module.prerequisites.join(', ') : 'Tidak ada' }}</strong></div>
                    </div>
                    <div class="platform-module-catalog-readiness">
                        <div><span>Fungsi</span><p>{{ module.description }}</p></div>
                        <div><span>Pengguna utama</span><p>{{ module.primary_users }}</p></div>
                        <div><span>Kelengkapan spesifikasi</span><strong>{{ module.specification_status_label }}</strong></div>
                        <div><span>Profil dukungan</span><p>{{ module.support_profile }}</p></div>
                        <div><span>Keputusan delivery</span><p>{{ module.delivery_decision }}</p></div>
                    </div>
                    <div v-if="module.known_gaps?.length" class="platform-module-catalog-gaps">
                        <strong>Kekurangan yang masih tercatat</strong>
                        <ul><li v-for="gap in module.known_gaps" :key="gap">{{ gap }}</li></ul>
                    </div>
                    <p v-if="module.availability_note" class="platform-module-catalog-note">{{ module.availability_note }}</p>
                    <p v-if="module.required_steps.length" class="platform-module-catalog-note"><strong>Setup wajib:</strong> {{ module.required_steps.map(requirementLabel).join(', ') }}</p>

                    <button type="button" class="platform-module-catalog-impact" @click="toggleAffected(module)" :aria-expanded="expanded[module.id] ? 'true' : 'false'">
                        <span><PlatformIcon name="users" />Lihat tenant terdampak</span><b>{{ expanded[module.id] ? 'Tutup' : 'Buka' }}</b>
                    </button>
                    <div v-if="expanded[module.id]" class="platform-module-catalog-affected">
                        <p v-if="!module.affected_tenants.count">Belum ada tenant yang mengaktifkan modul ini.</p>
                        <ul v-else><li v-for="tenant in module.affected_tenants.items" :key="tenant.id"><span>{{ tenant.name }}</span><small>{{ tenant.id }} · {{ tenant.status }}</small></li></ul>
                        <p v-if="module.affected_tenants.truncated">Daftar dipotong 50 tenant; total tetap {{ module.affected_tenants.count }}.</p>
                    </div>

                    <div class="platform-module-catalog-editor">
                        <label>Status katalog<select v-model="drafts[module.id].status" :disabled="module.is_core || reviewing[module.id] || saving[module.id]" :aria-invalid="Boolean(fieldError(module, 'status'))" :aria-describedby="fieldDescription(module, 'status', `catalog-status-help-${module.id}`)"><option v-for="status in statuses" :key="status.value" :value="status.value">{{ status.label }}</option></select><small :id="`catalog-status-help-${module.id}`">{{ statusDescription(drafts[module.id].status) }}</small><small v-if="fieldError(module, 'status')" :id="fieldErrorId(module, 'status')" class="platform-field-error">{{ fieldError(module, 'status') }}</small></label>
                        <label>Versi<input v-model="drafts[module.id].version" maxlength="32" :disabled="module.is_core || reviewing[module.id] || saving[module.id]" :aria-invalid="Boolean(fieldError(module, 'version'))" :aria-describedby="fieldDescription(module, 'version', `catalog-version-help-${module.id}`)" /><small :id="`catalog-version-help-${module.id}`">Contoh: 1.2.0 atau pilot-2026-12.</small><small v-if="fieldError(module, 'version')" :id="fieldErrorId(module, 'version')" class="platform-field-error">{{ fieldError(module, 'version') }}</small></label>
                        <label class="platform-module-catalog-editor-wide">Catatan ketersediaan<textarea v-model="drafts[module.id].availability_note" rows="2" maxlength="500" placeholder="Jelaskan batasan atau keputusan rilis." :disabled="reviewing[module.id] || saving[module.id]"></textarea></label>
                        <button v-if="!reviewing[module.id]" :id="`catalog-review-trigger-${module.id}`" type="button" class="platform-module-catalog-save" :disabled="module.is_core || !isDirty(module) || saving[module.id]" @click="review(module)"><PlatformIcon name="check" />Tinjau perubahan</button>
                    </div>

                    <section v-if="reviewing[module.id]" class="platform-module-catalog-review" :aria-labelledby="`catalog-review-title-${module.id}`" :aria-describedby="fieldError(module, 'confirmation') ? fieldErrorId(module, 'confirmation') : undefined">
                        <h3 :id="`catalog-review-title-${module.id}`" tabindex="-1">Tinjau sebelum menerapkan</h3>
                        <p v-if="fieldError(module, 'confirmation')" :id="fieldErrorId(module, 'confirmation')" class="platform-field-error" role="alert">{{ fieldError(module, 'confirmation') }}</p>
                        <p>Status: <strong>{{ statusLabel(module.status) }}</strong> → <strong>{{ statusLabel(drafts[module.id].status) }}</strong>; versi: <strong>v{{ module.version }}</strong> → <strong>v{{ drafts[module.id].version }}</strong>.</p>
                        <div class="platform-module-catalog-review-impact">
                            <strong>{{ module.affected_tenants.count }} tenant aktif memakai modul ini</strong>
                            <ul v-if="module.affected_tenants.items.length"><li v-for="tenant in module.affected_tenants.items" :key="tenant.id">{{ tenant.name }} <small>({{ tenant.id }})</small></li></ul>
                            <p v-else>Belum ada tenant yang mengaktifkan modul ini.</p>
                            <small v-if="module.affected_tenants.truncated">Daftar menampilkan 50 tenant pertama dari {{ module.affected_tenants.count }}. Jumlah dicatat ulang saat perubahan disimpan.</small>
                            <small v-else>Jumlah tenant dihitung ulang saat perubahan disimpan.</small>
                        </div>
                        <div class="platform-module-catalog-review-actions">
                            <button type="button" class="platform-module-catalog-review-cancel" :disabled="saving[module.id]" @click="cancelReview(module)">Kembali mengedit</button>
                            <button type="button" class="platform-module-catalog-save" :disabled="saving[module.id] || !isDirty(module)" @click="apply(module)"><PlatformIcon name="check" />{{ saving[module.id] ? 'Menyimpan…' : 'Konfirmasi & terapkan' }}</button>
                        </div>
                    </section>
                </article>
            </section>
            <PlatformState v-if="!loading && !requestError && !modules?.length" variant="empty" title="Katalog modul belum tersedia" message="Modul yang tercatat di katalog akan muncul di sini." />
            </template>
        </div>
    </PlatformAppLayout>
</template>
