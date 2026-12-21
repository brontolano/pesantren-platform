<script setup>
import '../../../css/platform-blog.css';
import { computed, ref } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import PlatformAppLayout from '@/Layouts/PlatformAppLayout.vue';
import PlatformIcon from '@/Components/Platform/PlatformIcon.vue';
import PlatformState from '@/Components/Platform/PlatformState.vue';
import { usePlatformUrlFilterSync } from '@/Shared/usePlatformUrlFilterSync';

const props = defineProps({
    operator: { type: Object, required: true },
    navigation: { type: Array, required: true },
    legacyPanelUrl: { type: String, required: true },
    filters: { type: Object, required: true },
    summary: { type: Object, required: true },
    articles: { type: Object, required: true },
    permissions: { type: Object, required: true },
    actions: { type: Object, required: true },
});

const searchTerm = ref(props.filters.q || '');
usePlatformUrlFilterSync(() => { searchTerm.value = props.filters.q || ''; });
const activeStatus = computed(() => props.filters.status || 'all');
const isLoading = ref(false);

const tabs = [
    { key: 'all', label: 'Semua', count: 'all' },
    { key: 'draft', label: 'Draf', count: 'draft' },
    { key: 'scheduled', label: 'Terjadwal', count: 'scheduled' },
    { key: 'published', label: 'Terbit', count: 'published' },
];

const rows = computed(() => props.articles?.data || []);
const hasSearch = computed(() => Boolean(props.filters.q));

function go(status = activeStatus.value, q = searchTerm.value) {
    isLoading.value = true;
    router.get('/platform/central-articles', {
        status: status === 'all' ? undefined : status,
        q: q.trim() || undefined,
    }, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
        onFinish: () => { isLoading.value = false; },
    });
}

function clearFilters() {
    searchTerm.value = '';
    go('all', '');
}

