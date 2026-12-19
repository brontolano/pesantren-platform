<script setup>
import '../../../css/platform-tenants.css';
import '../../../css/platform-tenant-editor.css';
import { computed, reactive, ref } from 'vue';
import { Head, router, usePage } from '@inertiajs/vue3';
import PlatformAppLayout from '@/Layouts/PlatformAppLayout.vue';
import PlatformIcon from '@/Components/Platform/PlatformIcon.vue';

const props = defineProps({
    operator: Object,
    navigation: Array,
    legacyPanelUrl: String,
    mode: { type: String, default: 'create' },
    tenant: Object,
    subdomainSuffix: { type: String, default: '.pesantren.online' },
    statusOptions: { type: Array, default: () => [] },
    actions: Object,
});

const page = usePage();
const saving = ref(false);
const isEdit = computed(() => props.mode === 'edit');
const title = computed(() => isEdit.value ? 'Edit profil mitra' : 'Tambah mitra');
const description = computed(() => isEdit.value
    ? 'Perbarui identitas, kontak, lokasi, status, dan pemetaan domain tanpa meninggalkan ruang kerja pusat.'
    : 'Buat ruang kerja lembaga baru dengan identitas dan domain yang siap diproses oleh tim pusat.');
const errors = computed(() => page.props.errors || {});
const form = reactive({
    id: props.tenant?.id || '',
    name: props.tenant?.name || '',
    public_name: props.tenant?.public_name || '',
    contact_person: props.tenant?.contact_person || '',
    contact_email: props.tenant?.contact_email || '',
    contact_phone: props.tenant?.contact_phone || '',
    contact_address: props.tenant?.contact_address || '',
    location_latitude: props.tenant?.location_latitude ?? '',
    location_longitude: props.tenant?.location_longitude ?? '',
    status: props.tenant?.status || 'registered',
    support_access_policy: props.tenant?.support_access_policy || 'case_assigned_audited',
    primary_domain: props.tenant?.primary_domain || '',
    website_domain: props.tenant?.website_domain || '',
    sistem_domain: props.tenant?.sistem_domain || '',
});

const statusLabel = computed(() => props.statusOptions.find((item) => item.value === form.status)?.label || 'Terdaftar');
const activeHint = computed(() => ['registered', 'active'].includes(form.status)
    ? 'Ruang kerja tetap dapat dipakai sesuai status lifecycle.'
    : 'Akses layanan akan dibatasi sesuai status lifecycle.');

function errorFor(key) {
    return errors.value[key]?.[0] || '';
}

const editableFields = [
    ['name', 'Nama resmi'],
    ['public_name', 'Nama publik'],
    ['contact_person', 'Nama PIC'],
    ['contact_email', 'Email utama'],
    ['contact_phone', 'Nomor WhatsApp/telepon'],
    ['contact_address', 'Alamat korespondensi'],
    ['status', 'Status mitra'],
    ['support_access_policy', 'Kebijakan akses isi tiket'],
    ['location_latitude', 'Latitude'],
    ['location_longitude', 'Longitude'],
    ['primary_domain', 'Subdomain fallback'],
    ['website_domain', 'Domain website publik'],
    ['sistem_domain', 'Domain sistem/login'],
];
const domainFields = new Set(['primary_domain', 'website_domain', 'sistem_domain']);

function normalizeValue(key, value) {
    const normalized = String(value ?? '').trim();
    if (key === 'support_access_policy' && normalized === '') return 'case_assigned_audited';
    return domainFields.has(key) ? normalized.toLowerCase() : normalized;
}

function changedFields() {
    return editableFields
        .filter(([key]) => normalizeValue(key, form[key]) !== normalizeValue(key, props.tenant?.[key]))
        .map(([key, label]) => ({ key, label }));
}

