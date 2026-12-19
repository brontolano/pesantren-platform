<script setup>
import '../../../css/platform-module-activation.css';
import { computed, ref } from 'vue';
import { Head, router, usePage } from '@inertiajs/vue3';
import PlatformAppLayout from '@/Layouts/PlatformAppLayout.vue';
import PlatformIcon from '@/Components/Platform/PlatformIcon.vue';
import PlatformState from '@/Components/Platform/PlatformState.vue';
import { useDialogFocus } from '@/Shared/useDialogFocus';

const props = defineProps({ operator: Object, navigation: Array, legacyPanelUrl: String, tenantOptions: Array, tenant: Object, modules: Array, actions: Object });
const page = usePage();
const selectedTenant = ref(props.tenant?.id || '');
const moduleState = ref(Object.fromEntries((props.modules || []).map((module) => [module.key, Boolean(module.active)])));
const saving = ref(false);
const requestError = ref(false);
const requestUnauthorized = ref(false);
const saveOutcomeUnknown = ref(false);
const reviewOpen = ref(false);
const reviewDialog = ref(null);
useDialogFocus(reviewOpen, reviewDialog, closeReview);
const flashMessage = computed(() => page.props.flash?.success || '');
const flashWarning = computed(() => page.props.flash?.warning || '');
const groups = computed(() => [
    { key: 'core', label: 'Modul inti', eyebrow: 'Selalu tersedia', description: 'Fitur fondasi yang selalu aktif untuk setiap ruang kerja.', icon: 'shield' },
    { key: 'released', label: 'Modul tersedia', eyebrow: 'Bisa diatur per mitra', description: 'Pilih layanan yang sesuai kebutuhan dan tahap pendampingan lembaga.', icon: 'layers' },
    { key: 'restricted', label: 'Belum tersedia', eyebrow: 'Status katalog', description: 'Tampil sebagai informasi, tetapi belum dapat diaktifkan dari panel tenant.', icon: 'sparkles' },
]);
const groupedModules = computed(() => Object.fromEntries(
    groups.value.map((group) => [
        group.key,
        (props.modules || []).filter((module) => group.key === 'core'
            ? module.is_core
            : group.key === 'restricted'
                ? !module.is_core && module.status !== 'released'
                : !module.is_core && module.status === 'released'),
    ]),
));
const editableModules = computed(() => groupedModules.value.released || []);
const pendingChanges = computed(() => editableModules.value
    .filter((module) => Boolean(moduleState.value[module.key]) !== Boolean(module.active))
    .map((module) => ({
        key: module.key,
        label: module.label,
        enabled: Boolean(moduleState.value[module.key]),
        impact: module.impact || '',
        prerequisites: module.prerequisites || [],
        requiredSteps: (module.required_steps || []).map(requirementLabel),
    })));
const isDirty = computed(() => pendingChanges.value.length > 0);
const hasModules = computed(() => (props.modules || []).length > 0);

function chooseTenant() {
    if (requestUnauthorized.value) return;
    if (!selectedTenant.value) {
        window.location.href = props.actions.select;
        return;
    }
    window.location.href = `${props.actions.select}?tenant=${encodeURIComponent(selectedTenant.value)}`;
}

function handleHttpException(response) {
    requestUnauthorized.value = [401, 403].includes(response.status);
    requestError.value = !requestUnauthorized.value;
    if (requestUnauthorized.value) reviewOpen.value = false;
    return false;
}

function handleNetworkError() { requestError.value = true; return false; }

function handleSaveHttpException(response) {
    const handled = handleHttpException(response);
    if (!requestUnauthorized.value) saveOutcomeUnknown.value = true;
    return handled;
}

function handleSaveNetworkError() {
    saveOutcomeUnknown.value = true;
    handleNetworkError();
}

function syncModuleState(modules) {
    moduleState.value = Object.fromEntries((modules || []).map((module) => [module.key, Boolean(module.active)]));
}

