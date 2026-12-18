<script setup>
import '../../../css/platform-audit.css';
import { ref } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import PlatformAppLayout from '@/Layouts/PlatformAppLayout.vue';
import PlatformIcon from '@/Components/Platform/PlatformIcon.vue';

const props = defineProps({
    operator: Object,
    navigation: Array,
    legacyPanelUrl: String,
    filters: Object,
    actions: Array,
    logs: Object,
    summary: Object,
});
const searchTerm = ref(props.filters?.q || '');

function applyFilters() {
    router.get('/platform/audit', {
        action: props.filters?.action || undefined,
        q: searchTerm.value.trim() || undefined,
        from: props.filters?.from || undefined,
        until: props.filters?.until || undefined,
    }, { preserveState: true, preserveScroll: true, replace: true });
}

function updateFilter(key, value) {
    router.get('/platform/audit', {
        action: key === 'action' ? value || undefined : props.filters?.action || undefined,
        q: searchTerm.value.trim() || undefined,
        from: key === 'from' ? value || undefined : props.filters?.from || undefined,
        until: key === 'until' ? value || undefined : props.filters?.until || undefined,
    }, { preserveState: true, preserveScroll: true, replace: true });
}

function formatDate(value) {
    if (!value) return 'Waktu tidak tersedia';
    const date = new Date(value);
    return Number.isNaN(date.getTime())
        ? 'Waktu tidak tersedia'
        : new Intl.DateTimeFormat('id-ID', { day: 'numeric', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit', second: '2-digit' }).format(date);
}
</script>

<template>
    <Head title="Log audit pusat" />
    <PlatformAppLayout :operator="operator" :navigation="navigation" :legacy-panel-url="legacyPanelUrl" breadcrumb-group="Tata kelola" breadcrumb-page="Log audit">
        <div class="platform-content platform-audit-page">
            <section class="platform-page-heading">
                <div>
                    <p class="platform-eyebrow">Tata kelola / jejak tindakan</p>
                    <h1>Log audit pusat</h1>
                    <p>Riwayat tindakan pada layanan pusat untuk membantu penelusuran perubahan dan tindak lanjut.</p>
                </div>
            </section>

            <section class="platform-audit-summary" aria-label="Ringkasan log audit">
                <article class="platform-panel"><span><PlatformIcon name="history" /></span><div><small>Catatan pusat</small><strong>{{ summary.total }}</strong></div></article>
                <article class="platform-panel"><span><PlatformIcon name="clock" /></span><div><small>24 jam terakhir</small><strong>{{ summary.last_24_hours }}</strong></div></article>
            </section>

            <section class="platform-panel platform-audit-ledger">
                <div class="platform-panel-header">
                    <div><p class="platform-eyebrow">Ledger pusat</p><h2>Aktivitas tercatat</h2><p>Menampilkan aksi, objek, pelaku, dan waktu. Catatan tenant dan metadata sensitif tidak disertakan.</p></div>
                </div>
                <form class="platform-audit-filters" role="search" @submit.prevent="applyFilters">
                    <label class="platform-audit-search"><span>Pencarian</span><input v-model="searchTerm" type="search" maxlength="120" placeholder="Cari aksi, objek, ID, atau pelaku" /></label>
                    <label><span>Jenis aksi</span><select :value="filters.action || ''" @change="updateFilter('action', $event.target.value)"><option value="">Semua aksi</option><option v-for="action in actions" :key="action" :value="action">{{ action }}</option></select></label>
                    <label><span>Dari tanggal</span><input type="date" :value="filters.from || ''" @change="updateFilter('from', $event.target.value)" /></label>
                    <label><span>Sampai tanggal</span><input type="date" :value="filters.until || ''" @change="updateFilter('until', $event.target.value)" /></label>
                    <button type="submit"><PlatformIcon name="search" />Cari</button>
                </form>

                <div v-if="logs?.data?.length" class="platform-table-wrap platform-audit-table-wrap">
                    <table class="platform-table platform-audit-table">
                        <thead><tr><th scope="col">Waktu</th><th scope="col">Aksi</th><th scope="col">Objek</th><th scope="col">Pelaku</th></tr></thead>
                        <tbody>
                            <tr v-for="log in logs.data" :key="log.id">
                                <td data-label="Waktu">{{ formatDate(log.created_at) }}</td>
                                <td data-label="Aksi"><strong>{{ log.action }}</strong></td>
                                <td data-label="Objek">{{ log.subject }}</td>
                                <td data-label="Pelaku">{{ log.actor }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <div v-else class="platform-audit-empty"><span><PlatformIcon name="history" /></span><h3>Belum ada catatan yang cocok</h3><p>Ubah filter atau periksa kembali setelah tindakan pusat tercatat.</p></div>

                <nav v-if="logs?.links?.length > 3" class="platform-audit-pagination" aria-label="Halaman log audit">
                    <a v-for="(link, index) in logs.links" :key="`${index}-${link.label}`" :href="link.url || undefined" :aria-label="index === 0 ? 'Halaman sebelumnya' : index === logs.links.length - 1 ? 'Halaman berikutnya' : `Halaman ${link.label}`" :aria-current="link.active ? 'page' : undefined" :class="{ 'is-active': link.active, 'is-disabled': !link.url }" @click.prevent="link.url && router.visit(link.url, { preserveScroll: true })">{{ index === 0 ? '‹' : index === logs.links.length - 1 ? '›' : link.label }}</a>
                </nav>
            </section>
        </div>
    </PlatformAppLayout>
</template>
