<script setup>
import '../../../css/platform-customer-service.css';
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import PlatformAppLayout from '@/Layouts/PlatformAppLayout.vue';
import PlatformIcon from '@/Components/Platform/PlatformIcon.vue';
import PlatformState from '@/Components/Platform/PlatformState.vue';
import { usePlatformUrlFilterSync } from '@/Shared/usePlatformUrlFilterSync';

const props = defineProps({
    operator: Object,
    navigation: Array,
    legacyPanelUrl: String,
    filters: Object,
    summary: Object,
    conversations: Array,
    selected: Object,
    actions: Object,
});

const searchTerm = ref(props.filters?.q || '');
usePlatformUrlFilterSync(() => { searchTerm.value = props.filters?.q || ''; });
const replyBody = ref('');
const loading = ref(false);
const saving = ref(false);
const mobileDetailOpen = ref(Boolean(props.selected?.id));
const mobileViewport = ref(false);
const mobileDetailPending = ref(false);
const mobileDetailTrigger = ref(null);
const mobileDetailBackButton = ref(null);
const mobileSearchInput = ref(null);
let mobileMediaQuery;
const statusTabs = [
    { key: 'all', label: 'Semua', count: 'all' },
    { key: 'queue', label: 'Antrean', count: 'queue' },
    { key: 'ai', label: 'AI aktif', count: 'ai' },
    { key: 'closed', label: 'Ditutup', count: 'closed' },
];

const selectedIsQueue = computed(() => props.selected?.status === 'handoff' || props.selected?.is_pending_follow_up);
const canReply = computed(() => selectedIsQueue.value && (!props.selected?.assigned_to_id || Number(props.selected.assigned_to_id) === Number(props.operator?.id)));
const hasConversationFilters = computed(() => Boolean(searchTerm.value.trim()) || (props.filters?.status || 'all') !== 'all');

watch(() => props.selected?.id, (selectedId) => {
    replyBody.value = '';

    if (!selectedId) {
        mobileDetailPending.value = false;
        return;
    }

    if (mobileDetailPending.value && mobileViewport.value) {
        mobileDetailPending.value = false;
        mobileDetailOpen.value = true;
        nextTick(() => mobileDetailBackButton.value?.focus());
    }
}, { immediate: true });

function syncMobileViewport() {
    mobileViewport.value = mobileMediaQuery?.matches === true;
    mobileDetailOpen.value = mobileViewport.value ? Boolean(props.selected?.id) : false;
}

function closeMobileDetail() {
    if (!mobileViewport.value) return;

    mobileDetailOpen.value = false;
    mobileDetailPending.value = false;
    const returnTarget = mobileDetailTrigger.value?.isConnected ? mobileDetailTrigger.value : mobileSearchInput.value;
    nextTick(() => returnTarget?.focus());
}

function openMobileDetail() {
    if (!mobileViewport.value || !props.selected?.id) return;

    mobileDetailOpen.value = true;
    nextTick(() => mobileDetailBackButton.value?.focus());
}

onMounted(() => {
    mobileMediaQuery = window.matchMedia('(max-width: 760px)');
    syncMobileViewport();
    if (mobileMediaQuery.addEventListener) mobileMediaQuery.addEventListener('change', syncMobileViewport);
    else mobileMediaQuery.addListener?.(syncMobileViewport);
});

onBeforeUnmount(() => {
    if (mobileMediaQuery?.removeEventListener) mobileMediaQuery.removeEventListener('change', syncMobileViewport);
    else mobileMediaQuery?.removeListener?.(syncMobileViewport);
});

function go(status = props.filters?.status || 'all', q = searchTerm.value, conversation = props.selected?.id) {
    loading.value = true;
    router.get(props.actions.index, {
        status: status === 'all' ? undefined : status,
        q: q.trim() || undefined,
        conversation: conversation || undefined,
    }, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
        onError: () => {
            mobileDetailPending.value = false;
            loading.value = false;
        },
        onFinish: () => { loading.value = false; },
    });
}

