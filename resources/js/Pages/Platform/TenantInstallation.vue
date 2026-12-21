<script setup>
import '../../../css/platform-tenants.css';
import '../../../css/platform-tenant-installation.css';
import { computed, nextTick, reactive, ref } from 'vue';
import { Head, router, usePage } from '@inertiajs/vue3';
import PlatformAppLayout from '@/Layouts/PlatformAppLayout.vue';
import PlatformIcon from '@/Components/Platform/PlatformIcon.vue';
import PlatformState from '@/Components/Platform/PlatformState.vue';

const props = defineProps({
    operator: { type: Object, required: true },
    navigation: { type: Array, required: true },
    legacyPanelUrl: { type: String, default: null },
    result: { type: Object, default: null },
    draft: { type: Object, default: () => ({}) },
    draftStep: { type: Number, default: 1 },
    hasDraft: { type: Boolean, default: false },
    draftPersistent: { type: Boolean, default: false },
    draftSaved: { type: Boolean, default: false },
    installationAttempts: { type: Array, default: () => [] },
    reservedSlugs: { type: Array, default: () => [] },
    subdomainSuffix: { type: String, default: '.pesantren.online' },
    actions: { type: Object, required: true },
});

const page = usePage();
const step = ref(Math.min(4, Math.max(1, props.draftStep || 1)));
const saving = ref(false);
const draftSaving = ref(false);
const clearingDraft = ref(false);
const requestError = ref(false);
const requestUnauthorized = ref(false);
const requestAction = ref('');
const failedAction = ref('');
const copied = ref('');
const errors = computed(() => page.props.errors || {});
const form = reactive({
    name: props.draft?.name || '',
    public_name: props.draft?.public_name || '',
    slug: props.draft?.slug || '',
    admin_email: props.draft?.admin_email || '',
    contact_person: props.draft?.contact_person || '',
    contact_email: props.draft?.contact_email || '',
    contact_phone: props.draft?.contact_phone || '',
    website_domain: props.draft?.website_domain || '',
    sistem_domain: props.draft?.sistem_domain || '',
    primary_color: props.draft?.primary_color || '',
    secondary_color: props.draft?.secondary_color || '',
    latitude: props.draft?.latitude || '',
    longitude: props.draft?.longitude || '',
});

const steps = [
    { number: 1, label: 'Identitas', description: 'Nama dan akun admin' },
    { number: 2, label: 'Domain', description: 'Alamat ruang kerja' },
    { number: 3, label: 'Profil awal', description: 'Branding dan lokasi' },
    { number: 4, label: 'Konfirmasi', description: 'Review dan instal' },
];

const generatedSubdomain = computed(() => (form.slug.trim() || '{slug}') + props.subdomainSuffix);
const errorFor = (key) => {
    const value = errors.value[key];
    return Array.isArray(value) ? value[0] || '' : typeof value === 'string' ? value : '';
};
const errorId = (key) => 'installation-error-' + key;
const hasInstallationError = computed(() => Boolean(errorFor('installation')));
const validationFieldTargets = [
    { key: 'name', step: 1, id: 'installation-name' },
    { key: 'public_name', step: 1, id: 'installation-public-name' },
    { key: 'slug', step: 1, id: 'installation-slug' },
    { key: 'admin_email', step: 1, id: 'installation-admin-email' },
    { key: 'contact_person', step: 1, id: 'installation-contact-person' },
    { key: 'contact_email', step: 1, id: 'installation-contact-email' },
    { key: 'contact_phone', step: 1, id: 'installation-contact-phone' },
    { key: 'website_domain', step: 2, id: 'installation-website' },
    { key: 'sistem_domain', step: 2, id: 'installation-system' },
    { key: 'primary_color', step: 3, id: 'installation-primary-color' },
    { key: 'secondary_color', step: 3, id: 'installation-secondary-color' },
    { key: 'latitude', step: 3, id: 'installation-latitude' },
    { key: 'longitude', step: 3, id: 'installation-longitude' },
];
const formatDateTime = (value) => value
    ? new Intl.DateTimeFormat('id-ID', { dateStyle: 'medium', timeStyle: 'short' }).format(new Date(value))
    : 'Belum tercatat';

