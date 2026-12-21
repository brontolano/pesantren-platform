<script setup>
import '../../../css/platform-support-access.css';
import { computed, ref } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import PlatformAppLayout from '@/Layouts/PlatformAppLayout.vue';
import PlatformIcon from '@/Components/Platform/PlatformIcon.vue';

const props = defineProps({
    operator: { type: Object, required: true },
    navigation: { type: Array, required: true },
    legacyPanelUrl: { type: String, default: null },
    grant: { type: Object, required: true },
    diagnostics: { type: Object, required: true },
    actions: { type: Object, required: true },
});

const isEnding = ref(false);
const deliveryChannels = computed(() => props.diagnostics.delivery?.by_channel || {});
const moduleItems = computed(() => Array.isArray(props.diagnostics.modules) ? props.diagnostics.modules : []);

function formatDate(value) {
    if (!value) return 'Belum ada data';
    const date = new Date(value);
    return Number.isNaN(date.getTime())
        ? 'Belum ada data'
        : new Intl.DateTimeFormat('id-ID', { day: 'numeric', month: 'long', year: 'numeric', hour: '2-digit', minute: '2-digit' }).format(date);
}

function formatBytes(value) {
    if (value === null || value === undefined || !Number.isFinite(Number(value))) return 'Belum ada data';
    const bytes = Number(value);
    if (bytes < 1024) return `${bytes} B`;
    const units = ['KB', 'MB', 'GB', 'TB'];
    let amount = bytes / 1024;
    let unit = units[0];
    for (let index = 1; amount >= 1024 && index < units.length; index += 1) {
        amount /= 1024;
        unit = units[index];
    }
    return `${new Intl.NumberFormat('id-ID', { maximumFractionDigits: 2 }).format(amount)} ${unit}`;
}

function statusLabel(value) {
    return ({ measured: 'Terukur', partial: 'Sebagian', unknown: 'Belum tersedia', no_sample: 'Belum diperiksa', active: 'Aktif', recovering: 'Pemulihan' })[value] || value || 'Belum ada data';
}

function endAccess() {
    if (isEnding.value) return;
    isEnding.value = true;
    router.post(props.actions.end, {}, { onFinish: () => { isEnding.value = false; } });
}
</script>

