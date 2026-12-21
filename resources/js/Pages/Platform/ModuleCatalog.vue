<script setup>
import '../../../css/platform-module-catalog.css';
import { computed, nextTick, onBeforeUnmount, onMounted, reactive, ref } from 'vue';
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
}])));
const saving = reactive({});
const reviewing = reactive({});
const validationErrors = reactive({});
const loading = ref(false);
const requestError = ref(false);
const requestUnauthorized = ref(false);
const searchQuery = ref('');
const activeStatusFilter = ref('all');
const activeModuleId = ref(null);
const previousFocusEl = ref(null);
const drawerCloseButton = ref(null);

const flashMessage = computed(() => page.props.flash?.success || '');
const errors = computed(() => page.props.errors || {});
const allModules = computed(() => props.modules || []);
const activeModule = computed(() => allModules.value.find((m) => m.id === activeModuleId.value) || null);

const statusCounts = computed(() => {
    const counts = { all: allModules.value.length };
    for (const status of props.statuses || []) {
        counts[status.value] = allModules.value.filter((m) => m.status === status.value).length;
    }
    return counts;
});

const filteredModules = computed(() => {
    const q = searchQuery.value.trim().toLocaleLowerCase('id-ID');
    return allModules.value.filter((module) => {
        if (activeStatusFilter.value !== 'all' && module.status !== activeStatusFilter.value) return false;
        if (!q) return true;
        return [
            module.label,
            module.key,
            module.description,
            module.primary_users,
        ].some((field) => String(field || '').toLocaleLowerCase('id-ID').includes(q));
    });
});

const hasFilter = computed(() => searchQuery.value.trim() !== '' || activeStatusFilter.value !== 'all');

function clearFilters() {
    searchQuery.value = '';
    activeStatusFilter.value = 'all';
}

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

function openDrawer(module) {
    previousFocusEl.value = document.activeElement instanceof HTMLElement ? document.activeElement : null;
    if (!drafts[module.id]) {
        drafts[module.id] = {
            status: module.status,
            version: module.version,
            availability_note: module.availability_note || '',
        };
    }
    activeModuleId.value = module.id;
    nextTick(() => drawerCloseButton.value?.focus());
}

function closeDrawer() {
    if (activeModuleId.value === null) return;
    reviewing[activeModuleId.value] = false;
    activeModuleId.value = null;
    const target = previousFocusEl.value;
    nextTick(() => {
        if (target?.isConnected) target.focus();
    });
}

function onWindowKeydown(event) {
    if (event.key === 'Escape' && activeModuleId.value !== null) {
        event.preventDefault();
        closeDrawer();
    }
}

onMounted(() => document.addEventListener('keydown', onWindowKeydown));
onBeforeUnmount(() => document.removeEventListener('keydown', onWindowKeydown));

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
        onSuccess: () => {
            delete validationErrors[module.id];
            reviewing[module.id] = false;
        },
        onFinish: () => { saving[module.id] = false; },
    });
}
</script>