function handleHttpException(response) {
    requestUnauthorized.value = [401, 403].includes(response.status);
    requestError.value = !requestUnauthorized.value;
    failedAction.value = requestAction.value;
    return false;
}

function handleNetworkError() { requestError.value = true; failedAction.value = requestAction.value; return false; }

function saveAndNext() {
    if (draftSaving.value || saving.value || requestUnauthorized.value) return;
    if (step.value === 1 && (!form.name.trim() || !form.slug.trim() || !form.admin_email.trim())) return;
    draftSaving.value = true;
    requestError.value = false;
    requestAction.value = 'draft';
    router.post(props.actions.draft, { ...form, step: Math.min(4, step.value + 1) }, {
        preserveScroll: true,
        preserveState: true,
        onSuccess: () => { step.value = Math.min(4, step.value + 1); failedAction.value = ''; },
        onHttpException: handleHttpException,
        onNetworkError: handleNetworkError,
        onFinish: () => { draftSaving.value = false; requestAction.value = ''; },
    });
}

function clearDraft() {
    if (clearingDraft.value || saving.value || draftSaving.value) return;
    if (!window.confirm('Hapus draft instalasi yang tersimpan untuk akun operator Anda?')) return;

    clearingDraft.value = true;
    requestError.value = false;
    requestAction.value = 'clear-draft';
    router.delete(props.actions.clear_draft, {
        preserveScroll: true,
        onSuccess: () => {
            Object.keys(form).forEach((key) => { form[key] = ''; });
            step.value = 1;
            failedAction.value = '';
        },
        onHttpException: handleHttpException,
        onNetworkError: handleNetworkError,
        onFinish: () => { clearingDraft.value = false; requestAction.value = ''; },
    });
}

function previousStep() {
    step.value = Math.max(1, step.value - 1);
}

function goToStep(number) {
    if (number <= step.value) step.value = number;
}

function focusFirstValidationError(serverErrors) {
    const target = validationFieldTargets.find(({ key }) => Object.prototype.hasOwnProperty.call(serverErrors || {}, key));
    if (!target) return;

    step.value = target.step;
    nextTick(() => {
        const field = document.getElementById(target.id);
        if (!(field instanceof HTMLElement)) return;

        field.focus();
        field.scrollIntoView({ block: 'center', behavior: 'auto' });
    });
}

function submit() {
    if (saving.value || requestUnauthorized.value || props.result) return;
    saving.value = true;
    requestError.value = false;
    requestAction.value = 'install';
    router.post(props.actions.store, { ...form }, {
        preserveScroll: true,
        onSuccess: () => { failedAction.value = ''; },
        onError: (serverErrors) => { focusFirstValidationError(serverErrors); },
        onHttpException: handleHttpException,
        onNetworkError: handleNetworkError,
        onFinish: () => { saving.value = false; requestAction.value = ''; },
    });
}

async function copyValue(key, value) {
    if (!value || !navigator.clipboard) return;
    await navigator.clipboard.writeText(value);
    copied.value = key;
    window.setTimeout(() => { copied.value = ''; }, 1800);
}
</script>