function selectConversation(conversation, event) {
    if (mobileViewport.value) {
        mobileDetailTrigger.value = event?.currentTarget instanceof HTMLElement ? event.currentTarget : null;
        mobileDetailPending.value = true;
    }

    if (String(props.selected?.id) === String(conversation.id)) {
        mobileDetailPending.value = false;
        openMobileDetail();
    }

    go(props.filters?.status || 'all', searchTerm.value, conversation.id);
}
function clearSearch() { searchTerm.value = ''; go(props.filters?.status || 'all', ''); }
function clearFilters() { searchTerm.value = ''; go('all', ''); }
function formatDate(value) {
    if (!value) return 'Belum ada data';
    const date = new Date(value);
    return Number.isNaN(date.getTime()) ? 'Belum ada data' : new Intl.DateTimeFormat('id-ID', { day: 'numeric', month: 'short', hour: '2-digit', minute: '2-digit' }).format(date);
}
function statusClass(value) { return `is-${value || 'unknown'}`; }
function messageClass(sender) { return `is-${sender || 'system'}`; }
function post(action, payload = {}) {
    if (!props.selected || saving.value) return;
    saving.value = true;
    router.post(`${props.actions.base}/${props.selected.id}/${action}`, payload, {
        preserveScroll: true,
        onFinish: () => { saving.value = false; },
    });
}
function reply() {
    if (!replyBody.value.trim()) return;
    post('reply', { body: replyBody.value.trim() });
}
function confirmAndPost(action, message) {
    if (window.confirm(message)) post(action);
}
</script>

