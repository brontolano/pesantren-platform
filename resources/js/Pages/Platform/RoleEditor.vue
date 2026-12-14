<script setup>
import '../../../css/platform-access.css';
import { computed, reactive, ref } from 'vue';
import { Head, router, usePage } from '@inertiajs/vue3';
import PlatformAppLayout from '@/Layouts/PlatformAppLayout.vue';
import PlatformIcon from '@/Components/Platform/PlatformIcon.vue';

const props = defineProps({ operator: Object, navigation: Array, legacyPanelUrl: { type: String, default: null }, mode: String, record: Object, permissions: Array, actions: Object });
const page = usePage();
const saving = ref(false);
const errors = computed(() => page.props.errors || {});
const form = reactive({ name: props.record?.name || '', permissions: [...(props.record?.permissions || [])] });
const groupedPermissions = computed(() => { const groups = {}; (props.permissions || []).forEach((permission) => { const key = permission.name.startsWith('central_') ? 'Platform pusat' : permission.name.split('.')[0].replaceAll('_', ' '); (groups[key] ||= []).push(permission); }); return groups; });
const errorFor = (key) => errors.value[key]?.[0] || '';
function submit() { if (saving.value) return; saving.value = true; const method = props.mode === 'edit' ? 'patch' : 'post'; const url = props.mode === 'edit' ? props.actions.update : props.actions.store; router[method](url, form, { preserveScroll: true, onFinish: () => { saving.value = false; } }); }
</script>

<template>
    <Head :title="mode === 'edit' ? 'Edit peran' : 'Buat peran'" /><PlatformAppLayout :operator="operator" :navigation="navigation" :legacy-panel-url="legacyPanelUrl" breadcrumb-group="Akses / Peran & izin" :breadcrumb-page="mode === 'edit' ? 'Edit peran' : 'Buat peran'"><div class="platform-content platform-access-page"><a class="platform-access-back" :href="actions.list"><PlatformIcon name="arrow-left" />Kembali ke peran & izin</a><section class="platform-page-heading platform-access-heading"><div><p class="platform-eyebrow">Akses / kebijakan peran</p><h1>{{ mode === 'edit' ? 'Edit peran' : 'Buat peran' }}</h1><p>Pilih izin yang menjadi mandat peran ini. Satu pengguna dapat memegang beberapa peran.</p></div></section><div v-if="Object.keys(errors).length" class="platform-access-alert" role="alert"><PlatformIcon name="alert" />Periksa kolom yang ditandai.</div><main class="platform-panel platform-access-editor platform-role-editor"><div class="platform-access-editor-section"><p class="platform-eyebrow">Identitas peran</p><h2>Nama peran</h2><label>Nama teknis<input v-model="form.name" type="text" maxlength="100" placeholder="penulis_blog" /><small>Gunakan huruf kecil, angka, garis bawah, atau tanda hubung.</small><small v-if="errorFor('name')" class="platform-access-error">{{ errorFor('name') }}</small></label></div><div class="platform-access-editor-section"><p class="platform-eyebrow">Permission</p><h2>Izin yang diberikan</h2><div v-for="(items, group) in groupedPermissions" :key="group" class="platform-access-permission-group"><h3>{{ group }}</h3><div class="platform-access-check-grid"><label v-for="permission in items" :key="permission.name" class="platform-access-check"><input v-model="form.permissions" type="checkbox" :value="permission.name" /><span><strong>{{ permission.label }}</strong><small>{{ permission.name }}</small></span></label></div></div><small v-if="errorFor('permissions')" class="platform-access-error">{{ errorFor('permissions') }}</small></div><footer class="platform-access-editor-footer"><a class="platform-access-secondary" :href="actions.list">Batal</a><button class="platform-access-primary" type="button" :disabled="saving" @click="submit"><PlatformIcon name="check" />{{ saving ? 'Menyimpan…' : 'Simpan peran' }}</button></footer></main></div></PlatformAppLayout>
</template>
