<script setup>
import '../../../css/platform-tenants.css';
import '../../../css/platform-tenant-installation.css';
import { computed, reactive, ref } from 'vue';
import { Head, router, usePage } from '@inertiajs/vue3';
import PlatformAppLayout from '@/Layouts/PlatformAppLayout.vue';
import PlatformIcon from '@/Components/Platform/PlatformIcon.vue';

const props = defineProps({
    operator: { type: Object, required: true },
    navigation: { type: Array, required: true },
    legacyPanelUrl: { type: String, default: null },
    result: { type: Object, default: null },
    draft: { type: Object, default: () => ({}) },
    draftStep: { type: Number, default: 1 },
    draftSaved: { type: Boolean, default: false },
    reservedSlugs: { type: Array, default: () => [] },
    subdomainSuffix: { type: String, default: '.pesantren.online' },
    actions: { type: Object, required: true },
});

const page = usePage();
const step = ref(Math.min(4, Math.max(1, props.draftStep || 1)));
const saving = ref(false);
const draftSaving = ref(false);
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
const errorFor = (key) => errors.value[key]?.[0] || '';
const hasInstallationError = computed(() => Boolean(errorFor('installation')));

function saveAndNext() {
    if (draftSaving.value || saving.value) return;
    if (step.value === 1 && (!form.name.trim() || !form.slug.trim() || !form.admin_email.trim())) return;
    draftSaving.value = true;
    router.post(props.actions.draft, { ...form, step: step.value }, {
        preserveScroll: true,
        preserveState: true,
        onSuccess: () => { step.value = Math.min(4, step.value + 1); },
        onFinish: () => { draftSaving.value = false; },
    });
}

function previousStep() {
    step.value = Math.max(1, step.value - 1);
}

function goToStep(number) {
    if (number <= step.value) step.value = number;
}