<template>
    <Head title="Customer Service" />
    <PlatformAppLayout :operator="operator" :navigation="navigation" :legacy-panel-url="legacyPanelUrl" breadcrumb-group="Dukungan & Komunikasi" breadcrumb-page="Live Chat Pusat">
        <div class="platform-content platform-chat-page">
            <section class="platform-page-heading platform-chat-heading">
                <div>
                    <p class="platform-eyebrow">Customer Service / percakapan</p>
                    <h1>Live Chat Pusat</h1>
                    <p>Antrean pertanyaan dari website resmi dan ruang demo, dengan perpindahan AI–petugas yang tetap tercatat.</p>
                </div>
                <div class="platform-chat-heading-actions"><a href="/platform/statistik-respons-cs" class="platform-chat-stats-link"><PlatformIcon name="activity" />Lihat statistik respons</a><span class="platform-chat-heading-note"><span class="platform-live-dot"></span><span>AI dan petugas tersambung</span></span></div>
            </section>

            <section class="platform-chat-stats" aria-label="Ringkasan Live Chat">
                <div class="platform-chat-stat"><span class="is-purple"><PlatformIcon name="chat" /></span><div><small>Semua percakapan</small><strong>{{ summary.all }}</strong></div></div>
                <div class="platform-chat-stat"><span class="is-amber"><PlatformIcon name="clock" /></span><div><small>Perlu petugas</small><strong>{{ summary.queue }}</strong></div></div>
                <div class="platform-chat-stat"><span class="is-blue"><PlatformIcon name="sparkles" /></span><div><small>AI aktif</small><strong>{{ summary.ai }}</strong></div></div>
                <div class="platform-chat-stat"><span class="is-muted"><PlatformIcon name="check" /></span><div><small>Ditutup</small><strong>{{ summary.closed }}</strong></div></div>
            </section>

            <section class="platform-panel platform-chat-workspace" :class="{ 'is-mobile-detail-open': mobileDetailOpen }">
                <aside class="platform-chat-inbox" aria-label="Antrean percakapan" :aria-hidden="mobileViewport && mobileDetailOpen ? 'true' : undefined">
                    <header class="platform-chat-inbox-header">
                        <div><p class="platform-eyebrow">Kotak masuk</p><h2>Antrean percakapan</h2></div>
                        <span v-if="loading" class="platform-chat-loading" role="status">Memuat…</span>
                    </header>
                    <form class="platform-chat-search" role="search" @submit.prevent="go()">
                        <PlatformIcon name="search" />
                        <label class="platform-sr-only" for="chat-search">Cari percakapan</label>
                        <input ref="mobileSearchInput" id="chat-search" v-model="searchTerm" type="search" placeholder="Cari nama atau email" />
                        <button v-if="searchTerm" type="button" aria-label="Hapus pencarian" @click="clearSearch">×</button>
                    </form>
                    <div class="platform-chat-tabs" role="group" aria-label="Filter percakapan">
                        <button v-for="tab in statusTabs" :key="tab.key" type="button" :aria-pressed="(filters.status || 'all') === tab.key" :class="{ 'is-active': (filters.status || 'all') === tab.key }" @click="go(tab.key)">{{ tab.label }} <span>{{ summary[tab.count] }}</span></button>
                    </div>
                    <div v-if="conversations?.length" class="platform-chat-list">
                        <button v-for="conversation in conversations" :key="conversation.id" type="button" class="platform-chat-card" :aria-pressed="selected?.id === conversation.id" :class="{ 'is-selected': selected?.id === conversation.id }" @click="selectConversation(conversation, $event)">
                            <span class="platform-chat-card-top"><strong>#{{ conversation.id }} · {{ conversation.guest_label }}</strong><span v-if="conversation.unread_count" class="platform-chat-unread">{{ conversation.unread_count }}</span></span>
                            <span class="platform-chat-card-status" :class="statusClass(conversation.status)"><i></i>{{ conversation.status_label }}</span>
                            <small>{{ conversation.assigned_to || 'Belum ditugaskan' }} · {{ formatDate(conversation.last_activity_at) }}</small>
                        </button>
                    </div>
                    <PlatformState v-else :variant="hasConversationFilters ? 'no-results' : 'empty'" compact :title="hasConversationFilters ? 'Tidak ada percakapan yang cocok' : 'Belum ada percakapan'" :message="hasConversationFilters ? 'Ubah kata kunci atau filter untuk melihat percakapan lain.' : 'Percakapan yang masuk akan muncul di antrean ini.'"><template #action><button v-if="hasConversationFilters" type="button" @click="clearFilters">Hapus filter</button></template></PlatformState>
                </aside>

                <article class="platform-chat-detail" aria-label="Detail percakapan" :aria-hidden="mobileViewport && !mobileDetailOpen ? 'true' : undefined" @keydown.esc="closeMobileDetail">
                    <template v-if="selected">
                        <header class="platform-chat-detail-header">
                            <button ref="mobileDetailBackButton" type="button" class="platform-chat-mobile-back" @click="closeMobileDetail"><PlatformIcon name="arrow-left" /> Kembali ke antrean</button>
                            <div><p class="platform-eyebrow">Percakapan #{{ selected.id }} · {{ selected.guest_label }}</p><h2 id="platform-chat-detail-heading">{{ selected.guest_email || 'Tamu website' }}</h2><p>Aktivitas terakhir {{ formatDate(selected.last_activity_at) }} <span v-if="selected.assigned_to">· ditangani {{ selected.assigned_to }}</span></p></div>
                            <span class="platform-chat-status" :class="statusClass(selected.status)"><i></i>{{ selected.status_label }}</span>
                        </header>
                        <div class="platform-chat-actions">
                            <button v-if="selectedIsQueue && !selected.assigned_to_id" type="button" class="platform-chat-button is-primary" :disabled="saving" @click="post('claim')"><PlatformIcon name="check" /> Ambil antrean</button>
                            <button v-if="selected.unread_count" type="button" class="platform-chat-button" :disabled="saving" @click="post('mark-read')">Tandai dibaca</button>
                            <button v-if="selected.status === 'handoff' && Number(selected.assigned_to_id) === Number(operator?.id)" type="button" class="platform-chat-button" :disabled="saving" @click="confirmAndPost('return-to-ai', 'Kembalikan percakapan ini ke AI?')"><PlatformIcon name="sparkles" /> Kembalikan ke AI</button>
                            <button v-if="selected.status !== 'closed'" type="button" class="platform-chat-button is-quiet" :disabled="saving" @click="confirmAndPost('close', 'Tutup percakapan ini?')">Tutup chat</button>
                            <button v-else type="button" class="platform-chat-button is-amber" :disabled="saving" @click="post('reopen')">Buka kembali</button>
                        </div>
                        <div class="platform-chat-thread" aria-label="Isi percakapan">
                            <div v-if="!selected.messages?.length" class="platform-chat-thread-empty"><PlatformIcon name="chat" /><p>Belum ada pesan di percakapan ini.</p></div>
                            <article v-for="message in selected.messages" :key="message.id" class="platform-chat-message" :class="messageClass(message.sender)">
                                <div class="platform-chat-message-meta"><strong>{{ message.sender_label }}</strong><time>{{ formatDate(message.created_at) }}</time></div>
                                <p>{{ message.body }}</p>
                            </article>
                        </div>
                        <form v-if="canReply" class="platform-chat-composer" @submit.prevent="reply">
                            <label for="chat-reply">Balas sebagai petugas</label>
                            <textarea id="chat-reply" v-model="replyBody" rows="4" maxlength="4000" placeholder="Tulis jawaban yang akan diterima pengunjung…"></textarea>
                            <div><small>PII akan diredaksi sebelum disimpan.</small><button type="submit" class="platform-chat-button is-primary" :disabled="saving || !replyBody.trim()">{{ saving ? 'Mengirim…' : 'Kirim balasan' }} <PlatformIcon name="arrow" /></button></div>
                        </form>
                        <div v-else-if="selectedIsQueue" class="platform-chat-ownership"><PlatformIcon name="alert" /><span>Percakapan ini sedang ditangani petugas lain.</span></div>
                    </template>
                    <div v-else class="platform-chat-detail-empty"><PlatformIcon name="chat" /><h2>Pilih percakapan</h2><p>Isi chat, status handoff, dan tindakan petugas akan tampil di sini.</p></div>
                </article>
            </section>
        </div>
    </PlatformAppLayout>
</template>
