<script setup>
import '../../../css/platform-module-activation.css';
import { computed, ref } from 'vue';
import { Head, router, usePage } from '@inertiajs/vue3';
import PlatformAppLayout from '@/Layouts/PlatformAppLayout.vue';
import PlatformIcon from '@/Components/Platform/PlatformIcon.vue';

const props = defineProps({ operator: Object, navigation: Array, legacyPanelUrl: String, tenantOptions: Array, tenant: Object, modules: Array, actions: Object });
const page = usePage();
const selectedTenant = ref(props.tenant?.id || '');
const moduleState = ref(Object.fromEntries((props.modules || []).map((module) => [module.key, Boolean(module.active)])));
const saving = ref(false);
const changed = ref(false);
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
const isDirty = computed(() => changed.value);

function chooseTenant() {
    if (!selectedTenant.value) {
        window.location.href = props.actions.select;
        return;
    }
    window.location.href = `${props.actions.select}?tenant=${encodeURIComponent(selectedTenant.value)}`;
}

function setAll(value) {
    editableModules.value.forEach((module) => { moduleState.value[module.key] = value; });
    changed.value = true;
}

function toggle(key) {
    moduleState.value[key] = !moduleState.value[key];
    changed.value = true;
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

function save() {
    if (!props.actions.save || saving.value) return;
    saving.value = true;
    router.patch(props.actions.save, { modules: moduleState.value }, {
        preserveScroll: true,
        onSuccess: () => { changed.value = false; },
        onFinish: () => { saving.value = false; },
    });
}
</script>

<template>
    <Head title="Aktivasi modul" />
    <PlatformAppLayout :operator="operator" :navigation="navigation" :legacy-panel-url="legacyPanelUrl" breadcrumb-group="Ruang kerja / Mitra" breadcrumb-page="Aktivasi modul">
        <div class="platform-content platform-module-activation-page">
            <section class="platform-page-heading platform-module-activation-heading"><div><p class="platform-eyebrow">Konfigurasi ruang kerja</p><h1>Aktivasi modul</h1><p>Pilih layanan yang tersedia untuk setiap mitra. Prasyarat dan dampak ditampilkan sebelum perubahan disimpan.</p></div><a v-if="tenant" :href="actions.detail" class="platform-module-back-link"><PlatformIcon name="arrow-left" />Kembali ke mitra</a></section>
            <section class="platform-panel platform-module-activation-selector"><div><p class="platform-eyebrow">Langkah 1</p><h2>Pilih mitra</h2><p>Modul inti selalu tersedia. Modul pilihan dapat dinyalakan atau dimatikan sesuai paket dan kesiapan lembaga.</p></div><div class="platform-module-selector-control"><label for="module-tenant">Mitra</label><select id="module-tenant" v-model="selectedTenant" @change="chooseTenant"><option value="">Pilih mitra untuk melihat konfigurasi</option><option v-for="option in tenantOptions" :key="option.id" :value="option.id">{{ option.name }} · {{ option.status }}</option></select></div></section>
            <template v-if="tenant">
                <div v-if="flashWarning" class="platform-module-activation-alert is-warning" role="alert"><PlatformIcon name="alert" /><span>{{ flashWarning }}</span></div>
                <div v-if="flashMessage" class="platform-module-activation-alert is-success" role="status"><PlatformIcon name="check" /><span>{{ flashMessage }}</span></div>
                <section class="platform-module-activation-context"><div><span class="platform-module-activation-monogram">{{ tenant.name?.slice(0, 1) || 'M' }}</span><div><p class="platform-eyebrow">Langkah 2</p><h2>{{ tenant.name }}</h2><small>{{ tenant.id }} · status {{ tenant.status }}</small></div></div><div class="platform-module-activation-actions"><button type="button" class="platform-module-secondary" :disabled="!editableModules.length" @click="setAll(true)">Aktifkan semua pilihan</button><button type="button" class="platform-module-secondary" :disabled="!editableModules.length" @click="setAll(false)">Nonaktifkan semua pilihan</button><button type="button" class="platform-module-primary" :disabled="saving || !isDirty" @click="save"><PlatformIcon name="check" />{{ saving ? 'Menyimpan…' : 'Simpan perubahan' }}</button></div></section>
                <section v-for="group in groups" :key="group.key" class="platform-module-group"><div class="platform-module-group-heading"><div class="platform-module-group-icon"><PlatformIcon :name="group.icon" /></div><div><p class="platform-eyebrow">{{ group.eyebrow }}</p><h2>{{ group.label }}</h2><p>{{ group.description }}</p></div></div><div class="platform-module-grid"><article v-for="module in groupedModules[group.key]" :key="module.key" class="platform-module-card" :class="{ 'is-active': moduleState[module.key], 'is-locked': !module.editable }"><div class="platform-module-card-top"><span class="platform-module-state-dot"></span><span class="platform-module-card-status">{{ module.is_core ? 'Inti' : module.status === 'released' ? (moduleState[module.key] ? 'Aktif' : 'Nonaktif') : catalogStatusLabel(module.status) }}</span><button v-if="module.editable" type="button" class="platform-module-toggle" :class="{ 'is-on': moduleState[module.key] }" role="switch" :aria-checked="moduleState[module.key]" :aria-label="`Ubah status ${module.label}`" @click="toggle(module.key)"><span></span></button><span v-else class="platform-module-lock"><PlatformIcon name="lock" /></span></div><h3>{{ module.label }}</h3><p>{{ module.impact }}</p><small v-if="module.prerequisites?.length" class="platform-module-card-note"><strong>Prasyarat:</strong> {{ module.prerequisites.join(', ') }}</small><small v-if="module.required_steps?.length" class="platform-module-card-note"><strong>Setup:</strong> {{ module.required_steps.map(requirementLabel).join(', ') }}</small><p v-if="module.active" class="platform-module-card-state">{{ module.is_core ? 'Selalu aktif.' : `Aktif sejak ${formatDate(module.installed_at)}.` }}</p><p v-else-if="module.status === 'released'" class="platform-module-card-state">Belum diaktifkan untuk mitra ini.</p></article><div v-if="!groupedModules[group.key]?.length" class="platform-module-empty">Belum ada modul pada kategori ini.</div></div></section>
                <p v-if="isDirty" class="platform-module-unsaved" role="status">Ada perubahan yang belum disimpan.</p>
            </template>
            <section v-else class="platform-panel platform-module-empty-state"><span class="platform-module-empty-state-icon"><PlatformIcon name="layers" /></span><h2>Pilih mitra untuk mulai</h2><p>Konfigurasi modul akan tampil setelah Anda memilih ruang kerja lembaga.</p></section>
        </div>
    </PlatformAppLayout>
</template>