function displayChangeValue(key, value) {
    if (key === 'status') return props.statusOptions.find((item) => item.value === value)?.label || String(value || '—');
    if (key === 'support_access_policy') return value === 'tenant_approval_required' ? 'Persetujuan admin tenant wajib' : 'Petugas kasus + audit';
    return String(value ?? '').trim() || '—';
}

function save() {
    if (saving.value) return;
    const changes = isEdit.value ? changedFields() : [];
    const domainChanged = changes.some(({ key }) => domainFields.has(key));

    if (isEdit.value && changes.length === 0) {
        window.alert('Tidak ada perubahan untuk disimpan.');
        return;
    }

    if (isEdit.value) {
        const summary = changes.map(({ key, label }) => `• ${label}: ${displayChangeValue(key, props.tenant?.[key])} → ${displayChangeValue(key, form[key])}`).join('\n');
        const customDomainChanged = changes.some(({ key }) => ['website_domain', 'sistem_domain'].includes(key));
        const impact = domainChanged
            ? `\n\nDampak domain: pemetaan lama akan dilepas.${customDomainChanged ? ' Domain kustom baru belum melayani situs atau login sampai verifikasi TXT berhasil.' : ' Subdomain platform baru akan menjadi jalur fallback.'}`
            : '';
        if (!window.confirm(`Konfirmasi perubahan untuk ${props.tenant?.public_name || props.tenant?.name}:\n\n${summary}${impact}\n\nPerubahan akan dicatat pada audit pusat.`)) return;
    } else {
        const enteredSubdomain = normalizeValue('primary_domain', form.primary_domain);
        const resolvedSubdomain = enteredSubdomain && !enteredSubdomain.includes('.')
            ? `${enteredSubdomain}${props.subdomainSuffix}`
            : enteredSubdomain || 'belum diisi';
        const customDomains = [form.website_domain, form.sistem_domain].filter((value) => String(value || '').trim());
        const domainSummary = [resolvedSubdomain, ...customDomains].join('\n• ');
        const supportPolicy = displayChangeValue('support_access_policy', form.support_access_policy);
        if (!window.confirm(`Buat ruang kerja untuk ${form.public_name || form.name || 'mitra baru'}?\n\nID tenant: ${form.id || 'belum diisi'}\nDomain yang didaftarkan:\n• ${domainSummary}\nKebijakan isi tiket: ${supportPolicy}\n\nTindakan ini memprovision database tenant dan akun admin awal. Password awal hanya ditampilkan satu kali; domain kustom menunggu verifikasi TXT sebelum menerima trafik.`)) return;
    }

    saving.value = true;
    const data = { ...form, _method: isEdit.value ? 'patch' : undefined };
    if (isEdit.value) {
        data.confirm_changes = true;
        if (domainChanged) data.confirm_domain_change = true;
    }
    router.post(props.actions.save, data, {
        preserveScroll: true,
        onFinish: () => { saving.value = false; },
    });
}
</script>

