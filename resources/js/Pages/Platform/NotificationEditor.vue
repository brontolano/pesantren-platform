<script setup>
import '../../../css/platform-notifications.css';
import '../../../css/platform-notification-editor.css';
import { computed, reactive, ref } from 'vue';
import { Head, router, usePage } from '@inertiajs/vue3';
import PlatformAppLayout from '@/Layouts/PlatformAppLayout.vue';
import PlatformIcon from '@/Components/Platform/PlatformIcon.vue';

const props = defineProps({ operator: Object, navigation: Array, legacyPanelUrl: String, kind: String, mode: String, record: Object, tenants: Array, actions: Object });
const page = usePage();
const saving = ref(false);
const isBroadcast = computed(() => props.kind === 'broadcasts');
const pageTitle = computed(() => isBroadcast.value ? (props.mode === 'edit' ? 'Edit broadcast' : 'Buat broadcast') : (props.mode === 'edit' ? 'Edit jadwal pemeliharaan' : 'Buat jadwal pemeliharaan'));
const errors = computed(() => page.props.errors || {});
const form = reactive({
    title: props.record?.title || '', body: props.record?.body || '', category: props.record?.category || 'informasi', priority: props.record?.priority || 'normal',
    target_scope: props.record?.target_scope || 'all', tenant_id: props.record?.tenant_id || '', channels: props.record?.channels || ['inbox', 'whatsapp'],
    service_key: props.record?.service_key || '', service_label: props.record?.service_label || '', description: props.record?.description || '', change_note: props.record?.change_note || '',
    starts_at: props.record?.starts_at || '', ends_at: props.record?.ends_at || '',
});

function errorFor(key) { return errors.value[key]?.[0] || ''; }
function toggleChannel(channel) { form.channels = form.channels.includes(channel) ? form.channels.filter((item) => item !== channel) : [...form.channels, channel]; }
function save() {
    if (saving.value || !form.channels.length) return;
    saving.value = true;
    const data = { ...form, tenant_id: form.target_scope === 'all' ? undefined : form.tenant_id || undefined, _method: props.mode === 'edit' ? 'patch' : undefined };
    const url = props.actions.save;
    router.post(url, data, { preserveScroll: true, onFinish: () => { saving.value = false; } });
}
</script>

