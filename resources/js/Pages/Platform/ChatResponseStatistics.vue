<script setup>
import '../../../css/platform-response-statistics.css';
import { computed, ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import PlatformAppLayout from '@/Layouts/PlatformAppLayout.vue';
import PlatformIcon from '@/Components/Platform/PlatformIcon.vue';
import PlatformState from '@/Components/Platform/PlatformState.vue';

const props = defineProps({ operator: Object, navigation: Array, legacyPanelUrl: String, month: String, report: Object, actions: Object });
const selectedMonth = ref(props.month || '');
const activeView = ref('charts');
const loading = ref(false);
const requestError = ref(false);
const requestUnauthorized = ref(false);
const report = computed(() => props.report || {});
const totals = computed(() => report.value.totals || {});
const daily = computed(() => report.value.daily || []);
const agents = computed(() => report.value.by_agent || []);
const maxDaily = computed(() => Math.max(1, ...daily.value.map((day) => Number(day.incoming_chats || 0))));
const maxAgent = computed(() => Math.max(1, ...agents.value.map((agent) => Number(agent.responded_chats || 0))));
const linePoints = computed(() => daily.value.map((day, index) => ({
    day,
    x: daily.value.length > 1 ? 48 + (index / (daily.value.length - 1)) * 696 : 396,
    incoming: 24 + 194 - (Number(day.incoming_chats || 0) / maxDaily.value) * 194,
    responded: 24 + 194 - (Number(day.responded_chats || 0) / maxDaily.value) * 194,
    unanswered: 24 + 194 - (Number(day.unanswered_chats || 0) / maxDaily.value) * 194,
})));
const labels = computed(() => linePoints.value.filter((_, index) => index === 0 || index === linePoints.value.length - 1 || index % 7 === 0));
const lines = computed(() => ({
    incoming: linePoints.value.map((point) => `${point.x.toFixed(2)},${point.incoming.toFixed(2)}`).join(' '),
    responded: linePoints.value.map((point) => `${point.x.toFixed(2)},${point.responded.toFixed(2)}`).join(' '),
    unanswered: linePoints.value.map((point) => `${point.x.toFixed(2)},${point.unanswered.toFixed(2)}`).join(' '),
}));

function number(value) { return new Intl.NumberFormat('id-ID').format(Number(value || 0)); }
function percent(value) { return value === null || value === undefined ? 'Belum ada data' : `${new Intl.NumberFormat('id-ID', { maximumFractionDigits: 1 }).format(Number(value))}%`; }
function minutes(value) { return value === null || value === undefined ? 'Belum ada data' : `${new Intl.NumberFormat('id-ID', { maximumFractionDigits: 1 }).format(Number(value) / 60)} menit`; }
function dayLabel(value) { return value ? value.slice(8, 10) : ''; }
function handleHttpException(response) {
    requestUnauthorized.value = [401, 403].includes(response.status);
    requestError.value = !requestUnauthorized.value;
    return false;
}
function handleNetworkError() { requestError.value = true; return false; }
function loadMonth() {
    if (requestUnauthorized.value) return;
    loading.value = true;
    requestError.value = false;
    router.get(props.actions.index, { month: selectedMonth.value || undefined }, {
        preserveScroll: true,
        preserveState: true,
        replace: true,
        onHttpException: handleHttpException,
        onNetworkError: handleNetworkError,
        onFinish: () => { loading.value = false; },
    });
}
function retry() { loadMonth(); }
function exportUrl(base) { return `${base}?month=${encodeURIComponent(selectedMonth.value)}`; }
</script>

<template>
    <Head title="Statistik respons CS" />
    <PlatformAppLayout :operator="operator" :navigation="navigation" :legacy-panel-url="legacyPanelUrl" breadcrumb-group="Dukungan & Komunikasi" breadcrumb-page="Statistik respons CS">
        <div class="platform-content platform-response-stats-page">
            <section class="platform-page-heading platform-response-stats-heading"><div><p class="platform-eyebrow">Dukungan &amp; Komunikasi</p><h1>Statistik respons CS</h1><p>Lihat beban percakapan, kecepatan respons, dan kepatuhan SLA dalam satu laporan bulanan yang dapat ditindaklanjuti.</p></div><div v-if="!requestUnauthorized" class="platform-response-stats-actions"><Link class="platform-secondary-action" :href="actions.index" prefetch="hover"><PlatformIcon name="chat" />Buka Live Chat</Link><a class="platform-secondary-action" :href="exportUrl(actions.csv)"><PlatformIcon name="layers" />Ekspor CSV</a><a class="platform-secondary-action" :href="exportUrl(actions.pdf)"><PlatformIcon name="book" />Ekspor PDF</a></div></section>
            <PlatformState v-if="requestUnauthorized" class="platform-panel" variant="unauthorized" title="Akses statistik respons tidak tersedia" message="Sesi atau izin Anda tidak lagi memberi akses. Data percakapan disembunyikan." />
            <template v-else>
            <PlatformState v-if="loading && !daily.length" variant="loading" title="Memuat statistik respons" message="Mengambil laporan untuk periode yang dipilih." />
            <PlatformState v-else-if="requestError && !daily.length" variant="error" title="Laporan respons gagal dimuat" message="Periksa koneksi lalu coba lagi."><template #action><button type="button" class="platform-secondary-action" @click="retry">Coba lagi</button></template></PlatformState>
            <template v-else>
            <PlatformState v-if="loading && daily.length" compact variant="loading" title="Memperbarui laporan" message="Data periode sedang dimuat." />
            <PlatformState v-else-if="requestError && daily.length" compact variant="stale" title="Pembaruan laporan gagal" message="Laporan menampilkan data terakhir yang berhasil dimuat."><template #action><button type="button" class="platform-secondary-action" @click="retry">Muat ulang</button></template></PlatformState>
            <section class="platform-panel platform-response-period"><div><p class="platform-eyebrow">Periode laporan</p><h2>{{ report.period_label }}</h2><p>Zona waktu {{ report.timezone }} · SLA respons pertama {{ report.sla_minutes || 15 }} menit selama jam layanan.</p></div><label><span>Bulan</span><input v-model="selectedMonth" type="month" aria-label="Bulan laporan statistik respons" @change="loadMonth" /></label></section>
            <section class="platform-response-stat-grid" aria-label="Ringkasan statistik respons"><article class="platform-response-stat is-neutral"><span><PlatformIcon name="chat" /></span><small>Chat masuk</small><strong>{{ number(totals.incoming_chats) }}</strong><em>seluruh percakapan</em></article><article class="platform-response-stat is-blue"><span><PlatformIcon name="check" /></span><small>Mendapat respons</small><strong>{{ number(totals.responded_chats) }}</strong><em>dijawab petugas</em></article><article class="platform-response-stat is-green"><span><PlatformIcon name="activity" /></span><small>Memenuhi SLA</small><strong>{{ number(totals.within_sla_chats) }}</strong><em>respons tepat waktu</em></article><article class="platform-response-stat is-amber"><span><PlatformIcon name="clock" /></span><small>Belum terjawab</small><strong>{{ number(totals.unanswered_chats) }}</strong><em>perlu ditindaklanjuti</em></article><article class="platform-response-stat is-purple"><span><PlatformIcon name="sparkles" /></span><small>Kepatuhan SLA</small><strong>{{ percent(totals.sla_rate_percent) }}</strong><em>dibanding chat terjawab</em></article></section>
            <nav class="platform-view-tabs" role="tablist" aria-label="Mode tampilan laporan">
                <button type="button" role="tab" :aria-selected="activeView === 'charts'" :class="{ 'is-active': activeView === 'charts' }" @click="activeView = 'charts'">Ringkasan &amp; Grafik</button>
                <button type="button" role="tab" :aria-selected="activeView === 'tables'" :class="{ 'is-active': activeView === 'tables' }" @click="activeView = 'tables'">Tabel Rinci</button>
            </nav>
            <section v-show="activeView === 'charts'" class="platform-panel platform-response-chart-card"><div class="platform-response-card-heading"><div><p class="platform-eyebrow">Tren harian</p><h2>Respons sepanjang {{ report.period_label }}</h2><p>Chat masuk, mendapat respons, dan belum terjawab. Hari tanpa chat tetap ditampilkan sebagai nol.</p></div><div class="platform-response-legend"><span><i class="is-blue"></i>Masuk</span><span><i class="is-green"></i>Direspons</span><span><i class="is-amber"></i>Belum terjawab</span></div></div><div class="platform-response-chart-scroll"><svg class="platform-response-line-chart" viewBox="0 0 760 260" role="img" :aria-label="`Tren respons harian ${report.period_label}`"><g class="platform-response-grid"><line x1="48" y1="24" x2="744" y2="24" /><line x1="48" y1="121" x2="744" y2="121" /><line x1="48" y1="218" x2="744" y2="218" /></g><text x="8" y="28">{{ maxDaily }}</text><text x="16" y="125">{{ Math.ceil(maxDaily / 2) }}</text><text x="28" y="222">0</text><polyline :points="lines.incoming" class="is-blue" /><polyline :points="lines.responded" class="is-green" /><polyline :points="lines.unanswered" class="is-amber" /><g v-for="point in linePoints" :key="point.day.date"><circle :cx="point.x" :cy="point.incoming" r="3" class="is-blue"><title>{{ point.day.date }} · Chat masuk: {{ point.day.incoming_chats }}</title></circle><circle :cx="point.x" :cy="point.responded" r="3" class="is-green"><title>{{ point.day.date }} · Direspons: {{ point.day.responded_chats }}</title></circle><circle :cx="point.x" :cy="point.unanswered" r="3" class="is-amber"><title>{{ point.day.date }} · Belum terjawab: {{ point.day.unanswered_chats }}</title></circle></g><text v-for="point in labels" :key="`label-${point.day.date}`" :x="point.x" y="250" text-anchor="middle">{{ dayLabel(point.day.date) }}</text></svg></div></section>
            <section v-show="activeView === 'charts'" class="platform-panel platform-response-chart-card"><div class="platform-response-card-heading"><div><p class="platform-eyebrow">Kinerja petugas</p><h2>Perbandingan Admin CS</h2><p>Jumlah chat terjawab dan chat yang memenuhi SLA {{ report.sla_minutes || 15 }} menit.</p></div><div class="platform-response-legend"><span><i class="is-blue"></i>Terjawab</span><span><i class="is-purple"></i>Memenuhi SLA</span></div></div><div v-if="agents.length" class="platform-response-agent-chart"><div v-for="agent in agents" :key="agent.agent_id || agent.agent_name" class="platform-response-agent-row"><div class="platform-response-agent-label"><strong>{{ agent.agent_name }}</strong><span>{{ percent(agent.sla_rate_percent) }}</span></div><div class="platform-response-bars"><div class="platform-response-bar is-blue" :style="{ width: `${(Number(agent.responded_chats || 0) / maxAgent) * 100}%` }"><b>{{ agent.responded_chats }}</b></div><div class="platform-response-bar is-purple" :style="{ width: `${(Number(agent.within_sla_chats || 0) / maxAgent) * 100}%` }"><b>{{ agent.within_sla_chats }}</b></div></div><small>Rata-rata {{ minutes(agent.average_response_seconds) }}</small></div></div><PlatformState v-else compact variant="empty" title="Belum ada data per Admin Customer Service" message="Data akan muncul setelah ada percakapan pada periode ini." /></section>
            <div v-show="activeView === 'tables'" class="platform-response-table-grid"><section class="platform-panel platform-response-table-card platform-response-table"><div class="platform-response-table-heading"><div><p class="platform-eyebrow">Akses tabel</p><h2>Tren harian</h2></div><span>{{ daily.length }} hari</span></div><div class="platform-table-wrap platform-response-table-wrap"><table class="platform-table platform-response-daily-table"><thead><tr><th scope="col">Tanggal</th><th scope="col">Masuk</th><th scope="col">Direspons</th><th scope="col">Belum terjawab</th><th scope="col">SLA</th></tr></thead><tbody><tr v-for="day in daily" :key="day.date"><td data-label="Tanggal"><strong>{{ day.date }}</strong></td><td data-label="Masuk">{{ number(day.incoming_chats) }}</td><td data-label="Direspons">{{ number(day.responded_chats) }}</td><td data-label="Belum terjawab">{{ number(day.unanswered_chats) }}</td><td data-label="SLA">{{ percent(day.sla_rate_percent) }}</td></tr></tbody></table></div></section><section class="platform-panel platform-response-table-card platform-response-table"><div class="platform-response-table-heading"><div><p class="platform-eyebrow">Akses tabel</p><h2>Per Admin CS</h2></div><span>{{ agents.length }} admin</span></div><div class="platform-table-wrap platform-response-table-wrap"><table class="platform-table platform-response-agent-table"><thead><tr><th scope="col">Admin</th><th scope="col">Terjawab</th><th scope="col">SLA</th><th scope="col">Rata-rata</th></tr></thead><tbody><tr v-for="agent in agents" :key="`row-${agent.agent_id || agent.agent_name}`"><td data-label="Admin"><strong>{{ agent.agent_name }}</strong></td><td data-label="Terjawab">{{ number(agent.responded_chats) }}</td><td data-label="SLA">{{ percent(agent.sla_rate_percent) }}</td><td data-label="Rata-rata">{{ minutes(agent.average_response_seconds) }}</td></tr><tr v-if="!agents.length" class="platform-response-empty-row"><td colspan="4"><PlatformState compact variant="empty" title="Belum ada data respons petugas" message="Belum ada respons petugas pada periode ini." /></td></tr></tbody></table></div></section></div>
            <p class="platform-response-footnote">Data percakapan pusat dibaca dari koneksi pusat. Statistik ini hanya menampilkan agregat, bukan isi percakapan.</p>
            </template>
            </template>
        </div>
    </PlatformAppLayout>
</template>
