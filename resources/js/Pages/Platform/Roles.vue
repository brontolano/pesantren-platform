<script setup>
import '../../../css/platform-access.css';
import { computed, ref } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import PlatformAppLayout from '@/Layouts/PlatformAppLayout.vue';
import PlatformIcon from '@/Components/Platform/PlatformIcon.vue';
import PlatformState from '@/Components/Platform/PlatformState.vue';
import { usePlatformUrlFilterSync } from '@/Shared/usePlatformUrlFilterSync';

const props = defineProps({ operator: Object, navigation: Array, legacyPanelUrl: { type: String, default: null }, filters: Object, roles: Object, actions: Object });
const page = usePage();
const query = ref(props.filters?.q || '');
usePlatformUrlFilterSync(() => { query.value = props.filters?.q || ''; });
const rows = computed(() => props.roles?.data || []);
const loading = ref(false);
const requestError = ref(false);
const hasSearchFilter = computed(() => Boolean(props.filters?.q));
const flash = computed(() => page.props.flash?.success || '');
function search() { loading.value = true; requestError.value = false; router.get('/platform/roles', { q: query.value.trim() || undefined }, { preserveState: true, preserveScroll: true, replace: true, onHttpException: () => { requestError.value = true; return false; }, onNetworkError: () => { requestError.value = true; return false; }, onFinish: () => { loading.value = false; } }); }
function clearSearch() { query.value = ''; search(); }
function removeRole(role) { if (!window.confirm(`Hapus peran ${role.label || role.name}?`)) return; router.delete(`${props.actions.edit_base}/${role.id}`, { preserveScroll: true }); }
</script>

<template>
    <Head title="Peran dan izin" />
    <PlatformAppLayout :operator="operator" :navigation="navigation" :legacy-panel-url="legacyPanelUrl" breadcrumb-group="Sistem & Akses" breadcrumb-page="Peran & izin">
        <div class="platform-content platform-access-page">
            <section class="platform-page-heading platform-access-heading"><div><p class="platform-eyebrow">Akses / kebijakan peran</p><h1>Peran & izin</h1><p>Susun peran kerja yang sesuai. Izin Blog Pusat dapat diberikan ke penulis, editor, atau publisher sesuai kebutuhan.</p></div><Link class="platform-access-primary" :href="actions.create" prefetch="hover"><PlatformIcon name="plus" />Buat peran</Link></section>
            <div v-if="flash" class="platform-access-alert is-success" role="status"><PlatformIcon name="check" />{{ flash }}</div>
            <section class="platform-panel platform-access-panel" aria-labelledby="roles-list-title"><div class="platform-access-toolbar"><div><p class="platform-eyebrow">Katalog hak akses</p><h2 id="roles-list-title">Peran yang tersedia</h2></div><form class="platform-access-filter" role="search" @submit.prevent="search"><label class="platform-sr-only" for="access-role-search">Cari peran</label><input id="access-role-search" v-model="query" type="search" placeholder="Cari nama peran" /><button type="submit"><PlatformIcon name="search" />Cari</button></form></div>
                <PlatformState v-if="loading && rows.length" compact variant="loading" title="Memuat peran" message="Memperbarui daftar hak akses." />
                <PlatformState v-else-if="requestError && rows.length" compact variant="stale" title="Pembaruan gagal" message="Daftar menampilkan data terakhir yang berhasil dimuat." />
                <PlatformState v-if="loading && !rows.length" variant="loading" title="Memuat peran" message="Mengambil daftar hak akses." />
                <PlatformState v-else-if="requestError && !rows.length" variant="error" title="Daftar peran gagal dimuat" message="Periksa koneksi lalu coba lagi. Hak akses tidak berubah."><template #action><button type="button" class="platform-access-clear" @click="search">Coba lagi</button></template></PlatformState>
                <div v-if="rows.length" class="platform-access-table-wrap"><table class="platform-access-table platform-role-table"><thead><tr><th scope="col">Peran</th><th scope="col">Pengguna</th><th scope="col">Izin</th><th scope="col" class="platform-access-actions-column">Aksi</th></tr></thead><tbody><tr v-for="role in rows" :key="role.id"><td data-label="Peran"><strong>{{ role.label || role.name }}</strong><small class="platform-access-code">{{ role.name }}</small></td><td data-label="Pengguna">{{ role.users_count }} pengguna</td><td data-label="Izin"><span v-if="role.permissions?.length" class="platform-access-tags"><span v-for="item in role.permissions.slice(0, 5)" :key="item">{{ item }}</span><span v-if="role.permissions.length > 5">+{{ role.permissions.length - 5 }} izin</span></span><span v-else class="platform-access-muted">Belum ada izin</span></td><td data-label="Aksi" class="platform-access-actions-column"><Link :href="`${actions.edit_base}/${role.id}/edit`" prefetch="hover">Edit</Link><button type="button" @click="removeRole(role)">Hapus</button></td></tr></tbody></table></div>
                <PlatformState v-else-if="!loading && !requestError" :variant="hasSearchFilter ? 'no-results' : 'empty'" :title="hasSearchFilter ? 'Peran tidak ditemukan' : 'Belum ada peran pusat'" :message="hasSearchFilter ? 'Ubah atau hapus pencarian untuk melihat peran lain.' : 'Buat peran untuk mengatur pembagian hak akses operator.'"><template #action><button v-if="hasSearchFilter" type="button" class="platform-access-clear" @click="clearSearch">Hapus pencarian</button><Link v-else class="platform-access-primary" :href="actions.create" prefetch="hover"><PlatformIcon name="plus" />Buat peran</Link></template></PlatformState>
                <div v-if="!requestError && roles?.last_page > 1" class="platform-access-pagination"><span>Halaman {{ roles.current_page }} dari {{ roles.last_page }}</span><div><Link v-if="roles.prev_page_url" :href="roles.prev_page_url" prefetch="hover">Sebelumnya</Link><Link v-if="roles.next_page_url" :href="roles.next_page_url" prefetch="hover">Berikutnya</Link></div></div>
            </section>
        </div>
    </PlatformAppLayout>
</template>