<template>
    <Head title="Instalasi tenant" />
    <PlatformAppLayout
        :operator="operator"
        :navigation="navigation"
        :legacy-panel-url="legacyPanelUrl"
        breadcrumb-group="Mitra & Onboarding"
        breadcrumb-page="Instalasi tenant"
    >
        <div class="platform-content platform-tenant-installation-page">
            <div class="platform-tenant-installation-topline">
                <a class="platform-editor-back" :href="actions.list"><PlatformIcon name="arrow-left" />Kembali ke Mitra</a>
                <span class="platform-tenant-installation-state"><i></i>Provisioning terkontrol pusat</span>
            </div>

            <section class="platform-page-heading platform-tenant-installation-heading">
                <div>
                    <p class="platform-eyebrow">Mitra / ruang kerja baru</p>
                    <h1>Instalasi tenant</h1>
                    <p>Buat ruang kerja lembaga, siapkan database, dan pastikan fondasi modulnya sehat sebelum kredensial diserahkan.</p>
                </div>
                <div class="platform-tenant-installation-badge"><PlatformIcon name="shield" /><span>Hanya superadmin pusat</span></div>
            </section>

            <PlatformState v-if="requestUnauthorized" class="platform-panel" variant="unauthorized" title="Akses instalasi tenant tidak tersedia" message="Sesi atau izin Anda tidak lagi memberi akses. Detail provisioning dan kredensial disembunyikan." />
            <template v-else>
            <div v-if="hasInstallationError" class="platform-tenant-installation-alert" role="alert">
                <PlatformIcon name="alert" /><span>{{ errorFor('installation') }}</span>
            </div>
            <div v-if="Object.keys(errors).length && !hasInstallationError" class="platform-tenant-installation-alert" role="alert">
                <PlatformIcon name="alert" /><span>Periksa kembali kolom yang ditandai sebelum memulai instalasi.</span>
            </div>
            <div v-if="draftSaved || hasDraft" class="platform-tenant-installation-saved" role="status">
                <span class="platform-tenant-installation-saved-message"><PlatformIcon name="check" /><span>{{ draftPersistent ? (draftSaved ? 'Draft instalasi tersimpan dan bisa dilanjutkan setelah Anda masuk kembali.' : 'Draft instalasi tersimpan untuk akun operator Anda.') : 'Draft tersimpan pada sesi ini. Simpan lagi setelah penyimpanan draft pusat tersedia.' }}</span></span>
                <button v-if="hasDraft" type="button" class="platform-tenant-installation-clear-draft" :disabled="clearingDraft || saving || draftSaving" @click="clearDraft">{{ clearingDraft ? 'Menghapus…' : 'Hapus draft' }}</button>
            </div>
            <PlatformState v-if="requestError" variant="error" :title="failedAction === 'install' ? 'Status instalasi belum terkonfirmasi' : 'Simpanan draft belum terkonfirmasi'" :message="failedAction === 'install' ? 'Periksa daftar mitra untuk ID tenant yang sama sebelum mencoba instalasi lagi.' : 'Data yang sedang Anda isi tetap tersedia. Coba simpan draft kembali.'">
                <template #action><button v-if="failedAction === 'draft'" type="button" class="platform-tenant-installation-primary" @click="saveAndNext">Coba simpan lagi</button><a v-else class="platform-tenant-installation-primary-link" :href="actions.list">Periksa daftar mitra</a></template>
            </PlatformState>
            <PlatformState v-if="saving || draftSaving" compact variant="loading" :title="saving ? 'Menyiapkan ruang kerja tenant' : 'Menyimpan draft instalasi'" :message="saving ? 'Provisioning berjalan. Biarkan halaman terbuka sampai hasil muncul.' : 'Draft instalasi sedang disimpan.'" />

            <section v-if="result" class="platform-panel platform-tenant-installation-result" aria-labelledby="installation-result-title">
                <div class="platform-tenant-installation-result-heading">
                    <div>
                        <p class="platform-eyebrow">{{ result.all_ok ? 'Instalasi selesai' : 'Instalasi perlu ditinjau' }}</p>
                        <h2 id="installation-result-title">{{ result.tenant_public_name || result.tenant_name }}</h2>
                        <p v-if="result.all_ok">Ruang kerja siap. Simpan kredensial admin sekarang karena password hanya ditampilkan satu kali.</p>
                        <p v-else>Ruang kerja sudah tercatat tetapi tetap nonaktif. Jangan kirim ulang instalasi dengan ID yang sama; pemulihan provisioning perlu ditinjau secara teknis. Kredensial tidak ditampilkan sampai semua pemeriksaan lulus.</p>
                    </div>
                    <span class="platform-installation-result-status" :class="result.all_ok ? 'is-ok' : 'is-warning'"><i></i>{{ result.all_ok ? 'Semua cek lulus' : 'Perlu ditinjau' }}</span>
                </div>
                <div v-if="result.all_ok" class="platform-installation-credentials">
                    <div><span>Tenant ID</span><strong>{{ result.tenant_id }}</strong><button type="button" @click="copyValue('tenant', result.tenant_id)">{{ copied === 'tenant' ? 'Tersalin' : 'Salin' }}</button></div>
                    <div><span>Email admin</span><strong>{{ result.credentials?.email }}</strong><button type="button" @click="copyValue('email', result.credentials?.email)">{{ copied === 'email' ? 'Tersalin' : 'Salin' }}</button></div>
                    <div><span>Password awal</span><strong>{{ result.credentials?.password || 'Admin sudah memiliki password' }}</strong><button v-if="result.credentials?.password" type="button" @click="copyValue('password', result.credentials.password)">{{ copied === 'password' ? 'Tersalin' : 'Salin' }}</button></div>
                </div>
                <div v-if="result.pending_custom_domains?.length" class="platform-installation-warning" role="status">
                    <PlatformIcon name="alert" /><span>Domain khusus {{ result.pending_custom_domains.join(', ') }} belum dapat dipakai sampai verifikasi TXT selesai. Gunakan subdomain platform pada tautan panel admin; verifikasi domain dapat dilanjutkan dari Detail Mitra.</span>
                </div>
                <div class="platform-installation-result-actions"><a v-if="result.all_ok" class="platform-tenant-installation-primary-link" :href="result.admin_url" target="_blank" rel="noreferrer">Buka panel admin <PlatformIcon name="arrow" /></a><a :href="actions.list">Lihat daftar mitra</a></div>
                <div class="platform-installation-checks" aria-label="Hasil health check">
                    <div v-for="check in result.checks || []" :key="check.key" :class="check.ok ? 'is-ok' : 'is-failed'"><PlatformIcon :name="check.ok ? 'check' : 'alert'" /><span><strong>{{ check.label }}</strong><small>{{ check.detail }}</small></span></div>
                </div>
            </section>

            <section v-else class="platform-tenant-installation-layout">
                <div class="platform-panel platform-tenant-installation-card">
                    <div class="platform-tenant-installation-steps" aria-label="Langkah instalasi">
                        <button v-for="item in steps" :key="item.number" type="button" :class="{ 'is-current': step === item.number, 'is-done': step > item.number }" :aria-current="step === item.number ? 'step' : undefined" @click="goToStep(item.number)"><span>{{ step > item.number ? '✓' : item.number }}</span><strong>{{ item.label }}</strong><small>{{ item.description }}</small></button>
                    </div>

                    <div class="platform-installation-form-content">
                        <section v-if="step === 1" aria-labelledby="installation-step-1">
                            <p class="platform-eyebrow">Langkah 1</p><h2 id="installation-step-1">Identitas dan admin awal</h2><p class="platform-installation-help">Informasi ini menjadi identitas ruang kerja pusat dan akun superadmin pertama lembaga.</p>
                            <p class="platform-installation-help">Penanggung jawab adalah kontak lembaga untuk tindak lanjut platform. Email ini berbeda dari akun admin awal.</p>
                            <div class="platform-installation-grid">
                                <label class="platform-installation-field is-wide" for="installation-name"><span>Nama resmi lembaga *</span><input id="installation-name" v-model="form.name" type="text" maxlength="255" autocomplete="organization" placeholder="Nama resmi pesantren atau lembaga" :aria-invalid="Boolean(errorFor('name'))" :aria-describedby="errorFor('name') ? errorId('name') : undefined" /><small v-if="errorFor('name')" :id="errorId('name')" class="platform-field-error">{{ errorFor('name') }}</small></label>
                                <label class="platform-installation-field is-wide" for="installation-public-name"><span>Nama publik <em>(opsional, jika berbeda)</em></span><input id="installation-public-name" v-model="form.public_name" type="text" maxlength="255" autocomplete="organization" placeholder="Nama yang dikenal masyarakat" :aria-invalid="Boolean(errorFor('public_name'))" :aria-describedby="errorFor('public_name') ? errorId('public_name') : undefined" /><small>Kosongkan bila sama dengan nama resmi.</small><small v-if="errorFor('public_name')" :id="errorId('public_name')" class="platform-field-error">{{ errorFor('public_name') }}</small></label>
                                <label class="platform-installation-field" for="installation-slug"><span>ID tenant / slug *</span><input id="installation-slug" v-model="form.slug" type="text" maxlength="40" autocomplete="off" placeholder="pondok-al-hikmah" :aria-invalid="Boolean(errorFor('slug'))" :aria-describedby="errorFor('slug') ? errorId('slug') : undefined" /><small>Huruf kecil, angka, dan tanda hubung.</small><small v-if="errorFor('slug')" :id="errorId('slug')" class="platform-field-error">{{ errorFor('slug') }}</small></label>
                                <label class="platform-installation-field" for="installation-admin-email"><span>Email admin awal *</span><input id="installation-admin-email" v-model="form.admin_email" type="email" maxlength="255" autocomplete="email" placeholder="admin@lembaga.sch.id" :aria-invalid="Boolean(errorFor('admin_email'))" :aria-describedby="errorFor('admin_email') ? errorId('admin_email') : undefined" /><small>Password kuat dibuat otomatis dan hanya ditampilkan sekali.</small><small v-if="errorFor('admin_email')" :id="errorId('admin_email')" class="platform-field-error">{{ errorFor('admin_email') }}</small></label>
                                <label class="platform-installation-field" for="installation-contact-person"><span>Penanggung jawab / PIC <em>(opsional)</em></span><input id="installation-contact-person" v-model="form.contact_person" type="text" maxlength="150" autocomplete="name" placeholder="Nama penanggung jawab" :aria-invalid="Boolean(errorFor('contact_person'))" :aria-describedby="errorFor('contact_person') ? errorId('contact_person') : undefined" /><small v-if="errorFor('contact_person')" :id="errorId('contact_person')" class="platform-field-error">{{ errorFor('contact_person') }}</small></label>
                                <label class="platform-installation-field" for="installation-contact-email"><span>Email PIC <em>(opsional)</em></span><input id="installation-contact-email" v-model="form.contact_email" type="email" maxlength="150" autocomplete="email" placeholder="pic@lembaga.sch.id" :aria-invalid="Boolean(errorFor('contact_email'))" :aria-describedby="errorFor('contact_email') ? errorId('contact_email') : undefined" /><small v-if="errorFor('contact_email')" :id="errorId('contact_email')" class="platform-field-error">{{ errorFor('contact_email') }}</small></label>
                                <label class="platform-installation-field is-wide" for="installation-contact-phone"><span>Telepon / WhatsApp PIC <em>(opsional)</em></span><input id="installation-contact-phone" v-model="form.contact_phone" type="tel" maxlength="40" autocomplete="tel" placeholder="Nomor kontak penanggung jawab" :aria-invalid="Boolean(errorFor('contact_phone'))" :aria-describedby="errorFor('contact_phone') ? errorId('contact_phone') : undefined" /><small v-if="errorFor('contact_phone')" :id="errorId('contact_phone')" class="platform-field-error">{{ errorFor('contact_phone') }}</small></label>
                            </div>
                        </section>

                        <section v-else-if="step === 2" aria-labelledby="installation-step-2">
                            <p class="platform-eyebrow">Langkah 2</p><h2 id="installation-step-2">Domain ruang kerja</h2><p class="platform-installation-help">Subdomain platform dibuat otomatis. Domain publik dan domain sistem boleh ditambahkan sekarang atau nanti dari Detail Mitra.</p>
                            <div class="platform-installation-subdomain"><PlatformIcon name="globe" /><div><span>Subdomain platform</span><strong>{{ generatedSubdomain }}</strong></div></div>
                            <div class="platform-installation-grid">
                                <label class="platform-installation-field is-wide" for="installation-website"><span>Domain website publik <em>(opsional)</em></span><input id="installation-website" v-model="form.website_domain" type="text" maxlength="255" placeholder="alhikmah.sch.id" :aria-invalid="Boolean(errorFor('website_domain'))" :aria-describedby="errorFor('website_domain') ? errorId('website_domain') : undefined" /><small>DNS domain harus diarahkan ke server sebelum situs publik dipakai.</small><small v-if="errorFor('website_domain')" :id="errorId('website_domain')" class="platform-field-error">{{ errorFor('website_domain') }}</small></label>
                                <label class="platform-installation-field is-wide" for="installation-system"><span>Domain panel admin <em>(opsional)</em></span><input id="installation-system" v-model="form.sistem_domain" type="text" maxlength="255" placeholder="sistem.alhikmah.sch.id" :aria-invalid="Boolean(errorFor('sistem_domain'))" :aria-describedby="errorFor('sistem_domain') ? errorId('sistem_domain') : undefined" /><small>Domain khusus baru aktif setelah verifikasi TXT. Panel awal tetap dibuka lewat subdomain platform.</small><small v-if="errorFor('sistem_domain')" :id="errorId('sistem_domain')" class="platform-field-error">{{ errorFor('sistem_domain') }}</small></label>
                            </div>
                        </section>

                        <section v-else-if="step === 3" aria-labelledby="installation-step-3">
                            <p class="platform-eyebrow">Langkah 3</p><h2 id="installation-step-3">Profil awal</h2><p class="platform-installation-help">Semua field ini opsional. Admin lembaga dapat menyempurnakannya setelah ruang kerja aktif.</p>
                            <div class="platform-installation-grid">
                                <label class="platform-installation-field" for="installation-primary-color"><span>Warna utama</span><input id="installation-primary-color" v-model="form.primary_color" type="text" maxlength="7" placeholder="#14532d" :aria-invalid="Boolean(errorFor('primary_color'))" :aria-describedby="errorFor('primary_color') ? errorId('primary_color') : undefined" /><small>Format hex, contoh #14532d.</small><small v-if="errorFor('primary_color')" :id="errorId('primary_color')" class="platform-field-error">{{ errorFor('primary_color') }}</small></label>
                                <label class="platform-installation-field" for="installation-secondary-color"><span>Warna sekunder</span><input id="installation-secondary-color" v-model="form.secondary_color" type="text" maxlength="7" placeholder="#c2410c" :aria-invalid="Boolean(errorFor('secondary_color'))" :aria-describedby="errorFor('secondary_color') ? errorId('secondary_color') : undefined" /><small>Format hex, contoh #c2410c.</small><small v-if="errorFor('secondary_color')" :id="errorId('secondary_color')" class="platform-field-error">{{ errorFor('secondary_color') }}</small></label>
                                <label class="platform-installation-field" for="installation-latitude"><span>Latitude <em>(opsional)</em></span><input id="installation-latitude" v-model="form.latitude" type="number" min="-90" max="90" step="any" placeholder="-6.200000" :aria-invalid="Boolean(errorFor('latitude'))" :aria-describedby="errorFor('latitude') ? errorId('latitude') : undefined" /><small v-if="errorFor('latitude')" :id="errorId('latitude')" class="platform-field-error">{{ errorFor('latitude') }}</small></label>
                                <label class="platform-installation-field" for="installation-longitude"><span>Longitude <em>(opsional)</em></span><input id="installation-longitude" v-model="form.longitude" type="number" min="-180" max="180" step="any" placeholder="106.816666" :aria-invalid="Boolean(errorFor('longitude'))" :aria-describedby="errorFor('longitude') ? errorId('longitude') : undefined" /><small v-if="errorFor('longitude')" :id="errorId('longitude')" class="platform-field-error">{{ errorFor('longitude') }}</small></label>
                            </div>
                        </section>

                        <section v-else aria-labelledby="installation-step-4">
                            <p class="platform-eyebrow">Langkah 4</p><h2 id="installation-step-4">Konfirmasi instalasi</h2><p class="platform-installation-help">Periksa data sebelum memulai provisioning. Proses membuat database, menjalankan migrasi, seed fondasi, membuat admin, lalu menjalankan health check.</p>
                            <dl class="platform-installation-review"><div><dt>Nama resmi</dt><dd>{{ form.name || 'Belum diisi' }}</dd></div><div><dt>Nama publik</dt><dd>{{ form.public_name || form.name || 'Belum diisi' }}</dd></div><div><dt>ID tenant</dt><dd>{{ form.slug || 'Belum diisi' }}</dd></div><div><dt>Subdomain</dt><dd>{{ generatedSubdomain }}</dd></div><div><dt>Email admin awal</dt><dd>{{ form.admin_email || 'Belum diisi' }}</dd></div><div><dt>Penanggung jawab</dt><dd>{{ form.contact_person || 'Belum diisi' }}</dd></div><div><dt>Email PIC</dt><dd>{{ form.contact_email || 'Belum diisi' }}</dd></div><div><dt>Telepon PIC</dt><dd>{{ form.contact_phone || 'Belum diisi' }}</dd></div><div><dt>Website publik</dt><dd>{{ form.website_domain || 'Menggunakan subdomain' }}</dd></div><div><dt>Panel admin</dt><dd>{{ form.sistem_domain || generatedSubdomain }}</dd></div></dl>
                            <div class="platform-installation-warning"><PlatformIcon name="alert" /><span>Jangan menutup halaman selama proses berjalan. Password admin hanya dapat dilihat pada hasil instalasi ini.</span></div>
                        </section>
                    </div>

                    <footer class="platform-installation-form-footer"><button v-if="step > 1" type="button" class="platform-installation-secondary" @click="previousStep">Kembali</button><span v-else></span><button v-if="step < 4" type="button" class="platform-tenant-installation-primary" :disabled="draftSaving" :aria-busy="draftSaving" @click="saveAndNext">{{ draftSaving ? 'Menyimpan…' : 'Simpan & lanjutkan' }} <PlatformIcon name="arrow" /></button><button v-else type="button" class="platform-tenant-installation-primary" :disabled="saving || Boolean(result)" :aria-busy="saving" @click="submit"><PlatformIcon name="server" />{{ saving ? 'Menyiapkan ruang kerja…' : (result ? (result.all_ok ? 'Instalasi selesai' : 'Perlu peninjauan teknis') : 'Instal sekarang') }}</button></footer>
                </div>

                <aside class="platform-tenant-installation-side">
                    <section class="platform-panel platform-installation-attempts-card" aria-labelledby="installation-attempts-title">
                        <p class="platform-eyebrow">Riwayat proses</p>
                        <h2 id="installation-attempts-title">Status instalasi terbaru</h2>
                        <p class="platform-installation-attempts-note">Catatan ini tidak menjalankan ulang provisioning. Proses yang belum terkonfirmasi perlu pemeriksaan operator sebelum tindakan lanjutan.</p>
                        <p v-if="installationAttempts.length === 0" class="platform-installation-attempts-empty">Belum ada catatan instalasi.</p>
                        <ul v-else class="platform-installation-attempts-list">
                            <li v-for="attempt in installationAttempts" :key="attempt.id">
                                <div class="platform-installation-attempts-heading">
                                    <strong>{{ attempt.tenant_id }}</strong>
                                    <span :class="`is-${attempt.status}`">{{ attempt.status_label }}</span>
                                </div>
                                <p>{{ attempt.stage_label }}</p>
                                <small>{{ attempt.operator }} · {{ formatDateTime(attempt.finished_at || attempt.started_at) }}</small>
                            </li>
                        </ul>
                    </section>
                    <section class="platform-panel platform-installation-info-card"><p class="platform-eyebrow">Alur aman</p><h2>Yang dikerjakan sistem</h2><ul><li>Database tenant dan migrasi modul dijalankan terisolasi.</li><li>Role, permission, branding, COA, kuota, dan AI default disiapkan idempoten.</li><li>Health check membaca hasil nyata sebelum kredensial diberikan.</li><li>Semua tindakan dicatat bersama petugas dan waktu.</li></ul></section>
                    <section class="platform-panel platform-installation-reserved-card"><p class="platform-eyebrow">ID yang dicadangkan</p><h2>Tidak dapat digunakan</h2><div><span v-for="reserved in reservedSlugs" :key="reserved">{{ reserved }}</span></div></section>
                </aside>
            </section>
            </template>
        </div>
    </PlatformAppLayout>
</template>