function submit() {
    if (saving.value) return;
    saving.value = true;
    router.post(props.actions.store, { ...form }, {
        preserveScroll: true,
        onFinish: () => { saving.value = false; },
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
        breadcrumb-group="Mitra"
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

            <div v-if="hasInstallationError" class="platform-tenant-installation-alert" role="alert">
                <PlatformIcon name="alert" /><span>{{ errorFor('installation') }}</span>
            </div>
            <div v-if="Object.keys(errors).length && !hasInstallationError" class="platform-tenant-installation-alert" role="alert">
                <PlatformIcon name="alert" /><span>Periksa kembali kolom yang ditandai sebelum memulai instalasi.</span>
            </div>
            <div v-if="draftSaved" class="platform-tenant-installation-saved" role="status">
                <PlatformIcon name="check" /><span>Draft instalasi tersimpan. Anda dapat kembali melanjutkannya kapan saja.</span>
            </div>

            <section v-if="result" class="platform-panel platform-tenant-installation-result" aria-labelledby="installation-result-title">
                <div class="platform-tenant-installation-result-heading">
                    <div>
                        <p class="platform-eyebrow">Instalasi selesai</p>
                        <h2 id="installation-result-title">{{ result.tenant_public_name || result.tenant_name }}</h2>
                        <p>Ruang kerja sudah dibuat. Simpan kredensial admin sekarang karena password hanya ditampilkan satu kali.</p>
                    </div>
                    <span class="platform-installation-result-status" :class="result.all_ok ? 'is-ok' : 'is-warning'"><i></i>{{ result.all_ok ? 'Semua cek lulus' : 'Perlu ditinjau' }}</span>
                </div>
                <div class="platform-installation-credentials">
                    <div><span>Tenant ID</span><strong>{{ result.tenant_id }}</strong><button type="button" @click="copyValue('tenant', result.tenant_id)">{{ copied === 'tenant' ? 'Tersalin' : 'Salin' }}</button></div>
                    <div><span>Email admin</span><strong>{{ result.credentials?.email }}</strong><button type="button" @click="copyValue('email', result.credentials?.email)">{{ copied === 'email' ? 'Tersalin' : 'Salin' }}</button></div>
                    <div><span>Password awal</span><strong>{{ result.credentials?.password || 'Admin sudah memiliki password' }}</strong><button v-if="result.credentials?.password" type="button" @click="copyValue('password', result.credentials.password)">{{ copied === 'password' ? 'Tersalin' : 'Salin' }}</button></div>
                </div>
                <div v-if="result.pending_custom_domains?.length" class="platform-installation-warning" role="status">
                    <PlatformIcon name="alert" /><span>Domain khusus {{ result.pending_custom_domains.join(', ') }} belum dapat dipakai sampai verifikasi TXT selesai. Gunakan subdomain platform pada tautan panel admin; verifikasi domain dapat dilanjutkan dari Detail Mitra.</span>
                </div>
                <div class="platform-installation-result-actions"><a class="platform-tenant-installation-primary-link" :href="result.admin_url" target="_blank" rel="noreferrer">Buka panel admin <PlatformIcon name="arrow" /></a><a :href="actions.list">Lihat daftar mitra</a></div>
                <div class="platform-installation-checks" aria-label="Hasil health check">
                    <div v-for="check in result.checks || []" :key="check.key" :class="check.ok ? 'is-ok' : 'is-failed'"><PlatformIcon :name="check.ok ? 'check' : 'alert'" /><span><strong>{{ check.label }}</strong><small>{{ check.detail }}</small></span></div>
                </div>
            </section>

            <section v-else class="platform-tenant-installation-layout">
                <main class="platform-panel platform-tenant-installation-card">
                    <div class="platform-tenant-installation-steps" aria-label="Langkah instalasi">
                        <button v-for="item in steps" :key="item.number" type="button" :class="{ 'is-current': step === item.number, 'is-done': step > item.number }" :aria-current="step === item.number ? 'step' : undefined" @click="goToStep(item.number)"><span>{{ step > item.number ? '✓' : item.number }}</span><strong>{{ item.label }}</strong><small>{{ item.description }}</small></button>
                    </div>

                    <div class="platform-installation-form-content">
                        <section v-if="step === 1" aria-labelledby="installation-step-1">
                            <p class="platform-eyebrow">Langkah 1</p><h2 id="installation-step-1">Identitas dan admin awal</h2><p class="platform-installation-help">Informasi ini menjadi identitas ruang kerja pusat dan akun superadmin pertama lembaga.</p>
                            <p class="platform-installation-help">Penanggung jawab adalah kontak lembaga untuk tindak lanjut platform. Email ini berbeda dari akun admin awal.</p>
                            <div class="platform-installation-grid">
                                <label class="platform-installation-field is-wide" for="installation-name"><span>Nama resmi lembaga *</span><input id="installation-name" v-model="form.name" type="text" maxlength="255" autocomplete="organization" placeholder="Nama resmi pesantren atau lembaga" /><small v-if="errorFor('name')" class="platform-field-error">{{ errorFor('name') }}</small></label>
                                <label class="platform-installation-field is-wide" for="installation-public-name"><span>Nama publik <em>(opsional, jika berbeda)</em></span><input id="installation-public-name" v-model="form.public_name" type="text" maxlength="255" autocomplete="organization" placeholder="Nama yang dikenal masyarakat" /><small>Kosongkan bila sama dengan nama resmi.</small><small v-if="errorFor('public_name')" class="platform-field-error">{{ errorFor('public_name') }}</small></label>
                                <label class="platform-installation-field" for="installation-slug"><span>ID tenant / slug *</span><input id="installation-slug" v-model="form.slug" type="text" maxlength="40" autocomplete="off" placeholder="pondok-al-hikmah" /><small>Huruf kecil, angka, dan tanda hubung.</small><small v-if="errorFor('slug')" class="platform-field-error">{{ errorFor('slug') }}</small></label>
                                <label class="platform-installation-field" for="installation-admin-email"><span>Email admin awal *</span><input id="installation-admin-email" v-model="form.admin_email" type="email" maxlength="255" autocomplete="email" placeholder="admin@lembaga.sch.id" /><small>Password kuat dibuat otomatis dan hanya ditampilkan sekali.</small><small v-if="errorFor('admin_email')" class="platform-field-error">{{ errorFor('admin_email') }}</small></label>
                                <label class="platform-installation-field" for="installation-contact-person"><span>Penanggung jawab / PIC <em>(opsional)</em></span><input id="installation-contact-person" v-model="form.contact_person" type="text" maxlength="150" autocomplete="name" placeholder="Nama penanggung jawab" /><small v-if="errorFor('contact_person')" class="platform-field-error">{{ errorFor('contact_person') }}</small></label>
                                <label class="platform-installation-field" for="installation-contact-email"><span>Email PIC <em>(opsional)</em></span><input id="installation-contact-email" v-model="form.contact_email" type="email" maxlength="150" autocomplete="email" placeholder="pic@lembaga.sch.id" /><small v-if="errorFor('contact_email')" class="platform-field-error">{{ errorFor('contact_email') }}</small></label>
                                <label class="platform-installation-field is-wide" for="installation-contact-phone"><span>Telepon / WhatsApp PIC <em>(opsional)</em></span><input id="installation-contact-phone" v-model="form.contact_phone" type="tel" maxlength="40" autocomplete="tel" placeholder="Nomor kontak penanggung jawab" /><small v-if="errorFor('contact_phone')" class="platform-field-error">{{ errorFor('contact_phone') }}</small></label>
                            </div>
                        </section>

                        <section v-else-if="step === 2" aria-labelledby="installation-step-2">
                            <p class="platform-eyebrow">Langkah 2</p><h2 id="installation-step-2">Domain ruang kerja</h2><p class="platform-installation-help">Subdomain platform dibuat otomatis. Domain publik dan domain sistem boleh ditambahkan sekarang atau nanti dari Detail Mitra.</p>
                            <div class="platform-installation-subdomain"><PlatformIcon name="globe" /><div><span>Subdomain platform</span><strong>{{ generatedSubdomain }}</strong></div></div>
                            <div class="platform-installation-grid">
                                <label class="platform-installation-field is-wide" for="installation-website"><span>Domain website publik <em>(opsional)</em></span><input id="installation-website" v-model="form.website_domain" type="text" maxlength="255" placeholder="alhikmah.sch.id" /><small>DNS domain harus diarahkan ke server sebelum situs publik dipakai.</small><small v-if="errorFor('website_domain')" class="platform-field-error">{{ errorFor('website_domain') }}</small></label>
                                <label class="platform-installation-field is-wide" for="installation-system"><span>Domain panel admin <em>(opsional)</em></span><input id="installation-system" v-model="form.sistem_domain" type="text" maxlength="255" placeholder="sistem.alhikmah.sch.id" /><small>Domain khusus baru aktif setelah verifikasi TXT. Panel awal tetap dibuka lewat subdomain platform.</small><small v-if="errorFor('sistem_domain')" class="platform-field-error">{{ errorFor('sistem_domain') }}</small></label>
                            </div>
                        </section>

                        <section v-else-if="step === 3" aria-labelledby="installation-step-3">
                            <p class="platform-eyebrow">Langkah 3</p><h2 id="installation-step-3">Profil awal</h2><p class="platform-installation-help">Semua field ini opsional. Admin lembaga dapat menyempurnakannya setelah ruang kerja aktif.</p>
                            <div class="platform-installation-grid">
                                <label class="platform-installation-field" for="installation-primary-color"><span>Warna utama</span><input id="installation-primary-color" v-model="form.primary_color" type="text" maxlength="7" placeholder="#14532d" /><small>Format hex, contoh #14532d.</small><small v-if="errorFor('primary_color')" class="platform-field-error">{{ errorFor('primary_color') }}</small></label>
                                <label class="platform-installation-field" for="installation-secondary-color"><span>Warna sekunder</span><input id="installation-secondary-color" v-model="form.secondary_color" type="text" maxlength="7" placeholder="#c2410c" /><small>Format hex, contoh #c2410c.</small><small v-if="errorFor('secondary_color')" class="platform-field-error">{{ errorFor('secondary_color') }}</small></label>
                                <label class="platform-installation-field" for="installation-latitude"><span>Latitude <em>(opsional)</em></span><input id="installation-latitude" v-model="form.latitude" type="number" min="-90" max="90" step="any" placeholder="-6.200000" /><small v-if="errorFor('latitude')" class="platform-field-error">{{ errorFor('latitude') }}</small></label>
                                <label class="platform-installation-field" for="installation-longitude"><span>Longitude <em>(opsional)</em></span><input id="installation-longitude" v-model="form.longitude" type="number" min="-180" max="180" step="any" placeholder="106.816666" /><small v-if="errorFor('longitude')" class="platform-field-error">{{ errorFor('longitude') }}</small></label>
                            </div>
                        </section>

                        <section v-else aria-labelledby="installation-step-4">
                            <p class="platform-eyebrow">Langkah 4</p><h2 id="installation-step-4">Konfirmasi instalasi</h2><p class="platform-installation-help">Periksa data sebelum memulai provisioning. Proses membuat database, menjalankan migrasi, seed fondasi, membuat admin, lalu menjalankan health check.</p>
                            <dl class="platform-installation-review"><div><dt>Nama resmi</dt><dd>{{ form.name || 'Belum diisi' }}</dd></div><div><dt>Nama publik</dt><dd>{{ form.public_name || form.name || 'Belum diisi' }}</dd></div><div><dt>ID tenant</dt><dd>{{ form.slug || 'Belum diisi' }}</dd></div><div><dt>Subdomain</dt><dd>{{ generatedSubdomain }}</dd></div><div><dt>Email admin awal</dt><dd>{{ form.admin_email || 'Belum diisi' }}</dd></div><div><dt>Penanggung jawab</dt><dd>{{ form.contact_person || 'Belum diisi' }}</dd></div><div><dt>Email PIC</dt><dd>{{ form.contact_email || 'Belum diisi' }}</dd></div><div><dt>Telepon PIC</dt><dd>{{ form.contact_phone || 'Belum diisi' }}</dd></div><div><dt>Website publik</dt><dd>{{ form.website_domain || 'Menggunakan subdomain' }}</dd></div><div><dt>Panel admin</dt><dd>{{ form.sistem_domain || generatedSubdomain }}</dd></div></dl>
                            <div class="platform-installation-warning"><PlatformIcon name="alert" /><span>Jangan menutup halaman selama proses berjalan. Password admin hanya dapat dilihat pada hasil instalasi ini.</span></div>
                        </section>
                    </div>

                    <footer class="platform-installation-form-footer"><button v-if="step > 1" type="button" class="platform-installation-secondary" @click="previousStep">Kembali</button><span v-else></span><button v-if="step < 4" type="button" class="platform-tenant-installation-primary" :disabled="draftSaving" @click="saveAndNext">{{ draftSaving ? 'Menyimpan…' : 'Simpan & lanjutkan' }} <PlatformIcon name="arrow" /></button><button v-else type="button" class="platform-tenant-installation-primary" :disabled="saving" @click="submit"><PlatformIcon name="server" />{{ saving ? 'Menyiapkan ruang kerja…' : 'Instal sekarang' }}</button></footer>
                </main>

                <aside class="platform-tenant-installation-side">
                    <section class="platform-panel platform-installation-info-card"><p class="platform-eyebrow">Alur aman</p><h2>Yang dikerjakan sistem</h2><ul><li>Database tenant dan migrasi modul dijalankan terisolasi.</li><li>Role, permission, branding, COA, kuota, dan AI default disiapkan idempoten.</li><li>Health check membaca hasil nyata sebelum kredensial diberikan.</li><li>Semua tindakan dicatat bersama petugas dan waktu.</li></ul></section>
                    <section class="platform-panel platform-installation-reserved-card"><p class="platform-eyebrow">ID yang dicadangkan</p><h2>Tidak dapat digunakan</h2><div><span v-for="reserved in reservedSlugs" :key="reserved">{{ reserved }}</span></div></section>
                </aside>
            </section>
        </div>
    </PlatformAppLayout>
</template>
