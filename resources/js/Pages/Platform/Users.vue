<script setup>
import '../../../css/platform-access.css';
import { computed, ref } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import PlatformAppLayout from '@/Layouts/PlatformAppLayout.vue';
import PlatformIcon from '@/Components/Platform/PlatformIcon.vue';
import PlatformState from '@/Components/Platform/PlatformState.vue';
import { usePlatformUrlFilterSync } from '@/Shared/usePlatformUrlFilterSync';

const props = defineProps({ operator: Object, navigation: Array, legacyPanelUrl: { type: String, default: null }, filters: Object, users: Object, roles: Array, actions: Object });
const page = usePage();
const query = ref(props.filters?.q || '');
const role = ref(props.filters?.role || '');
usePlatformUrlFilterSync(() => {
    query.value = props.filters?.q || '';
    role.value = props.filters?.role || '';
});
const rows = computed(() => props.users?.data || []);
const flash = computed(() => page.props.flash?.success || '');
const hasFilter = computed(() => Boolean(query.value || role.value));

function search() {
    router.get('/platform/users', { q: query.value.trim() || undefined, role: role.value || undefined }, { preserveState: true, preserveScroll: true, replace: true });
}
function clear() { query.value = ''; role.value = ''; search(); }
function removeUser(user) {
    if (!window.confirm(`Hapus pengguna ${user.name}?`)) return;
    router.delete(`${props.actions.edit_base}/${user.id}`, { preserveScroll: true });
}
</script>

<template>
    <Head title="Pengguna pusat" />
    <PlatformAppLayout :operator="operator" :navigation="navigation" :legacy-panel-url="legacyPanelUrl" breadcrumb-group="Sistem & Akses" breadcrumb-page="Pengguna pusat">
        <div class="platform-content platform-access-page">
            <section class="platform-page-heading platform-access-heading"><div><p class="platform-eyebrow">Akses / pengguna</p><h1>Pengguna pusat</h1><p>Atur siapa yang bekerja di ruang kendali dan peran apa yang dapat mereka jalankan.</p></div><Link class="platform-access-primary" :href="actions.create" prefetch="hover"><PlatformIcon name="plus" />Tambah pengguna</Link></section>
            <div v-if="flash" class="platform-access-alert is-success" role="status"><PlatformIcon name="check" />{{ flash }}</div>
            <section class="platform-panel platform-access-panel" aria-labelledby="users-list-title">
                <div class="platform-access-toolbar"><div><p class="platform-eyebrow">Registry akses pusat</p><h2 id="users-list-title">Daftar pengguna</h2></div><form class="platform-access-filter" role="search" @submit.prevent="search"><label class="platform-sr-only" for="access-user-search">Cari pengguna</label><input id="access-user-search" v-model="query" type="search" placeholder="Cari nama atau email" /><select v-model="role" aria-label="Saring berdasarkan peran" @change="search"><option value="">Semua peran</option><option v-for="item in roles" :key="item.name" :value="item.name">{{ item.label }}</option></select><button type="submit"><PlatformIcon name="search" />Cari</button><button v-if="hasFilter" type="button" class="platform-access-clear" @click="clear">Hapus</button></form></div>
                <div v-if="rows.length" class="platform-access-table-wrap"><table class="platform-access-table platform-user-table"><thead><tr><th scope="col">Pengguna</th><th scope="col">Email</th><th scope="col">Peran</th><th scope="col" class="platform-access-actions-column">Aksi</th></tr></thead><tbody><tr v-for="user in rows" :key="user.id"><td data-label="Pengguna"><span class="platform-access-person"><span class="platform-access-avatar">{{ user.name?.slice(0, 1) || 'P' }}</span><strong>{{ user.name }}</strong></span></td><td data-label="Email">{{ user.email }}</td><td data-label="Peran"><span v-if="user.roles?.length" class="platform-access-tags"><span v-for="item in user.roles" :key="item">{{ item }}</span></span><span v-else class="platform-access-muted">Belum ada peran</span></td><td data-label="Aksi" class="platform-access-actions-column"><Link :href="`${actions.edit_base}/${user.id}/edit`" prefetch="hover">Edit</Link><button type="button" @click="removeUser(user)">Hapus</button></td></tr></tbody></table></div>
                <PlatformState v-else :variant="hasFilter ? 'no-results' : 'empty'" :title="hasFilter ? 'Pengguna tidak ditemukan' : 'Belum ada pengguna pusat'" :message="hasFilter ? 'Coba ubah pencarian atau saringan peran.' : 'Tambahkan pengguna pertama untuk mulai membagi pekerjaan.'"><template #action><button v-if="hasFilter" type="button" class="platform-access-clear" @click="clear">Hapus saringan</button></template></PlatformState>
                <div v-if="users?.last_page > 1" class="platform-access-pagination"><span>Halaman {{ users.current_page }} dari {{ users.last_page }}</span><div><Link v-if="users.prev_page_url" :href="users.prev_page_url" prefetch="hover">Sebelumnya</Link><Link v-if="users.next_page_url" :href="users.next_page_url" prefetch="hover">Berikutnya</Link></div></div>
            </section>
        </div>
    </PlatformAppLayout>
</template>