<template>
    <Head title="Katalog modul" />
    <PlatformAppLayout :operator="operator" :navigation="navigation" :legacy-panel-url="legacyPanelUrl" breadcrumb-group="Mitra & Onboarding" breadcrumb-page="Katalog modul">
        <div class="platform-content platform-module-catalog-page">
            <section class="platform-page-heading">
                <div>
                    <p class="platform-eyebrow">Mitra &amp; Onboarding</p>
                    <h1>Katalog modul</h1>
                    <p>Status, versi, prasyarat, dan tenant terdampak dikelola dari satu sumber pusat. Perubahan katalog tidak menyalakan atau mematikan tenant secara otomatis.</p>
                </div>
                <a class="platform-module-catalog-secondary" href="/platform/aktivasi-modul-tenant"><PlatformIcon name="layers" />Aktivasi per tenant</a>
            </section>

            <div v-if="flashMessage" class="platform-module-catalog-alert is-success" role="status"><PlatformIcon name="check" /><span>{{ flashMessage }}</span></div>
            <div v-if="errors.status || errors.version || errors.confirmation" class="platform-module-catalog-alert is-error" role="alert"><PlatformIcon name="alert" /><span>{{ errors.status || errors.version || errors.confirmation }}</span></div>

            <PlatformState v-if="requestUnauthorized" class="platform-panel" variant="unauthorized" title="Akses katalog modul tidak tersedia" message="Sesi atau izin Anda tidak lagi memberi akses. Data katalog disembunyikan." />
            <template v-else>
                <PlatformState v-if="loading && !allModules.length" variant="loading" title="Memuat katalog modul" message="Mengambil status dan prasyarat modul." />
                <PlatformState v-else-if="requestError && !allModules.length" variant="error" title="Katalog modul gagal dimuat" message="Periksa koneksi lalu coba lagi."><template #action><button type="button" class="platform-module-catalog-save" @click="retry">Coba lagi</button></template></PlatformState>
                <template v-else-if="allModules.length">
                    <PlatformState v-if="loading" compact variant="loading" title="Memperbarui katalog" message="Data katalog sedang dimuat." />
                    <PlatformState v-else-if="requestError" compact variant="stale" title="Pembaruan gagal" message="Katalog menampilkan data terakhir yang berhasil dimuat." />

                    <section class="platform-panel platform-catalog-panel" aria-labelledby="catalog-table-title">
                        <div class="platform-panel-header platform-catalog-header">
                            <div>
                                <p class="platform-eyebrow">Governance modul</p>
                                <h2 id="catalog-table-title">Daftar modul ({{ filteredModules.length }})</h2>
                                <p>Pilih <strong>Detail &amp; Edit</strong> pada baris modul untuk meninjau kesiapan, tenant terdampak, atau mengubah status.</p>
                            </div>
                            <div class="platform-catalog-search" role="search">
                                <PlatformIcon name="search" />
                                <label class="platform-sr-only" for="catalog-search">Cari modul</label>
                                <input id="catalog-search" v-model="searchQuery" type="search" placeholder="Cari nama, key, atau fungsi…" autocomplete="off" />
                                <button v-if="searchQuery" type="button" aria-label="Hapus pencarian" @click="searchQuery = ''">×</button>
                            </div>
                        </div>

                        <div class="platform-catalog-toolbar">
                            <div class="platform-catalog-tabs" role="tablist" aria-label="Filter status modul">
                                <button type="button" role="tab" :aria-selected="activeStatusFilter === 'all'" :class="{ 'is-active': activeStatusFilter === 'all' }" @click="activeStatusFilter = 'all'">
                                    Semua <span>{{ statusCounts.all }}</span>
                                </button>
                                <button
                                    v-for="status in statuses"
                                    :key="status.value"
                                    type="button"
                                    role="tab"
                                    :aria-selected="activeStatusFilter === status.value"
                                    :class="{ 'is-active': activeStatusFilter === status.value }"
                                    @click="activeStatusFilter = status.value"
                                >
                                    {{ status.label }} <span>{{ statusCounts[status.value] || 0 }}</span>
                                </button>
                            </div>
                        </div>

                        <div v-if="filteredModules.length" class="platform-catalog-table-wrap">
                            <table class="platform-catalog-table">
                                <thead>
                                    <tr>
                                        <th scope="col">Modul</th>
                                        <th scope="col">Status</th>
                                        <th scope="col">Versi</th>
                                        <th scope="col">Tenant aktif</th>
                                        <th scope="col">Prasyarat</th>
                                        <th scope="col"><span class="platform-sr-only">Aksi</span></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr v-for="module in filteredModules" :key="module.id" :class="{ 'is-core': module.is_core, 'is-selected': activeModuleId === module.id }">
                                        <td data-label="Modul">
                                            <div class="platform-catalog-module-cell">
                                                <strong>{{ module.label }}</strong>
                                                <small><code>{{ module.key }}</code> · {{ module.is_core ? 'Modul inti' : (module.specification_status_label || 'Modul tenant') }}</small>
                                            </div>
                                        </td>
                                        <td data-label="Status">
                                            <span class="platform-module-catalog-status" :class="`is-${module.status}`">{{ module.status_label }}</span>
                                        </td>
                                        <td data-label="Versi">
                                            <span class="platform-catalog-version">v{{ module.version }}</span>
                                        </td>
                                        <td data-label="Tenant aktif">
                                            <span class="platform-catalog-count">{{ module.affected_tenants.count }} tenant</span>
                                        </td>
                                        <td data-label="Prasyarat">
                                            <span class="platform-catalog-prereq">{{ module.prerequisites.length ? module.prerequisites.join(', ') : 'Tidak ada' }}</span>
                                        </td>
                                        <td data-label="Aksi" class="platform-catalog-action-cell">
                                            <button type="button" class="platform-catalog-row-btn" @click="openDrawer(module)">
                                                Detail &amp; Edit <PlatformIcon name="arrow" />
                                            </button>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                        <PlatformState v-else compact variant="no-results" title="Modul tidak ditemukan" message="Coba ubah kata kunci pencarian atau pilih tab status lain.">
                            <template #action>
                                <button v-if="hasFilter" type="button" class="platform-module-catalog-review-cancel" @click="clearFilters">Hapus filter</button>
                            </template>
                        </PlatformState>
                    </section>
                </template>
                <PlatformState v-else variant="empty" title="Katalog modul belum tersedia" message="Modul yang tercatat di katalog akan muncul di sini." />
            </template>
        </div>

        <div v-if="activeModule" class="platform-catalog-drawer-backdrop" @click.self="closeDrawer">
            <aside class="platform-catalog-drawer" role="dialog" aria-modal="true" :aria-labelledby="`catalog-drawer-title-${activeModule.id}`">
                <header class="platform-catalog-drawer-head">
                    <div>
                        <span class="platform-module-catalog-key">{{ activeModule.key }}</span>
                        <h2 :id="`catalog-drawer-title-${activeModule.id}`">{{ activeModule.label }}</h2>
                        <p>{{ activeModule.is_core ? 'Modul inti, selalu aktif.' : 'Modul tenant yang statusnya dikendalikan platform.' }}</p>
                    </div>
                    <button ref="drawerCloseButton" type="button" class="platform-catalog-drawer-close" aria-label="Tutup detail modul" @click="closeDrawer">
                        <PlatformIcon name="close" />
                    </button>
                </header>

                <div class="platform-catalog-drawer-body">
                    <div class="platform-module-catalog-meta">
                        <div><span>Status saat ini</span><strong>{{ activeModule.status_label }}</strong></div>
                        <div><span>Versi</span><strong>v{{ activeModule.version }}</strong></div>
                        <div><span>Tenant aktif terdampak</span><strong>{{ activeModule.affected_tenants.count }}</strong></div>
                    </div>

                    <div class="platform-module-catalog-readiness">
                        <div><span>Fungsi</span><p>{{ activeModule.description }}</p></div>
                        <div><span>Pengguna utama</span><p>{{ activeModule.primary_users }}</p></div>
                        <div><span>Kelengkapan spesifikasi</span><strong>{{ activeModule.specification_status_label }}</strong></div>
                        <div><span>Profil dukungan</span><p>{{ activeModule.support_profile }}</p></div>
                        <div><span>Keputusan delivery</span><p>{{ activeModule.delivery_decision }}</p></div>
                        <div><span>Prasyarat modul</span><p>{{ activeModule.prerequisites.length ? activeModule.prerequisites.join(', ') : 'Tidak ada' }}</p></div>
                    </div>

                    <div v-if="activeModule.known_gaps?.length" class="platform-module-catalog-gaps">
                        <strong>Kekurangan yang masih tercatat</strong>
                        <ul><li v-for="gap in activeModule.known_gaps" :key="gap">{{ gap }}</li></ul>
                    </div>

                    <p v-if="activeModule.availability_note" class="platform-module-catalog-note">{{ activeModule.availability_note }}</p>
                    <p v-if="activeModule.required_steps.length" class="platform-module-catalog-note"><strong>Setup wajib:</strong> {{ activeModule.required_steps.map(requirementLabel).join(', ') }}</p>

                    <section class="platform-catalog-drawer-section">
                        <h3>Tenant aktif terdampak ({{ activeModule.affected_tenants.count }})</h3>
                        <div class="platform-module-catalog-affected">
                            <p v-if="!activeModule.affected_tenants.count">Belum ada tenant yang mengaktifkan modul ini.</p>
                            <ul v-else><li v-for="tenant in activeModule.affected_tenants.items" :key="tenant.id"><span>{{ tenant.name }}</span><small>{{ tenant.id }} · {{ tenant.status }}</small></li></ul>
                            <p v-if="activeModule.affected_tenants.truncated">Daftar dipotong 50 tenant; total tetap {{ activeModule.affected_tenants.count }}.</p>
                        </div>
                    </section>

                    <section class="platform-catalog-drawer-section">
                        <h3>Ubah status &amp; versi katalog</h3>
                        <div class="platform-module-catalog-editor">
                            <label>Status katalog
                                <select v-model="drafts[activeModule.id].status" :disabled="activeModule.is_core || reviewing[activeModule.id] || saving[activeModule.id]" :aria-invalid="Boolean(fieldError(activeModule, 'status'))" :aria-describedby="fieldDescription(activeModule, 'status', `catalog-status-help-${activeModule.id}`)">
                                    <option v-for="status in statuses" :key="status.value" :value="status.value">{{ status.label }}</option>
                                </select>
                                <small :id="`catalog-status-help-${activeModule.id}`">{{ statusDescription(drafts[activeModule.id].status) }}</small>
                                <small v-if="fieldError(activeModule, 'status')" :id="fieldErrorId(activeModule, 'status')" class="platform-field-error">{{ fieldError(activeModule, 'status') }}</small>
                            </label>
                            <label>Versi
                                <input v-model="drafts[activeModule.id].version" maxlength="32" :disabled="activeModule.is_core || reviewing[activeModule.id] || saving[activeModule.id]" :aria-invalid="Boolean(fieldError(activeModule, 'version'))" :aria-describedby="fieldDescription(activeModule, 'version', `catalog-version-help-${activeModule.id}`)" />
                                <small :id="`catalog-version-help-${activeModule.id}`">Contoh: 1.2.0 atau pilot-2026-12.</small>
                                <small v-if="fieldError(activeModule, 'version')" :id="fieldErrorId(activeModule, 'version')" class="platform-field-error">{{ fieldError(activeModule, 'version') }}</small>
                            </label>
                            <label class="platform-module-catalog-editor-wide">Catatan ketersediaan
                                <textarea v-model="drafts[activeModule.id].availability_note" rows="3" maxlength="500" placeholder="Jelaskan batasan atau keputusan rilis." :disabled="reviewing[activeModule.id] || saving[activeModule.id]"></textarea>
                            </label>
                            <button v-if="!reviewing[activeModule.id]" :id="`catalog-review-trigger-${activeModule.id}`" type="button" class="platform-module-catalog-save" :disabled="activeModule.is_core || !isDirty(activeModule) || saving[activeModule.id]" @click="review(activeModule)">
                                <PlatformIcon name="check" />Tinjau perubahan
                            </button>
                        </div>

                        <section v-if="reviewing[activeModule.id]" class="platform-module-catalog-review" :aria-labelledby="`catalog-review-title-${activeModule.id}`" :aria-describedby="fieldError(activeModule, 'confirmation') ? fieldErrorId(activeModule, 'confirmation') : undefined">
                            <h3 :id="`catalog-review-title-${activeModule.id}`" tabindex="-1">Tinjau sebelum menerapkan</h3>
                            <p v-if="fieldError(activeModule, 'confirmation')" :id="fieldErrorId(activeModule, 'confirmation')" class="platform-field-error" role="alert">{{ fieldError(activeModule, 'confirmation') }}</p>
                            <p>Status: <strong>{{ statusLabel(activeModule.status) }}</strong> → <strong>{{ statusLabel(drafts[activeModule.id].status) }}</strong>; versi: <strong>v{{ activeModule.version }}</strong> → <strong>v{{ drafts[activeModule.id].version }}</strong>.</p>
                            <div class="platform-module-catalog-review-impact">
                                <strong>{{ activeModule.affected_tenants.count }} tenant aktif memakai modul ini</strong>
                                <p v-if="!activeModule.affected_tenants.items.length">Belum ada tenant yang mengaktifkan modul ini.</p>
                                <small v-if="activeModule.affected_tenants.truncated">Daftar menampilkan 50 tenant pertama dari {{ activeModule.affected_tenants.count }}. Jumlah dicatat ulang saat perubahan disimpan.</small>
                                <small v-else>Jumlah tenant dihitung ulang saat perubahan disimpan.</small>
                            </div>
                            <div class="platform-module-catalog-review-actions">
                                <button type="button" class="platform-module-catalog-review-cancel" :disabled="saving[activeModule.id]" @click="cancelReview(activeModule)">Kembali mengedit</button>
                                <button type="button" class="platform-module-catalog-save" :disabled="saving[activeModule.id] || !isDirty(activeModule)" @click="apply(activeModule)"><PlatformIcon name="check" />{{ saving[activeModule.id] ? 'Menyimpan…' : 'Konfirmasi & terapkan' }}</button>
                            </div>
                        </section>
                    </section>
                </div>
            </aside>
        </div>
    </PlatformAppLayout>
</template>