function retry() {
    if (requestUnauthorized.value) return;
    requestError.value = false;
    router.reload({
        onSuccess: (response) => {
            syncModuleState(response.props.modules);
            requestError.value = false;
            saveOutcomeUnknown.value = false;
            reviewOpen.value = false;
        },
        onHttpException: handleHttpException,
        onNetworkError: handleNetworkError,
    });
}

function setAll(value) {
    editableModules.value.forEach((module) => { moduleState.value[module.key] = value; });
}

function toggle(key) {
    moduleState.value[key] = !moduleState.value[key];
}

function formatDate(value) {
    if (!value) return 'Belum pernah diaktifkan';
    const date = new Date(value);
    return Number.isNaN(date.getTime()) ? 'Belum ada data' : new Intl.DateTimeFormat('id-ID', { day: 'numeric', month: 'short', year: 'numeric' }).format(date);
}

function requirementLabel(value) {
    return {
        lembaga: 'profil lembaga',
        periode: 'periode akademik',
        halaqah: 'data halaqah',
        asrama: 'data asrama',
        coa: 'bagan akun',
        pegawai: 'data pegawai',
    }[value] || value;
}

function catalogStatusLabel(value) {
    return {
        pilot: 'Pilot terbatas',
        development: 'Pengembangan',
        planned: 'Direncanakan',
        unsupported: 'Belum didukung',
        released: 'Tersedia',
    }[value] || value;
}

function closeReview() {
    if (saving.value) return;
    reviewOpen.value = false;
}

function save() {
    if (!props.actions.save || saving.value || requestUnauthorized.value || !pendingChanges.value.length) return;
    saveOutcomeUnknown.value = false;
    reviewOpen.value = true;
}

function confirmSave() {
    if (!props.actions.save || saving.value || requestUnauthorized.value || saveOutcomeUnknown.value || !pendingChanges.value.length) return;
    saving.value = true;
    requestError.value = false;
    router.patch(props.actions.save, { modules: moduleState.value }, {
        preserveScroll: true,
        onSuccess: (response) => {
            syncModuleState(response.props.modules || props.modules);
            requestError.value = false;
            saveOutcomeUnknown.value = false;
            reviewOpen.value = false;
        },
        onError: () => {
            requestError.value = true;
            saveOutcomeUnknown.value = true;
        },
        onHttpException: handleSaveHttpException,
        onNetworkError: handleSaveNetworkError,
        onFinish: () => { saving.value = false; },
    });
}
</script>

