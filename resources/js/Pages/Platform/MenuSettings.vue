<script setup>
import '../../../css/platform-menu-settings.css';
import { computed, ref } from 'vue';
import { Head } from '@inertiajs/vue3';
import PlatformAppLayout from '@/Layouts/PlatformAppLayout.vue';
import PlatformIcon from '@/Components/Platform/PlatformIcon.vue';

const props = defineProps({
    operator: { type: Object, required: true },
    navigation: { type: Array, required: true },
    legacyPanelUrl: { type: String, default: null },
});

const preferenceEvent = 'platform-menu-preferences-updated';
const settingsPath = '/platform/pengaturan-menu';
const groupLabels = {
    utama: 'Ruang kerja',
    lembaga: 'Lembaga & onboarding',
    layanan: 'Dukungan & layanan',
    'konten-komunikasi': 'Konten & komunikasi',
    ai: 'AI Khadim Digital',
    keandalan: 'Keandalan platform',
    akses: 'Pengaturan & audit',
};

function isSettingsItem(item) {
    return item.href?.split('?')[0].replace(/\/$/, '').endsWith(settingsPath);
}

function storageKey() {
    return `pesantren.platform.navigation-hidden.${encodeURIComponent(String(props.operator.id))}`;
}

function readHiddenHrefs() {
    if (typeof window === 'undefined') return [];

    try {
        const value = JSON.parse(window.localStorage.getItem(storageKey()) || '[]');
        return Array.isArray(value) ? value.filter((href) => typeof href === 'string') : [];
    } catch (exception) {
        return [];
    }
}

const hiddenHrefs = ref(readHiddenHrefs());
const menuOptions = computed(() => props.navigation.filter((item) => !isSettingsItem(item)));
const visibleCount = computed(() => menuOptions.value.filter((item) => !hiddenHrefs.value.includes(item.href)).length);
const groups = computed(() => Object.entries(groupLabels)
    .map(([key, label]) => ({ key, label, items: menuOptions.value.filter((item) => item.group === key) }))
    .filter((group) => group.items.length));

function persistPreferences() {
    try {
        window.localStorage.setItem(storageKey(), JSON.stringify(hiddenHrefs.value));
    } catch (exception) {
        // Tetap gunakan preferensi di memori bila browser menolak penyimpanan.
    }

    window.dispatchEvent(new CustomEvent(preferenceEvent, {
        detail: { operatorId: String(props.operator.id), hiddenHrefs: [...hiddenHrefs.value] },
    }));
}

function setVisible(item, visible) {
    hiddenHrefs.value = visible
        ? hiddenHrefs.value.filter((href) => href !== item.href)
        : [...new Set([...hiddenHrefs.value, item.href])];
    persistPreferences();
}

function restoreDefaults() {
    hiddenHrefs.value = [];
    persistPreferences();
}
</script>

<template>
    <Head title="Pengaturan menu" />
    <PlatformAppLayout
        :operator="operator"
        :navigation="navigation"
        :legacy-panel-url="legacyPanelUrl"
        breadcrumb-group="Preferensi operator"
        breadcrumb-page="Pengaturan menu"
    >
        <div class="platform-content platform-menu-settings-page">
            <section class="platform-page-heading platform-menu-settings-heading">
                <div>
                    <p class="platform-eyebrow">Preferensi operator</p>
                    <h1>Pengaturan menu</h1>
                    <p>Pilih menu yang ingin ditampilkan di sidebar dan pencarian navigasi.</p>
                </div>
                <button class="platform-menu-settings-reset" type="button" :disabled="hiddenHrefs.length === 0" @click="restoreDefaults">
                    <PlatformIcon name="history" /> Pulihkan menu bawaan
                </button>
            </section>

            <section class="platform-panel platform-menu-settings-card" aria-labelledby="platform-menu-settings-title">
                <div class="platform-menu-settings-card-head">
                    <div>
                        <p class="platform-eyebrow">Menu tersedia sesuai izin</p>
                        <h2 id="platform-menu-settings-title">Menu yang ditampilkan</h2>
                        <p>Anda melihat {{ visibleCount }} dari {{ menuOptions.length }} menu yang diizinkan untuk akun ini.</p>
                    </div>
                    <span class="platform-menu-settings-count"><PlatformIcon name="check" /> {{ visibleCount }} aktif</span>
                </div>

                <div v-if="menuOptions.length" class="platform-menu-settings-groups">
                    <section v-for="group in groups" :key="group.key" class="platform-menu-settings-group" :aria-labelledby="`menu-group-${group.key}`">
                        <h3 :id="`menu-group-${group.key}`">{{ group.label }}</h3>
                        <label v-for="item in group.items" :key="item.href" class="platform-menu-settings-item">
                            <span class="platform-menu-settings-item-icon"><PlatformIcon :name="item.icon" /></span>
                            <span class="platform-menu-settings-item-copy">
                                <strong>{{ item.label }}</strong>
                                <small>{{ hiddenHrefs.includes(item.href) ? 'Disembunyikan dari navigasi' : 'Tampil di navigasi' }}</small>
                            </span>
                            <input
                                type="checkbox"
                                :checked="!hiddenHrefs.includes(item.href)"
                                :aria-label="`Tampilkan ${item.label} di navigasi`"
                                @change="setVisible(item, $event.target.checked)"
                            />
                        </label>
                    </section>
                </div>
                <p v-else class="platform-menu-settings-empty">Belum ada menu lain yang tersedia untuk akun ini.</p>

                <p class="platform-menu-settings-note"><PlatformIcon name="shield" /> Pengaturan ini hanya mengubah tampilan. Akses halaman tetap mengikuti izin akun di server.</p>
            </section>
        </div>
    </PlatformAppLayout>
</template>