function formatDate(value) {
    if (!value) return 'Belum ada data';
    const date = new Date(value);
    if (Number.isNaN(date.getTime())) return 'Belum ada data';
    return new Intl.DateTimeFormat('id-ID', { day: 'numeric', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' }).format(date);
}

function statusClass(status) {
    if (status === 'published') return 'is-published';
    if (status === 'scheduled') return 'is-scheduled';
    return 'is-draft';
}
</script>

<template>
    <Head title="Blog Pusat" />
    <PlatformAppLayout
        :operator="operator"
        :navigation="navigation"
        :legacy-panel-url="legacyPanelUrl"
        breadcrumb-group="AI & Konten"
        breadcrumb-page="Blog Pusat"
    >
        <div class="platform-content platform-blog-page">
            <section class="platform-page-heading platform-blog-heading">
                <div>
                    <p class="platform-eyebrow">Konten pusat</p>
                    <h1>Blog Pusat</h1>
                    <p>Ruang editorial Pesantren.online untuk menulis, meninjau, dan menerbitkan cerita yang dipercaya lembaga.</p>
                </div>
                <div class="platform-blog-heading-actions">
                    <a v-if="permissions.preview || permissions.create" class="platform-blog-secondary-action" :href="actions.media"><PlatformIcon name="layers" />Pustaka media</a>
                    <a v-if="permissions.create" class="platform-blog-primary-action" :href="actions.create"><PlatformIcon name="plus" />Tulis artikel</a>
                </div>
            </section>

            <section class="platform-blog-stats" aria-label="Ringkasan artikel">
                <div class="platform-blog-stat"><span class="platform-blog-stat-icon is-green"><PlatformIcon name="book" /></span><div><small>Total artikel</small><strong>{{ summary.all }}</strong></div></div>
                <div class="platform-blog-stat"><span class="platform-blog-stat-icon is-gold"><PlatformIcon name="edit" /></span><div><small>Draf</small><strong>{{ summary.draft }}</strong></div></div>
                <div class="platform-blog-stat"><span class="platform-blog-stat-icon is-blue"><PlatformIcon name="clock" /></span><div><small>Terjadwal</small><strong>{{ summary.scheduled }}</strong></div></div>
                <div class="platform-blog-stat"><span class="platform-blog-stat-icon is-teal"><PlatformIcon name="check" /></span><div><small>Sudah terbit</small><strong>{{ summary.published }}</strong></div></div>
            </section>

            <section class="platform-panel platform-blog-list-panel" aria-labelledby="blog-list-title">
                <div class="platform-panel-header platform-blog-list-header">
                    <div><p class="platform-eyebrow">Editorial workspace</p><h2 id="blog-list-title">Daftar artikel</h2><p>Versi publik tetap aman sampai perubahan draf diterbitkan.</p></div>
                    <form class="platform-blog-search" role="search" @submit.prevent="go()">
                        <PlatformIcon name="search" />
                        <label class="platform-sr-only" for="blog-search">Cari artikel</label>
                        <input id="blog-search" v-model="searchTerm" type="search" placeholder="Cari judul atau slug" autocomplete="off" />
                        <button v-if="searchTerm" type="button" aria-label="Hapus pencarian" @click="clearFilters">×</button>
                    </form>
                </div>

                <div class="platform-blog-toolbar">
                    <div class="platform-blog-tabs" role="group" aria-label="Filter status artikel">
                        <button v-for="tab in tabs" :key="tab.key" type="button" :aria-pressed="activeStatus === tab.key" :class="{ 'is-active': activeStatus === tab.key }" @click="go(tab.key)">
                            {{ tab.label }} <span>{{ summary[tab.count] }}</span>
                        </button>
                    </div>
                    <span v-if="isLoading" class="platform-blog-loading" role="status">Memuat…</span>
                </div>

                <div v-if="rows.length" class="platform-blog-rows">
                    <article v-for="article in rows" :key="article.id" class="platform-blog-row">
                        <div class="platform-blog-cover" :class="{ 'has-image': article.cover_url }">
                            <img v-if="article.cover_url" :src="article.cover_url" :alt="article.cover_alt" loading="lazy" />
                            <PlatformIcon v-else name="book" />
                        </div>
                        <div class="platform-blog-row-main">
                            <div class="platform-blog-row-title"><a :href="article.edit_url">{{ article.title }}</a><span v-if="article.has_draft_changes" class="platform-blog-draft-note">Perubahan draf</span></div>
                            <p>{{ article.excerpt || 'Belum ada ringkasan artikel.' }}</p>
                            <div class="platform-blog-row-meta"><span>/blog/{{ article.slug }}</span><span>Diubah {{ formatDate(article.updated_at) }}</span></div>
                        </div>
                        <div class="platform-blog-row-status"><span class="platform-blog-status" :class="statusClass(article.status)"><i></i>{{ article.status_label }}</span><small v-if="article.published_at">{{ article.status === 'scheduled' ? 'Tayang ' : 'Terbit ' }}{{ formatDate(article.published_at) }}</small></div>
                        <div class="platform-blog-row-actions">
                            <a class="platform-blog-icon-action" :href="article.edit_url" aria-label="Buka editor artikel"><PlatformIcon name="edit" /></a>
                            <a v-if="permissions.preview" class="platform-blog-icon-action" :href="article.preview_url" target="_blank" rel="noreferrer" aria-label="Pratinjau artikel"><PlatformIcon name="eye" /></a>
                            <a v-if="article.public_url" class="platform-blog-icon-action" :href="article.public_url" target="_blank" rel="noreferrer" aria-label="Lihat artikel publik"><PlatformIcon name="arrow" /></a>
                        </div>
                    </article>
                </div>

                <PlatformState v-else :variant="hasSearch || activeStatus !== 'all' ? 'no-results' : 'empty'" :title="hasSearch || activeStatus !== 'all' ? 'Artikel tidak ditemukan' : 'Belum ada artikel pusat'" :message="hasSearch || activeStatus !== 'all' ? 'Coba ubah kata kunci atau filter status.' : 'Mulai dari draf pertama untuk mengisi Blog Pusat.'">
                    <template #action><div class="platform-blog-empty-actions"><button v-if="hasSearch || activeStatus !== 'all'" type="button" class="platform-blog-secondary-action" @click="clearFilters">Hapus filter</button><a v-if="permissions.create" class="platform-blog-primary-action" :href="actions.create"><PlatformIcon name="plus" />Tulis artikel pertama</a></div></template>
                </PlatformState>

                <nav v-if="articles?.last_page > 1" class="platform-blog-pagination" aria-label="Paginasi artikel">
                    <span>Halaman {{ articles.current_page }} dari {{ articles.last_page }}</span>
                    <div><a v-if="articles.prev_page_url" :href="articles.prev_page_url">Sebelumnya</a><a v-if="articles.next_page_url" :href="articles.next_page_url">Berikutnya</a></div>
                </nav>
            </section>
        </div>
    </PlatformAppLayout>
</template>