<template>
    <Head title="Aktivasi modul" />
    <PlatformAppLayout :operator="operator" :navigation="navigation" :legacy-panel-url="legacyPanelUrl" breadcrumb-group="Ruang kerja / Mitra" breadcrumb-page="Aktivasi modul">
        <div class="platform-content platform-module-activation-page">
            <section class="platform-page-heading platform-module-activation-heading"><div><p class="platform-eyebrow">Konfigurasi ruang kerja</p><h1>Aktivasi modul</h1><p>Pilih layanan yang tersedia untuk setiap mitra. Prasyarat dan dampak ditampilkan sebelum perubahan disimpan.</p></div><a v-if="tenant" :href="actions.detail" class="platform-module-back-link"><PlatformIcon name="arrow-left" />Kembali ke mitra</a></section>
            <PlatformState v-if="requestUnauthorized" class="platform-panel" variant="unauthorized" title="Akses aktivasi modul tidak tersedia" message="Sesi atau izin Anda tidak lagi memberi akses. Data mitra dan modul disembunyikan." />
            <template v-else>
            <section class="platform-panel platform-module-activation-selector"><div><p class="platform-eyebrow">Langkah 1</p><h2>Pilih mitra</h2><p>Modul inti selalu tersedia. Modul pilihan dapat dinyalakan atau dimatikan sesuai paket dan kesiapan lembaga.</p></div><div class="platform-module-selector-control"><label for="module-tenant">Mitra</label><select id="module-tenant" v-model="selectedTenant" @change="chooseTenant"><option value="">Pilih mitra untuk melihat konfigurasi</option><option v-for="option in tenantOptions" :key="option.id" :value="option.id">{{ option.name }} · {{ option.status }}</option></select></div></section>
            <PlatformState v-if="requestError && !hasModules" variant="error" title="Konfigurasi modul gagal dimuat" message="Periksa koneksi lalu coba lagi."><template #action><button type="button" class="platform-module-primary" @click="retry">Coba lagi</button></template></PlatformState>
            <template v-else>
            <PlatformState v-if="requestError && hasModules && !reviewOpen" compact variant="stale" title="Pembaruan gagal" message="Konfigurasi menampilkan data terakhir yang berhasil dimuat."><template #action><button type="button" class="platform-module-secondary" @click="retry">Muat ulang</button></template></PlatformState>
            <template v-if="tenant && hasModules">
                <div v-if="flashWarning" class="platform-module-activation-alert is-warning" role="alert"><PlatformIcon name="alert" /><span>{{ flashWarning }}</span></div>
                <div v-if="flashMessage" class="platform-module-activation-alert is-success" role="status"><PlatformIcon name="check" /><span>{{ flashMessage }}</span></div>
                <section class="platform-module-activation-context"><div><span class="platform-module-activation-monogram">{{ tenant.name?.slice(0, 1) || 'M' }}</span><div><p class="platform-eyebrow">Langkah 2</p><h2>{{ tenant.name }}</h2><small>{{ tenant.id }} · status {{ tenant.status }}</small></div></div><div class="platform-module-activation-actions"><button type="button" class="platform-module-secondary" :disabled="!editableModules.length" @click="setAll(true)">Aktifkan semua pilihan</button><button type="button" class="platform-module-secondary" :disabled="!editableModules.length" @click="setAll(false)">Nonaktifkan semua pilihan</button><button type="button" class="platform-module-primary" :disabled="saving || !isDirty" @click="save"><PlatformIcon name="check" />{{ saving ? 'Menyimpan…' : 'Simpan perubahan' }}</button></div></section>
                <section v-for="group in groups" :key="group.key" class="platform-module-group"><div class="platform-module-group-heading"><div class="platform-module-group-icon"><PlatformIcon :name="group.icon" /></div><div><p class="platform-eyebrow">{{ group.eyebrow }}</p><h2>{{ group.label }}</h2><p>{{ group.description }}</p></div></div><div class="platform-module-grid"><article v-for="module in groupedModules[group.key]" :key="module.key" class="platform-module-card" :class="{ 'is-active': moduleState[module.key], 'is-locked': !module.editable }"><div class="platform-module-card-top"><span class="platform-module-state-dot"></span><span class="platform-module-card-status">{{ module.is_core ? 'Inti' : module.status === 'released' ? (moduleState[module.key] ? 'Aktif' : 'Nonaktif') : catalogStatusLabel(module.status) }}</span><button v-if="module.editable" type="button" class="platform-module-toggle" :class="{ 'is-on': moduleState[module.key] }" role="switch" :aria-checked="moduleState[module.key]" :aria-label="`Ubah status ${module.label}`" @click="toggle(module.key)"><span></span></button><span v-else class="platform-module-lock"><PlatformIcon name="lock" /></span></div><h3>{{ module.label }}</h3><p>{{ module.impact }}</p><small v-if="module.prerequisites?.length" class="platform-module-card-note"><strong>Prasyarat:</strong> {{ module.prerequisites.join(', ') }}</small><small v-if="module.required_steps?.length" class="platform-module-card-note"><strong>Setup:</strong> {{ module.required_steps.map(requirementLabel).join(', ') }}</small><p v-if="module.active" class="platform-module-card-state">{{ module.is_core ? 'Selalu aktif.' : `Aktif sejak ${formatDate(module.installed_at)}.` }}</p><p v-else-if="module.status === 'released'" class="platform-module-card-state">Belum diaktifkan untuk mitra ini.</p></article><div v-if="!groupedModules[group.key]?.length" class="platform-module-empty">Belum ada modul pada kategori ini.</div></div></section>
                <p v-if="isDirty" class="platform-module-unsaved" role="status">Ada perubahan yang belum disimpan.</p>
            </template>
            <PlatformState v-else variant="empty" :title="tenant ? 'Belum ada modul tersedia' : 'Pilih mitra untuk mulai'" :message="tenant ? 'Konfigurasi akan tampil setelah katalog menyediakan modul untuk mitra ini.' : 'Konfigurasi modul akan tampil setelah Anda memilih ruang kerja lembaga.'" />
            </template>
            </template>
        </div>
        <div v-if="reviewOpen && !requestUnauthorized" class="platform-module-review-backdrop" @click.self="closeReview">
            <section ref="reviewDialog" class="platform-module-review-dialog" role="dialog" aria-modal="true" aria-labelledby="module-review-title" aria-describedby="module-review-description" tabindex="-1" :aria-busy="saving">
                <button type="button" class="platform-module-review-close" aria-label="Tutup ringkasan" :disabled="saving" @click="closeReview">×</button>
                <p class="platform-eyebrow">Tinjau sebelum menyimpan</p>
                <h2 id="module-review-title">Perubahan modul · {{ tenant?.name || 'Mitra' }}</h2>
                <p id="module-review-description" class="platform-module-review-intro">Periksa dampak, prasyarat katalog, dan setup wajib untuk setiap perubahan. Server akan memeriksa ulang dependensi sebelum menyimpan.</p>
                <div class="platform-module-review-list">
                    <article v-for="change in pendingChanges" :key="change.key" class="platform-module-review-item">
                        <div class="platform-module-review-item-heading">
                            <div><span class="platform-eyebrow">{{ change.enabled ? 'Akan diaktifkan' : 'Akan dinonaktifkan' }}</span><h3>{{ change.label }}</h3></div>
                            <span class="platform-module-review-status" :class="change.enabled ? 'is-enable' : 'is-disable'">{{ change.enabled ? 'Aktif' : 'Nonaktif' }}</span>
                        </div>
                        <dl class="platform-module-review-details">
                            <div><dt>Dampak</dt><dd>{{ change.enabled ? (change.impact || 'Dampak belum dijelaskan dalam katalog.') : 'Menu dan kemampuan modul ini tidak tersedia saat statusnya nonaktif.' }}</dd></div>
                            <div><dt>Prasyarat katalog</dt><dd>{{ change.prerequisites.length ? change.prerequisites.join(', ') : 'Tidak ada prasyarat katalog yang tercatat.' }}</dd></div>
                            <div><dt>Setup wajib</dt><dd>{{ change.requiredSteps.length ? change.requiredSteps.join(', ') : 'Tidak ada langkah setup wajib yang tercatat.' }}</dd></div>
                        </dl>
                    </article>
                </div>
                <PlatformState v-if="saveOutcomeUnknown" compact variant="error" title="Status penyimpanan belum dapat dipastikan" message="Jangan kirim ulang perubahan ini. Muat ulang status dari server untuk mengetahui modul yang sudah tersimpan.">
                    <template #action><button type="button" class="platform-module-primary" @click="retry">Muat ulang status</button></template>
                </PlatformState>
                <p v-else-if="requestError" class="platform-module-review-error" role="alert">Penyimpanan gagal. Muat ulang status server sebelum melakukan perubahan lagi.</p>
                <div class="platform-module-review-actions">
                    <button type="button" class="platform-module-secondary" :disabled="saving" @click="closeReview">Kembali</button>
                    <button type="button" class="platform-module-primary" :disabled="saving || saveOutcomeUnknown || !pendingChanges.length" @click="confirmSave"><PlatformIcon name="check" />{{ saving ? 'Menyimpan…' : 'Konfirmasi dan simpan' }}</button>
                </div>
            </section>
        </div>
    </PlatformAppLayout>
</template>
