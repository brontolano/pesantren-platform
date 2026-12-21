<script setup>
import '../../../css/platform-media-settings.css';
import { computed, ref } from 'vue';
import { Head, router, usePage } from '@inertiajs/vue3';
import PlatformAppLayout from '@/Layouts/PlatformAppLayout.vue';
import PlatformIcon from '@/Components/Platform/PlatformIcon.vue';

const props = defineProps({
    operator: { type: Object, required: true },
    navigation: { type: Array, required: true },
    legacyPanelUrl: { type: String, required: true },
    setting: { type: Object, required: true },
    actions: { type: Object, required: true },
});

const page = usePage();
const quotaGb = ref(props.setting.quota_gb);
const isSaving = ref(false);
const localError = ref('');
const usagePercent = computed(() => props.setting.usage_percent === null ? 0 : props.setting.usage_percent);
const quotaError = computed(() => localError.value || page.props.errors?.quota_gb || '');

function save() {
    if (isSaving.value) return;
    isSaving.value = true;
    localError.value = '';
    router.patch(props.actions.update, { quota_gb: quotaGb.value }, {
        preserveScroll: true,
        onError: (errors) => { localError.value = errors.quota_gb || 'Kuota belum dapat disimpan.'; },
        onFinish: () => { isSaving.value = false; },
    });
}
</script>

<template>
    <Head title="Kuota Media Pusat" />
    <PlatformAppLayout
        :operator="operator"
        :navigation="navigation"
        :legacy-panel-url="legacyPanelUrl"
        breadcrumb-group="AI & Konten"
        breadcrumb-page="Kuota Media"
    >
        <div class="platform-content platform-media-settings-page">
            <section class="platform-page-heading platform-media-settings-heading">
                <div>
                    <p class="platform-eyebrow">AI &amp; Konten · Blog Pusat</p>
                    <h1>Kuota Pustaka Media</h1>
                    <p>Atur kapasitas media pusat setelah tier server resmi dinaikkan melalui SOP kantor.</p>
                </div>
                <a class="platform-media-settings-back" :href="actions.media"><PlatformIcon name="layers" />Kembali ke Pustaka Media</a>
            </section>

            <nav class="platform-subnav-links" aria-label="Area media pusat">
                <a href="/platform/central-media-files">Pustaka Media</a>
                <a href="/platform/central-media-upload-attempts">Upload Gagal</a>
                <a href="/platform/central-media-settings" class="is-active" aria-current="page">Kuota Media</a>
            </nav>

            <section class="platform-media-settings-grid" aria-label="Ringkasan kapasitas media">
                <article class="platform-panel platform-media-capacity-card">
                    <div class="platform-media-capacity-head">
                        <div><p class="platform-eyebrow">Kapasitas aktif</p><h2>{{ setting.quota_label }}</h2></div>
                        <span class="platform-media-capacity-icon"><PlatformIcon name="server" /></span>
                    </div>
                    <div class="platform-media-progress" role="progressbar" :aria-valuenow="usagePercent" aria-valuemin="0" aria-valuemax="100" :aria-label="`Pemakaian ${usagePercent}%`"><span :style="{ width: `${usagePercent}%` }"></span></div>
                    <div class="platform-media-capacity-meta"><span>Terpakai <strong>{{ setting.used_label }}</strong></span><span>Tersisa <strong>{{ setting.remaining_label }}</strong></span></div>
                    <p v-if="setting.measurement_status === 'failed'" class="platform-media-settings-alert" role="alert"><PlatformIcon name="alert" />{{ setting.measurement_message }}</p>
                </article>

                <article class="platform-panel platform-media-policy-card">
                    <p class="platform-eyebrow">Kebijakan media</p>
                    <h2>Upload tetap terukur</h2>
                    <dl><div><dt>Batas satu file</dt><dd>{{ setting.max_file_mb }} MB</dd></div><div><dt>Pembersihan orphan</dt><dd>{{ setting.orphan_retention_days }} hari</dd></div><div><dt>Visibilitas draf</dt><dd>Privat sampai terbit</dd></div></dl>
                </article>
            </section>

            <section class="platform-panel platform-media-settings-form" aria-labelledby="media-settings-form-title">
                <div class="platform-panel-header"><div><p class="platform-eyebrow">Tier storage</p><h2 id="media-settings-form-title">Perbarui kuota pusat</h2><p>Nilai ini mengubah batas aplikasi saja. Upgrade server dan penambahan kapasitas harus disetujui serta dikerjakan melalui SOP kantor.</p></div></div>
                <form @submit.prevent="save">
                    <label for="central-media-quota">Kuota media pusat (GB)<span class="platform-required">*</span></label>
                    <div class="platform-media-settings-input-row"><input id="central-media-quota" v-model.number="quotaGb" type="number" min="1" max="100000" step="1" inputmode="numeric" required :aria-invalid="Boolean(quotaError)" :aria-describedby="quotaError ? 'central-media-quota-error' : undefined" /><span>GB</span><button class="platform-primary-button" type="submit" :disabled="isSaving">{{ isSaving ? 'Menyimpan…' : 'Simpan kuota' }}</button></div>
                    <p v-if="quotaError" id="central-media-quota-error" class="platform-media-settings-error" role="alert">{{ quotaError }}</p>
                    <p class="platform-media-settings-help"><PlatformIcon name="info" />Kapasitas penuh tidak memaksa upgrade otomatis. Sistem menolak upload yang melewati batas dan menampilkan arahan pengajuan upgrade tier.</p>
                </form>
            </section>
        </div>
    </PlatformAppLayout>
</template>
