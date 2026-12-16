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
    ['location_latitude', 'Latitude'],
    ['location_longitude', 'Longitude'],
    ['primary_domain', 'Subdomain fallback'],
    ['website_domain', 'Domain website publik'],
    ['sistem_domain', 'Domain sistem/login'],
];
const domainFields = new Set(['primary_domain', 'website_domain', 'sistem_domain']);

function normalizeValue(key, value) {
    const normalized = String(value ?? '').trim();
    return domainFields.has(key) ? normalized.toLowerCase() : normalized;
}

function changedFields() {
    return editableFields
        .filter(([key]) => normalizeValue(key, form[key]) !== normalizeValue(key, props.tenant?.[key]))
        .map(([key, label]) => ({ key, label }));
}

function displayChangeValue(key, value) {
    if (key === 'status') return props.statusOptions.find((item) => item.value === value)?.label || String(value || '—');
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
        if (!window.confirm(`Buat ruang kerja untuk ${form.public_name || form.name || 'mitra baru'}?\n\nID tenant: ${form.id || 'belum diisi'}\nDomain yang didaftarkan:\n• ${domainSummary}\n\nTindakan ini memprovision database tenant dan akun admin awal. Password awal hanya ditampilkan satu kali; domain kustom menunggu verifikasi TXT sebelum menerima trafik.`)) return;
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
                <main class="platform-tenant-editor-main">
                    <section class="platform-panel platform-tenant-editor-card">
                        <div class="platform-tenant-editor-section-heading"><div><p class="platform-eyebrow">Identitas lembaga</p><h2>Informasi dasar</h2></div><span>Langkah 1</span></div>
                        <div class="platform-tenant-editor-grid">
                            <label v-if="!isEdit" class="platform-editor-field" for="tenant-id"><span>ID tenant</span><input id="tenant-id" v-model="form.id" type="text" maxlength="255" autocomplete="off" placeholder="contoh: pondok-al-hikmah" /><small>Gunakan huruf, angka, tanda hubung, atau garis bawah. ID tidak dapat diubah setelah dibuat.</small><small v-if="errorFor('id')" class="platform-field-error">{{ errorFor('id') }}</small></label>
                            <label class="platform-editor-field" for="tenant-name"><span>Nama resmi lembaga *</span><input id="tenant-name" v-model="form.name" type="text" maxlength="255" autocomplete="organization" placeholder="Nama resmi pesantren atau lembaga" /><small v-if="errorFor('name')" class="platform-field-error">{{ errorFor('name') }}</small></label>
                            <label class="platform-editor-field" for="tenant-public-name"><span>Nama publik <em>(opsional, jika berbeda)</em></span><input id="tenant-public-name" v-model="form.public_name" type="text" maxlength="255" autocomplete="organization" placeholder="Nama yang dikenal masyarakat" /><small>Kosongkan bila sama dengan nama resmi.</small><small v-if="errorFor('public_name')" class="platform-field-error">{{ errorFor('public_name') }}</small></label>
                        </div>
                    </section>

                    <section class="platform-panel platform-tenant-editor-card">
                        <div class="platform-tenant-editor-section-heading"><div><p class="platform-eyebrow">Kontak internal</p><h2>PIC dan alamat korespondensi</h2></div><span>Langkah 2</span></div>
                        <div class="platform-tenant-editor-grid">
                            <label class="platform-editor-field" for="contact-person"><span>Nama PIC</span><input id="contact-person" v-model="form.contact_person" type="text" maxlength="150" autocomplete="name" placeholder="Nama penanggung jawab" /><small v-if="errorFor('contact_person')" class="platform-field-error">{{ errorFor('contact_person') }}</small></label>
                            <label class="platform-editor-field" for="contact-phone"><span>WhatsApp / telepon</span><input id="contact-phone" v-model="form.contact_phone" type="tel" maxlength="40" autocomplete="tel" placeholder="08xxxxxxxxxx" /><small v-if="errorFor('contact_phone')" class="platform-field-error">{{ errorFor('contact_phone') }}</small></label>
                            <label class="platform-editor-field is-wide" for="contact-email"><span>Email utama</span><input id="contact-email" v-model="form.contact_email" type="email" maxlength="150" autocomplete="email" placeholder="admin@lembaga.sch.id" /><small v-if="errorFor('contact_email')" class="platform-field-error">{{ errorFor('contact_email') }}</small></label>
                            <label class="platform-editor-field is-wide" for="contact-address"><span>Alamat korespondensi</span><textarea id="contact-address" v-model="form.contact_address" rows="4" maxlength="500" placeholder="Alamat lengkap lembaga"></textarea><small>Alamat internal platform; dapat dilengkapi lagi pada detail mitra.</small><small v-if="errorFor('contact_address')" class="platform-field-error">{{ errorFor('contact_address') }}</small></label>
                        </div>
                    </section>

                    <section class="platform-panel platform-tenant-editor-card">
                        <div class="platform-tenant-editor-section-heading"><div><p class="platform-eyebrow">Lokasi dan domain</p><h2>Pemetaan ruang kerja</h2></div><span>Langkah 3</span></div>
                        <div class="platform-tenant-editor-grid">
                            <label class="platform-editor-field" for="latitude"><span>Latitude <em>(opsional)</em></span><input id="latitude" v-model="form.location_latitude" type="number" min="-90" max="90" step="any" placeholder="-6.200000" /><small v-if="errorFor('location_latitude')" class="platform-field-error">{{ errorFor('location_latitude') }}</small></label>
                            <label class="platform-editor-field" for="longitude"><span>Longitude <em>(opsional)</em></span><input id="longitude" v-model="form.location_longitude" type="number" min="-180" max="180" step="any" placeholder="106.816666" /><small v-if="errorFor('location_longitude')" class="platform-field-error">{{ errorFor('location_longitude') }}</small></label>
                            <label class="platform-editor-field is-wide" for="primary-domain"><span>Subdomain fallback</span><input id="primary-domain" v-model="form.primary_domain" type="text" maxlength="255" placeholder="contoh: al-hikmah" /><small>Bila memasukkan slug saja, suffix {{ subdomainSuffix }} ditambahkan otomatis. Wajib diisi.</small><small v-if="errorFor('primary_domain')" class="platform-field-error">{{ errorFor('primary_domain') }}</small></label>
                            <label class="platform-editor-field" for="website-domain"><span>Domain website publik <em>(opsional)</em></span><input id="website-domain" v-model="form.website_domain" type="text" maxlength="255" placeholder="alhikmah.sch.id" /><small v-if="errorFor('website_domain')" class="platform-field-error">{{ errorFor('website_domain') }}</small></label>
                            <label class="platform-editor-field" for="system-domain"><span>Domain sistem <em>(opsional)</em></span><input id="system-domain" v-model="form.sistem_domain" type="text" maxlength="255" placeholder="sistem.alhikmah.sch.id" /><small v-if="errorFor('sistem_domain')" class="platform-field-error">{{ errorFor('sistem_domain') }}</small></label>
                        </div>
                    </section>
                </main>

                <aside class="platform-tenant-editor-side">
                    <section class="platform-panel platform-tenant-editor-card">
                        <div class="platform-tenant-editor-section-heading"><div><p class="platform-eyebrow">Lifecycle mitra</p><h2>Status layanan</h2></div><PlatformIcon name="layers" /></div>
                        <label class="platform-editor-field" for="tenant-status"><span>Status awal</span><select id="tenant-status" v-model="form.status"><option v-for="option in statusOptions" :key="option.value" :value="option.value">{{ option.label }}</option></select><small>{{ activeHint }}</small><small v-if="errorFor('status')" class="platform-field-error">{{ errorFor('status') }}</small></label>
                        <div class="platform-tenant-editor-status-preview"><span class="platform-tenant-status" :class="`is-${form.status}`"><i></i>{{ statusLabel }}</span><p>Status ini dicatat sebagai bagian dari riwayat perubahan mitra.</p></div>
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