<template>
    <Head :title="`Diagnostik dukungan ${diagnostics.tenant.name}`" />
    <PlatformAppLayout :operator="operator" :navigation="navigation" :legacy-panel-url="legacyPanelUrl" breadcrumb-group="Dukungan & Komunikasi" breadcrumb-page="Diagnostik tenant">
        <div class="platform-content platform-support-access-page">
            <header class="platform-support-access-heading">
                <div>
                    <p class="platform-eyebrow">Akses dukungan JIT · {{ grant.scope === 'diagnostics_read_only' ? 'diagnostik baca-saja' : 'scope tidak dikenal' }}</p>
                    <h1>Diagnostik {{ diagnostics.tenant.name }}</h1>
                    <p>ID tenant {{ diagnostics.tenant.id }} · Status {{ diagnostics.tenant.status }}</p>
                </div>
            </header>

            <section class="platform-support-access-notice" aria-labelledby="support-access-scope-title">
                <PlatformIcon name="shield" />
                <div>
                    <h2 id="support-access-scope-title">Cakupan grant</h2>
                    <p>Diagnostik teknis baca-saja aktif sampai {{ formatDate(grant.expires_at) }} untuk tiket {{ grant.ticket_number }}. Grant berakhir lebih cepat jika tiket ditutup.</p>
                    <p class="platform-support-access-justification"><strong>Alasan:</strong> {{ grant.justification }}</p>
                    <p>Yang terlihat: identitas dan status tenant, status DNS/HTTPS, kuota dan ukuran penyimpanan agregat, hitungan pengiriman 30 hari, jumlah tiket dan insiden, serta nama modul aktif.</p>
                    <p>Grant diagnostik ini tidak membuka data santri, pegawai, wali, file tenant, isi tiket/pesan, penerima notifikasi, log berisi data pribadi, kredensial, konfigurasi rahasia, atau ekspor. Isi tiket memakai grant terpisah untuk petugas yang ditugaskan. Data operasional tenant di luar tiket tetap tertutup dan memerlukan persetujuan admin tenant melalui alur yang belum tersedia.</p>
                </div>
                <button type="button" :disabled="isEnding" @click="endAccess">{{ isEnding ? 'Mengakhiri…' : 'Akhiri akses sekarang' }}</button>
            </section>

            <section class="platform-support-access-summary" aria-label="Ringkasan dukungan">
                <article><span>Tiket terikat</span><strong>{{ grant.ticket_number }}</strong><small>Alasan akses dicatat terenkripsi</small></article>
                <article><span>Insiden aktif</span><strong>{{ diagnostics.active_incidents === null ? 'Belum ada data' : diagnostics.active_incidents }}</strong><small>Hitungan insiden tenant</small></article>
                <article><span>Antrean tenant</span><strong>{{ diagnostics.queue?.failed_count === null ? 'Belum ada data' : diagnostics.queue.failed_count }}</strong><small>{{ diagnostics.queue?.source }}</small></article>
                <article><span>Dukungan</span><strong>{{ diagnostics.support?.status === 'measured' ? `${diagnostics.support.open} terbuka · ${diagnostics.support.waiting} menunggu` : 'Belum ada data' }}</strong><small>Jumlah kasus per status</small></article>
            </section>

            <section class="platform-support-access-grid" aria-label="Metrik teknis tenant">
                <article class="platform-support-access-card">
                    <div class="platform-support-access-card-heading"><div><p class="platform-eyebrow">Domain</p><h2>DNS &amp; HTTPS</h2></div><PlatformIcon name="globe" /></div>
                    <div v-if="diagnostics.domains?.length" class="platform-support-access-domain-list">
                        <div v-for="domain in diagnostics.domains" :key="domain.domain">
                            <strong>{{ domain.domain }}</strong>
                            <span>{{ domain.dns }} · {{ domain.https }}</span>
                            <small>{{ statusLabel(domain.health) }} · diperiksa {{ formatDate(domain.last_checked_at) }}</small>
                            <small v-if="domain.https_expires_at">Sertifikat berlaku sampai {{ formatDate(domain.https_expires_at) }}</small>
                        </div>
                    </div>
                    <p v-else class="platform-support-access-empty">Belum ada domain atau data pemeriksaan.</p>
                </article>

                <article class="platform-support-access-card">
                    <div class="platform-support-access-card-heading"><div><p class="platform-eyebrow">Penyimpanan</p><h2>Kuota &amp; penggunaan</h2></div><PlatformIcon name="database" /></div>
                    <dl class="platform-support-access-metrics">
                        <div><dt>Status pengukuran</dt><dd>{{ statusLabel(diagnostics.storage?.status) }}</dd></div>
                        <div><dt>Kuota</dt><dd>{{ diagnostics.storage?.quota_gb === null ? 'Belum ada data' : `${diagnostics.storage.quota_gb} GB` }}</dd></div>
                        <div><dt>Media terhadap kuota</dt><dd>{{ diagnostics.storage?.used_gb === null ? 'Belum ada data' : `${diagnostics.storage.used_gb} GB (${diagnostics.storage.percent ?? '—'}%)` }}</dd></div>
                        <div><dt>Disk aktual</dt><dd>{{ formatBytes(diagnostics.storage?.disk_bytes) }}</dd></div>
                        <div><dt>Database</dt><dd>{{ formatBytes(diagnostics.storage?.database_bytes) }}</dd></div>
                        <div><dt>Diukur</dt><dd>{{ formatDate(diagnostics.storage?.measured_at) }}</dd></div>
                    </dl>
                </article>

                <article class="platform-support-access-card">
                    <div class="platform-support-access-card-heading"><div><p class="platform-eyebrow">Pengiriman</p><h2>Notifikasi 30 hari</h2></div><PlatformIcon name="bell" /></div>
                    <div v-if="Object.keys(deliveryChannels).length" class="platform-support-access-delivery-list">
                        <div v-for="(result, channel) in deliveryChannels" :key="channel">
                            <strong>{{ channel === 'broadcast' ? 'Broadcast platform' : 'Pemeliharaan' }}</strong>
                            <span>{{ statusLabel(result.status) }} · data sampai {{ formatDate(result.last_at) }}</span>
                            <ul v-if="Object.keys(result.counts || {}).length">
                                <li v-for="(count, status) in result.counts" :key="status">{{ status }}: {{ count }}</li>
                            </ul>
                            <small v-else-if="result.status === 'unknown'">Belum ada data pengiriman yang terukur.</small>
                            <small v-else>Tidak ada catatan pengiriman pada periode ini.</small>
                        </div>
                    </div>
                    <p class="platform-support-access-empty">Hanya jumlah agregat; penerima dan isi pesan tidak ditampilkan.</p>
                </article>

                <article class="platform-support-access-card">
                    <div class="platform-support-access-card-heading"><div><p class="platform-eyebrow">Modul</p><h2>Modul aktif</h2></div><PlatformIcon name="layers" /></div>
                    <ul v-if="moduleItems.length" class="platform-support-access-module-list">
                        <li v-for="module in moduleItems" :key="module.name"><strong>{{ module.name }}</strong><span>Aktif sejak {{ formatDate(module.installed_at) }}</span></li>
                    </ul>
                    <p v-else class="platform-support-access-empty">Belum ada modul aktif yang tercatat.</p>
                </article>
            </section>
        </div>
    </PlatformAppLayout>
</template>