<template>
    <Head :title="pageTitle" />
    <PlatformAppLayout :operator="operator" :navigation="navigation" :legacy-panel-url="legacyPanelUrl" breadcrumb-group="Komunikasi" :breadcrumb-page="pageTitle">
        <div class="platform-content platform-notification-editor-page">
            <div class="platform-notification-editor-topline"><a class="platform-editor-back" :href="actions.list"><PlatformIcon name="arrow-left" />Kembali ke Pusat Notifikasi</a><span class="platform-notification-editor-status"><i></i>{{ mode === 'edit' ? 'Mengedit draf' : 'Draf baru' }}</span></div>
            <section class="platform-page-heading platform-notification-editor-heading"><div><p class="platform-eyebrow">Pusat Notifikasi / editor</p><h1>{{ pageTitle }}</h1><p>{{ isBroadcast ? 'Tulis pesan yang akan diterima mitra melalui kanal yang dipilih.' : 'Siapkan jadwal pemeliharaan dengan penerima, layanan, dan waktu yang terukur.' }}</p></div><button type="button" class="platform-notification-editor-save" :disabled="saving || !form.channels.length" @click="save"><PlatformIcon name="check" />{{ saving ? 'Menyimpan…' : 'Simpan draf' }}</button></section>
            <div v-if="errors.title || errors.body || errors.target_scope || errors.tenant_id || errors.channels || errors.starts_at || errors.ends_at" class="platform-notification-editor-alert is-error" role="alert"><PlatformIcon name="alert" /><span>Periksa kembali kolom yang ditandai sebelum menyimpan.</span></div>
            <div class="platform-notification-editor-layout">
                <main class="platform-notification-editor-main">
                    <section class="platform-panel platform-notification-editor-card"><div class="platform-notification-section-heading"><div><p class="platform-eyebrow">Isi utama</p><h2>{{ isBroadcast ? 'Pesan untuk penerima' : 'Layanan dan pesan' }}</h2></div><span>{{ isBroadcast ? 'Langkah 1' : 'Langkah 1' }}</span></div>
                        <template v-if="isBroadcast"><label class="platform-editor-field" for="notification-title"><span>Judul</span><input id="notification-title" v-model="form.title" type="text" maxlength="180" placeholder="Contoh: Pemeliharaan sistem malam ini" /><small v-if="errorFor('title')" class="platform-field-error">{{ errorFor('title') }}</small></label><label class="platform-editor-field" for="notification-body"><span>Pesan</span><textarea id="notification-body" v-model="form.body" rows="9" maxlength="10000" placeholder="Tulis pesan yang jelas untuk penerima…"></textarea><small v-if="errorFor('body')" class="platform-field-error">{{ errorFor('body') }}</small></label><div class="platform-notification-editor-grid"><label class="platform-editor-field"><span>Jenis informasi</span><select v-model="form.category"><option value="informasi">Informasi</option><option value="teknis">Informasi teknis</option><option value="pembaruan">Pembaruan layanan</option></select></label><label class="platform-editor-field"><span>Tingkat perhatian</span><select v-model="form.priority"><option value="normal">Biasa</option><option value="penting">Penting</option><option value="mendesak">Mendesak</option></select></label></div></template>
                        <template v-else><div class="platform-notification-editor-grid"><label class="platform-editor-field"><span>Kunci layanan</span><input v-model="form.service_key" type="text" maxlength="80" placeholder="platform-web" /><small>Kunci stabil untuk identifikasi layanan.</small></label><label class="platform-editor-field"><span>Layanan terdampak</span><input v-model="form.service_label" type="text" maxlength="180" placeholder="Website publik" /></label></div><label class="platform-editor-field"><span>Judul pemeliharaan</span><input v-model="form.title" type="text" maxlength="180" placeholder="Pemeliharaan website publik" /></label><label class="platform-editor-field"><span>Uraian untuk penerima</span><textarea v-model="form.description" rows="7" maxlength="10000" placeholder="Jelaskan dampak dan apa yang perlu diketahui penerima…"></textarea></label><label class="platform-editor-field"><span>Catatan perubahan <small>(opsional)</small></span><textarea v-model="form.change_note" rows="3" maxlength="5000" placeholder="Catatan internal atau perubahan jadwal…"></textarea></label></template>
                    </section>
                    <section class="platform-panel platform-notification-editor-card"><div class="platform-notification-section-heading"><div><p class="platform-eyebrow">Penerima dan waktu</p><h2>Atur cakupan pengiriman</h2></div><span>Langkah 2</span></div><label class="platform-editor-field"><span>Penerima</span><select v-model="form.target_scope"><option value="all">Semua pesantren aktif</option><option value="tenant">Satu pesantren</option></select></label><label v-if="form.target_scope === 'tenant'" class="platform-editor-field"><span>Pesantren</span><select v-model="form.tenant_id"><option value="">Pilih pesantren</option><option v-for="tenant in tenants" :key="tenant.id" :value="tenant.id">{{ tenant.name }}</option></select><small v-if="errorFor('tenant_id')" class="platform-field-error">{{ errorFor('tenant_id') }}</small></label><div v-if="!isBroadcast" class="platform-notification-editor-grid"><label class="platform-editor-field"><span>Mulai</span><input v-model="form.starts_at" type="datetime-local" /><small v-if="errorFor('starts_at')" class="platform-field-error">{{ errorFor('starts_at') }}</small></label><label class="platform-editor-field"><span>Selesai</span><input v-model="form.ends_at" type="datetime-local" /><small v-if="errorFor('ends_at')" class="platform-field-error">{{ errorFor('ends_at') }}</small></label></div><fieldset class="platform-notification-channels"><legend>Kanal notifikasi</legend><label><input type="checkbox" :checked="form.channels.includes('inbox')" @change="toggleChannel('inbox')" /> <span>Kotak masuk platform</span></label><label><input type="checkbox" :checked="form.channels.includes('whatsapp')" @change="toggleChannel('whatsapp')" /> <span>WhatsApp Superadmin Mitra</span></label><label><input type="checkbox" :checked="form.channels.includes('push')" @change="toggleChannel('push')" /> <span>Push notification yang sudah diizinkan</span></label><small v-if="!form.channels.length || errorFor('channels')" class="platform-field-error">Pilih sedikitnya satu kanal.</small></fieldset></section>
                </main>
                <aside class="platform-notification-editor-side"><section class="platform-panel platform-notification-editor-card"><div class="platform-notification-section-heading"><div><p class="platform-eyebrow">Pemeriksaan</p><h2>Sebelum disimpan</h2></div><PlatformIcon name="check" /></div><ul><li>Konten akan tetap menjadi draf.</li><li>Status Terbit/Umumkan hanya dapat diubah melalui aksi konfirmasi di daftar.</li><li>Validasi penerima, kanal, waktu, dan izin dilakukan di server.</li><li v-if="!isBroadcast && mode === 'edit' && record?.status === 'scheduled'">Perubahan jadwal akan menaikkan revisi delivery dan masuk antrean pemberitahuan perubahan.</li></ul></section><section class="platform-panel platform-notification-editor-preview"><p class="platform-eyebrow">Ringkasan</p><strong>{{ form.title || 'Judul belum diisi' }}</strong><span>{{ form.target_scope === 'tenant' ? 'Satu pesantren terpilih' : 'Semua pesantren aktif' }}</span><span>{{ form.channels.length }} kanal dipilih</span></section></aside>
            </div>
        </div>
    </PlatformAppLayout>
</template>