<template>
    <Head :title="title" />
    <PlatformAppLayout :operator="operator" :navigation="navigation" :legacy-panel-url="legacyPanelUrl" breadcrumb-group="Ruang kerja / Mitra" :breadcrumb-page="title">
        <div class="platform-content platform-tenant-editor-page">
            <div class="platform-tenant-editor-topline">
                <a class="platform-editor-back" :href="actions.list"><PlatformIcon name="arrow-left" />Kembali ke Mitra</a>
                <span class="platform-tenant-editor-mode"><i></i>{{ isEdit ? 'Perubahan profil' : 'Mitra baru' }}</span>
            </div>

            <section class="platform-page-heading platform-tenant-editor-heading">
                <div>
                    <p class="platform-eyebrow">Mitra / {{ isEdit ? 'profil' : 'ruang kerja baru' }}</p>
                    <h1>{{ title }}</h1>
                    <p>{{ description }}</p>
                </div>
                <button type="button" class="platform-tenant-editor-save" :disabled="saving" @click="save">
                    <PlatformIcon name="check" />{{ saving ? 'Menyimpan…' : (isEdit ? 'Simpan perubahan' : 'Buat ruang kerja') }}
                </button>
            </section>

            <div v-if="Object.keys(errors).length" class="platform-tenant-editor-alert" role="alert">
                <PlatformIcon name="alert" /><span>{{ errorFor('confirm_changes') || errorFor('confirm_domain_change') || 'Periksa kembali kolom yang ditandai sebelum menyimpan.' }}</span>
            </div>

            <div class="platform-tenant-editor-layout">
                <div class="platform-tenant-editor-main">
                    <section class="platform-panel platform-tenant-editor-card">
                        <div class="platform-tenant-editor-section-heading"><div><p class="platform-eyebrow">Identitas lembaga</p><h2>Informasi dasar</h2></div><span>Langkah 1</span></div>
                        <div class="platform-tenant-editor-grid">
                            <label v-if="!isEdit" class="platform-editor-field" for="tenant-id"><span>ID tenant</span><input id="tenant-id" v-model="form.id" type="text" maxlength="255" autocomplete="off" placeholder="contoh: pondok-al-hikmah" :aria-invalid="Boolean(errorFor('id'))" :aria-describedby="errorFor('id') ? 'tenant-id-error' : undefined" /><small>Gunakan huruf, angka, tanda hubung, atau garis bawah. ID tidak dapat diubah setelah dibuat.</small><small v-if="errorFor('id')" id="tenant-id-error" class="platform-field-error">{{ errorFor('id') }}</small></label>
                            <label class="platform-editor-field" for="tenant-name"><span>Nama resmi lembaga *</span><input id="tenant-name" v-model="form.name" type="text" maxlength="255" autocomplete="organization" placeholder="Nama resmi pesantren atau lembaga" :aria-invalid="Boolean(errorFor('name'))" :aria-describedby="errorFor('name') ? 'tenant-name-error' : undefined" /><small v-if="errorFor('name')" id="tenant-name-error" class="platform-field-error">{{ errorFor('name') }}</small></label>
                            <label class="platform-editor-field" for="tenant-public-name"><span>Nama publik <em>(opsional, jika berbeda)</em></span><input id="tenant-public-name" v-model="form.public_name" type="text" maxlength="255" autocomplete="organization" placeholder="Nama yang dikenal masyarakat" :aria-invalid="Boolean(errorFor('public_name'))" :aria-describedby="errorFor('public_name') ? 'tenant-public-name-error' : undefined" /><small>Kosongkan bila sama dengan nama resmi.</small><small v-if="errorFor('public_name')" id="tenant-public-name-error" class="platform-field-error">{{ errorFor('public_name') }}</small></label>
                        </div>
                    </section>

                    <section class="platform-panel platform-tenant-editor-card">
                        <div class="platform-tenant-editor-section-heading"><div><p class="platform-eyebrow">Kontak internal</p><h2>PIC dan alamat korespondensi</h2></div><span>Langkah 2</span></div>
                        <div class="platform-tenant-editor-grid">
                            <label class="platform-editor-field" for="contact-person"><span>Nama PIC</span><input id="contact-person" v-model="form.contact_person" type="text" maxlength="150" autocomplete="name" placeholder="Nama penanggung jawab" :aria-invalid="Boolean(errorFor('contact_person'))" :aria-describedby="errorFor('contact_person') ? 'tenant-contact-person-error' : undefined" /><small v-if="errorFor('contact_person')" id="tenant-contact-person-error" class="platform-field-error">{{ errorFor('contact_person') }}</small></label>
                            <label class="platform-editor-field" for="contact-phone"><span>WhatsApp / telepon</span><input id="contact-phone" v-model="form.contact_phone" type="tel" maxlength="40" autocomplete="tel" placeholder="08xxxxxxxxxx" :aria-invalid="Boolean(errorFor('contact_phone'))" :aria-describedby="errorFor('contact_phone') ? 'tenant-contact-phone-error' : undefined" /><small v-if="errorFor('contact_phone')" id="tenant-contact-phone-error" class="platform-field-error">{{ errorFor('contact_phone') }}</small></label>
                            <label class="platform-editor-field is-wide" for="contact-email"><span>Email utama</span><input id="contact-email" v-model="form.contact_email" type="email" maxlength="150" autocomplete="email" placeholder="admin@lembaga.sch.id" :aria-invalid="Boolean(errorFor('contact_email'))" :aria-describedby="errorFor('contact_email') ? 'tenant-contact-email-error' : undefined" /><small v-if="errorFor('contact_email')" id="tenant-contact-email-error" class="platform-field-error">{{ errorFor('contact_email') }}</small></label>
                            <label class="platform-editor-field is-wide" for="contact-address"><span>Alamat korespondensi</span><textarea id="contact-address" v-model="form.contact_address" rows="4" maxlength="500" placeholder="Alamat lengkap lembaga" :aria-invalid="Boolean(errorFor('contact_address'))" :aria-describedby="errorFor('contact_address') ? 'tenant-contact-address-error' : undefined"></textarea><small>Alamat internal platform; dapat dilengkapi lagi pada detail mitra.</small><small v-if="errorFor('contact_address')" id="tenant-contact-address-error" class="platform-field-error">{{ errorFor('contact_address') }}</small></label>
                        </div>
                    </section>

                    <section class="platform-panel platform-tenant-editor-card">
                        <div class="platform-tenant-editor-section-heading"><div><p class="platform-eyebrow">Lokasi dan domain</p><h2>Pemetaan ruang kerja</h2></div><span>Langkah 3</span></div>
                        <div class="platform-tenant-editor-grid">
                            <label class="platform-editor-field" for="latitude"><span>Latitude <em>(opsional)</em></span><input id="latitude" v-model="form.location_latitude" type="number" min="-90" max="90" step="any" placeholder="-6.200000" :aria-invalid="Boolean(errorFor('location_latitude'))" :aria-describedby="errorFor('location_latitude') ? 'tenant-location-latitude-error' : undefined" /><small v-if="errorFor('location_latitude')" id="tenant-location-latitude-error" class="platform-field-error">{{ errorFor('location_latitude') }}</small></label>
                            <label class="platform-editor-field" for="longitude"><span>Longitude <em>(opsional)</em></span><input id="longitude" v-model="form.location_longitude" type="number" min="-180" max="180" step="any" placeholder="106.816666" :aria-invalid="Boolean(errorFor('location_longitude'))" :aria-describedby="errorFor('location_longitude') ? 'tenant-location-longitude-error' : undefined" /><small v-if="errorFor('location_longitude')" id="tenant-location-longitude-error" class="platform-field-error">{{ errorFor('location_longitude') }}</small></label>
                            <label class="platform-editor-field is-wide" for="primary-domain"><span>Subdomain fallback</span><input id="primary-domain" v-model="form.primary_domain" type="text" maxlength="255" placeholder="contoh: al-hikmah" :aria-invalid="Boolean(errorFor('primary_domain'))" :aria-describedby="errorFor('primary_domain') ? 'tenant-primary-domain-error' : undefined" /><small>Bila memasukkan slug saja, suffix {{ subdomainSuffix }} ditambahkan otomatis. Wajib diisi.</small><small v-if="errorFor('primary_domain')" id="tenant-primary-domain-error" class="platform-field-error">{{ errorFor('primary_domain') }}</small></label>
                            <label class="platform-editor-field" for="website-domain"><span>Domain website publik <em>(opsional)</em></span><input id="website-domain" v-model="form.website_domain" type="text" maxlength="255" placeholder="alhikmah.sch.id" :aria-invalid="Boolean(errorFor('website_domain'))" :aria-describedby="errorFor('website_domain') ? 'tenant-website-domain-error' : undefined" /><small v-if="errorFor('website_domain')" id="tenant-website-domain-error" class="platform-field-error">{{ errorFor('website_domain') }}</small></label>
                            <label class="platform-editor-field" for="system-domain"><span>Domain sistem <em>(opsional)</em></span><input id="system-domain" v-model="form.sistem_domain" type="text" maxlength="255" placeholder="sistem.alhikmah.sch.id" :aria-invalid="Boolean(errorFor('sistem_domain'))" :aria-describedby="errorFor('sistem_domain') ? 'tenant-system-domain-error' : undefined" /><small v-if="errorFor('sistem_domain')" id="tenant-system-domain-error" class="platform-field-error">{{ errorFor('sistem_domain') }}</small></label>
                        </div>
                    </section>
                </div>

                <aside class="platform-tenant-editor-side">
                    <section class="platform-panel platform-tenant-editor-card">
                        <div class="platform-tenant-editor-section-heading"><div><p class="platform-eyebrow">Lifecycle mitra</p><h2>Status layanan</h2></div><PlatformIcon name="layers" /></div>
                        <label class="platform-editor-field" for="tenant-status"><span>Status awal</span><select id="tenant-status" v-model="form.status" :aria-invalid="Boolean(errorFor('status'))" :aria-describedby="errorFor('status') ? 'tenant-status-error' : undefined"><option v-for="option in statusOptions" :key="option.value" :value="option.value">{{ option.label }}</option></select><small>{{ activeHint }}</small><small v-if="errorFor('status')" id="tenant-status-error" class="platform-field-error">{{ errorFor('status') }}</small></label>
                        <div class="platform-tenant-editor-status-preview"><span class="platform-tenant-status" :class="`is-${form.status}`"><i></i>{{ statusLabel }}</span><p>Status ini dicatat sebagai bagian dari riwayat perubahan mitra.</p></div>
                    </section>
                    <section class="platform-panel platform-tenant-editor-card">
                        <div class="platform-tenant-editor-section-heading"><div><p class="platform-eyebrow">Dukungan platform</p><h2>Kebijakan isi tiket</h2></div><PlatformIcon name="shield" /></div>
                        <label class="platform-editor-field" for="support-access-policy"><span>Akses konten tiket</span><select id="support-access-policy" v-model="form.support_access_policy" :aria-invalid="Boolean(errorFor('support_access_policy'))" :aria-describedby="errorFor('support_access_policy') ? 'support-access-policy-help support-access-policy-error' : 'support-access-policy-help'"><option value="case_assigned_audited">Petugas yang ditugaskan + audit</option><option value="tenant_approval_required">Persetujuan admin tenant wajib</option></select><small id="support-access-policy-help">Baseline memberi akses baca per kasus setelah alasan, step-up, dan audit. Jika kontrak mewajibkan persetujuan tenant, isi tiket tetap tertutup sampai alur persetujuan tersedia.</small><small v-if="errorFor('support_access_policy')" id="support-access-policy-error" class="platform-field-error">{{ errorFor('support_access_policy') }}</small></label>
                    </section>
                    <section class="platform-panel platform-tenant-editor-note">
                        <p class="platform-eyebrow">Yang akan terjadi</p>
                        <ul><li v-if="!isEdit">Ruang kerja lembaga dan database tenant akan diprovisioning.</li><li v-if="!isEdit">Admin awal dibuat dan kredensial hanya ditampilkan sekali.</li><li>Semua perubahan dicatat bersama petugas, waktu, dan nilai sebelum/sesudah.</li><li>Domain tetap harus melewati pemeriksaan dan verifikasi sesuai alurnya.</li></ul>
                    </section>
                    <button type="button" class="platform-tenant-editor-bottom-save" :disabled="saving" @click="save">{{ saving ? 'Menyimpan…' : (isEdit ? 'Simpan perubahan' : 'Buat mitra') }}<PlatformIcon name="arrow" /></button>
                </aside>
            </div>
        </div>
    </PlatformAppLayout>
</template>
