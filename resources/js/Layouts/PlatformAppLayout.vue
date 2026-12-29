<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import PlatformIcon from '@/Components/Platform/PlatformIcon.vue';
import PlatformStepUpDialog from '@/Components/Platform/PlatformStepUpDialog.vue';
import '../../css/platform-support-access.css';
import '../../css/platform-step-up.css';

const props = defineProps({
    operator: { type: Object, required: true },
    navigation: { type: Array, required: true },
    navigationGroups: { type: Array, default: null },
    legacyPanelUrl: { type: String, default: null },
    handoffCount: { type: [Number, String], default: 0 },
    breadcrumbGroup: { type: String, default: 'Ruang kerja' },
    breadcrumbPage: { type: String, default: 'Beranda' },
});

const csrfToken = typeof document === 'undefined'
    ? ''
    : document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
const appsMenuAvailable = typeof HTMLElement !== 'undefined' && 'showPopover' in HTMLElement.prototype;
const fullscreenAvailable = ref(false);
const fullscreen = ref(false);
const fullscreenError = ref('');

function syncFullscreen() {
    fullscreen.value = Boolean(document.fullscreenElement);
}

async function toggleFullscreen() {
    fullscreenError.value = '';
    try {
        if (document.fullscreenElement) await document.exitFullscreen();
        else await document.documentElement.requestFullscreen();
    } catch {
        fullscreenError.value = 'Browser tidak mengizinkan perubahan layar penuh.';
    }
}

const mobileNavOpen = ref(false);
const mobileMenuButton = ref(null);
const mobileCloseButton = ref(null);
const sidebarRef = ref(null);
const previouslyFocusedElement = ref(null);
const previousBodyOverflow = ref('');
const commandOpen = ref(false);
const commandTerm = ref('');
const commandResults = ref([]);
const commandStatus = ref('idle');
const commandInput = ref(null);
const commandDialog = ref(null);
const commandTrigger = ref(null);
const previousCommandFocus = ref(null);
const previousCommandBodyOverflow = ref('');
const commandShortcut = ref('Ctrl K');
const menuPreferenceEvent = 'platform-menu-preferences-updated';
let commandSearchTimer = null;
let commandRequest = null;
let commandRequestSequence = 0;
function readSidebarPreference() {
    try {
        return typeof window !== 'undefined'
            && window.localStorage.getItem('pesantren.platform.sidebar-collapsed') === '1';
    } catch (exception) {
        return false;
    }
}

function writeSidebarPreference(collapsed) {
    try {
        window.localStorage.setItem('pesantren.platform.sidebar-collapsed', collapsed ? '1' : '0');
    } catch (exception) {
        // Prefer the in-memory state when browser storage is unavailable.
    }
}

const sidebarCollapsed = ref(readSidebarPreference());
function menuPreferenceKey(operatorId = props.operator.id) {
    return `pesantren.platform.navigation-hidden.${encodeURIComponent(String(operatorId))}`;
}

function readHiddenNavigationHrefs(operatorId = props.operator.id) {
    if (typeof window === 'undefined') return [];

    try {
        const value = JSON.parse(window.localStorage.getItem(menuPreferenceKey(operatorId)) || '[]');
        return Array.isArray(value) ? value.filter((href) => typeof href === 'string') : [];
    } catch (exception) {
        return [];
    }
}

const hiddenNavigationHrefs = ref(readHiddenNavigationHrefs());
const page = usePage();
const isLoggingOut = ref(false);
const isEndingSupportAccess = ref(false);
const stepUpOpen = ref(false);
const stepUpRetryNotice = ref(false);
const stepUpNoticePageUrl = ref(page.url);
const topbarHandoffCount = computed(() => Number(props.handoffCount || page.props.platform?.handoff_count || 0));
const platformEnvironment = computed(() => page.props.platform?.environment || 'Tidak diketahui');
const supportAccess = computed(() => page.props.supportAccess || null);
const canAccessCustomerService = computed(() => props.navigation.some((item) => item.href?.includes('/platform/central-chat-conversations')));
const sidebarToggleLabel = computed(() => sidebarCollapsed.value ? 'Lebarkan sidebar' : 'Ciutkan sidebar');
const visibleNavigation = computed(() => props.navigation.filter((item) => item.active
    || item.href?.split('?')[0].replace(/\/$/, '').endsWith('/platform/pengaturan-menu')
    || !hiddenNavigationHrefs.value.includes(item.href)));

const defaultNavGroups = [
    { key: 'utama', label: 'Ruang kerja', default_collapsed: false },
    { key: 'mitra', label: 'Mitra & Onboarding', default_collapsed: false },
    { key: 'dukungan', label: 'Dukungan & Komunikasi', default_collapsed: false },
    { key: 'ai-konten', label: 'AI & Konten', default_collapsed: true },
    { key: 'sistem-akses', label: 'Sistem & Akses', default_collapsed: true },
];

const groupDefinitions = computed(() => (Array.isArray(props.navigationGroups) && props.navigationGroups.length
    ? props.navigationGroups
    : defaultNavGroups));

function navGroupStorageKey(operatorId = props.operator.id) {
    return `pesantren.platform.nav-groups-collapsed.${encodeURIComponent(String(operatorId))}`;
}

function readCollapsedGroups(operatorId = props.operator.id) {
    const defaults = groupDefinitions.value
        .filter((group) => group.default_collapsed)
        .map((group) => group.key);

    if (typeof window === 'undefined') return defaults;

    try {
        const stored = window.localStorage.getItem(navGroupStorageKey(operatorId));
        if (!stored) return defaults;
        const parsed = JSON.parse(stored);
        return Array.isArray(parsed) ? parsed.filter((key) => typeof key === 'string') : defaults;
    } catch (exception) {
        return defaults;
    }
}

function writeCollapsedGroups(keys) {
    try {
        window.localStorage.setItem(navGroupStorageKey(), JSON.stringify(keys));
    } catch (exception) {
        // Tetap gunakan state memori bila storage browser tidak tersedia.
    }
}

const collapsedGroups = ref(readCollapsedGroups());

const navGroups = computed(() => groupDefinitions.value
    .filter((group) => visibleNavigation.value.some((item) => item.group === group.key)));

function groupItems(groupKey) {
    return visibleNavigation.value.filter((entry) => entry.group === groupKey);
}

function groupHasActiveItem(groupKey) {
    return groupItems(groupKey).some((entry) => entry.active);
}

function isGroupExpanded(groupKey) {
    if (groupKey === 'utama' || sidebarCollapsed.value) return true;
    if (groupHasActiveItem(groupKey)) return true;
    return !collapsedGroups.value.includes(groupKey);
}

function toggleNavGroup(groupKey) {
    if (groupKey === 'utama') return;
    if (collapsedGroups.value.includes(groupKey)) {
        collapsedGroups.value = collapsedGroups.value.filter((key) => key !== groupKey);
    } else {
        collapsedGroups.value = [...collapsedGroups.value, groupKey];
    }
    writeCollapsedGroups(collapsedGroups.value);
}

const commandNavigation = computed(() => {
    const query = commandTerm.value.trim().toLocaleLowerCase('id-ID');
    const matches = visibleNavigation.value.filter((item) => !query
        || item.label?.toLocaleLowerCase('id-ID').includes(query)
        || navGroups.value.find((group) => group.key === item.group)?.label.toLocaleLowerCase('id-ID').includes(query));

    return (query ? matches : visibleNavigation.value).slice(0, 6);
});

function refreshMenuPreferences(event) {
    if (event?.detail?.operatorId && String(event.detail.operatorId) !== String(props.operator.id)) return;
    if (Array.isArray(event?.detail?.hiddenHrefs)) {
        hiddenNavigationHrefs.value = event.detail.hiddenHrefs.filter((href) => typeof href === 'string');
        return;
    }
    if (event?.type === 'storage' && event.key !== null && event.key !== menuPreferenceKey()) return;
    hiddenNavigationHrefs.value = readHiddenNavigationHrefs();
}

function commandGroupLabel(groupKey) {
    return navGroups.value.find((group) => group.key === groupKey)?.label || 'Navigasi';
}

function logout() {
    if (isLoggingOut.value) return;

    isLoggingOut.value = true;
    router.post('/keluar', {}, {
        replace: true,
        onError: () => { isLoggingOut.value = false; },
        onFinish: () => {
            if (window.location.pathname === '/platform') isLoggingOut.value = false;
        },
    });
}

function endSupportAccess() {
    if (!supportAccess.value || isEndingSupportAccess.value) return;
    isEndingSupportAccess.value = true;
    router.post(supportAccess.value.end_url, {}, {
        preserveScroll: true,
        onFinish: () => { isEndingSupportAccess.value = false; },
    });
}

function formatSupportExpiry(value) {
    if (!value) return 'Belum tercatat';
    const date = new Date(value);
    return Number.isNaN(date.getTime())
        ? 'Belum tercatat'
        : new Intl.DateTimeFormat('id-ID', { hour: '2-digit', minute: '2-digit', day: '2-digit', month: 'short' }).format(date);
}

function toggleSidebar() {
    sidebarCollapsed.value = !sidebarCollapsed.value;
    writeSidebarPreference(sidebarCollapsed.value);
}

function focusableSidebarElements() {
    return Array.from(sidebarRef.value?.querySelectorAll(
        'a[href], button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])',
    ) || []).filter((element) => element instanceof HTMLElement && element.offsetParent !== null);
}

function openMobileNav() {
    if (mobileNavOpen.value) return;

    previouslyFocusedElement.value = document.activeElement instanceof HTMLElement
        ? document.activeElement
        : null;
    previousBodyOverflow.value = document.body.style.overflow;
    document.body.style.overflow = 'hidden';
    mobileNavOpen.value = true;

    nextTick(() => mobileCloseButton.value?.focus());
}

function closeMobileNav() {
    if (!mobileNavOpen.value) return;

    mobileNavOpen.value = false;
    document.body.style.overflow = previousBodyOverflow.value;
    const returnTarget = previouslyFocusedElement.value?.isConnected
        ? previouslyFocusedElement.value
        : mobileMenuButton.value;

    nextTick(() => returnTarget?.focus());
}

function clearCommandSearch() {
    window.clearTimeout(commandSearchTimer);
    commandSearchTimer = null;
    commandRequestSequence += 1;
    commandRequest?.abort();
    commandRequest = null;
}

async function runCommandSearch() {
    const query = commandTerm.value.trim();
    if (query.length < 2) {
        commandResults.value = [];
        commandStatus.value = 'idle';
        return;
    }

    commandRequest?.abort();
    const controller = new AbortController();
    const sequence = ++commandRequestSequence;
    commandRequest = controller;
    commandStatus.value = 'loading';
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

    try {
        const response = await fetch('/platform/search', {
            method: 'POST',
            credentials: 'same-origin',
            cache: 'no-store',
            signal: controller.signal,
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
                'X-Requested-With': 'XMLHttpRequest',
            },
            body: JSON.stringify({ q: query }),
        });
        if ([401, 403].includes(response.status)) {
            if (sequence !== commandRequestSequence || !commandOpen.value) return;
            commandResults.value = [];
            commandStatus.value = 'unauthorized';
            return;
        }
        if (!response.ok) throw new Error('Pencarian gagal.');

        const payload = await response.json();
        if (sequence !== commandRequestSequence || !commandOpen.value) return;
        commandResults.value = Array.isArray(payload.results) ? payload.results : [];
        commandStatus.value = 'ready';
    } catch (error) {
        if (error?.name === 'AbortError' || sequence !== commandRequestSequence) return;
        commandResults.value = [];
        commandStatus.value = 'error';
    }
}

function scheduleCommandSearch() {
    window.clearTimeout(commandSearchTimer);
    commandRequestSequence += 1;
    commandRequest?.abort();
    commandRequest = null;
    commandResults.value = [];
    if (commandTerm.value.trim().length < 2) {
        commandStatus.value = 'idle';
        return;
    }

    commandStatus.value = 'loading';
    commandSearchTimer = window.setTimeout(runCommandSearch, 220);
}

function openCommandPalette() {
    if (commandOpen.value) return;
    if (mobileNavOpen.value) {
        previousCommandFocus.value = mobileMenuButton.value;
        closeMobileNav();
    } else {
        previousCommandFocus.value = document.activeElement instanceof HTMLElement
            ? document.activeElement
            : commandTrigger.value;
    }
    previousCommandBodyOverflow.value = document.body.style.overflow;
    document.body.style.overflow = 'hidden';
    commandOpen.value = true;
    nextTick(() => commandInput.value?.focus());
}

function closeCommandPalette(restoreFocus = true) {
    if (!commandOpen.value) return;

    commandOpen.value = false;
    document.body.style.overflow = previousCommandBodyOverflow.value;
    clearCommandSearch();
    commandTerm.value = '';
    commandResults.value = [];
    commandStatus.value = 'idle';
    const returnTarget = previousCommandFocus.value?.isConnected
        ? previousCommandFocus.value
        : commandTrigger.value;

    if (restoreFocus) nextTick(() => returnTarget?.focus());
}

function handleCommandDialogKeydown(event) {
    if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
        // Biarkan tombol panah mengedit posisi caret saat query masih fokus.
        // Navigasi hasil dimulai setelah fokus berpindah ke salah satu hasil.
        if (!(document.activeElement instanceof HTMLElement)
            || !document.activeElement.matches('.platform-command-result[href]')) return;

        const links = Array.from(commandDialog.value?.querySelectorAll('.platform-command-result[href]') || [])
            .filter((element) => element instanceof HTMLElement && element.offsetParent !== null);
        if (!links.length) return;

        const currentIndex = links.indexOf(document.activeElement);
        const nextIndex = currentIndex === -1
            ? (event.key === 'ArrowDown' ? 0 : links.length - 1)
            : (currentIndex + (event.key === 'ArrowDown' ? 1 : -1) + links.length) % links.length;
        event.preventDefault();
        links[nextIndex].focus();
        return;
    }

    if (event.key !== 'Tab') return;

    const elements = Array.from(commandDialog.value?.querySelectorAll(
        'input:not([disabled]), button:not([disabled]), a[href], [tabindex]:not([tabindex="-1"])',
    ) || []).filter((element) => element instanceof HTMLElement && element.offsetParent !== null);
    if (!elements.length) {
        event.preventDefault();
        return;
    }

    const first = elements[0];
    const last = elements[elements.length - 1];
    if (!elements.includes(document.activeElement)) {
        event.preventDefault();
        (event.shiftKey ? last : first).focus();
    } else if (event.shiftKey && document.activeElement === first) {
        event.preventDefault();
        last.focus();
    } else if (!event.shiftKey && document.activeElement === last) {
        event.preventDefault();
        first.focus();
    }
}

function handleGlobalKeydown(event) {
    if (event.key === 'Escape' && commandOpen.value) {
        event.preventDefault();
        closeCommandPalette();
        return;
    }

    if (!(event.metaKey || event.ctrlKey) || event.altKey || event.key.toLowerCase() !== 'k') return;
    const target = event.target;
    if (target instanceof HTMLElement && (target.isContentEditable || target.closest('input, textarea, select, [role="textbox"]'))) return;

    event.preventDefault();
    openCommandPalette();
}

watch(commandTerm, () => {
    if (commandOpen.value) scheduleCommandSearch();
});

watch(() => page.props.flash?.platform_step_up_challenge, async (challenge) => {
    if (!challenge) return;
    if (commandOpen.value) closeCommandPalette(false);
    if (mobileNavOpen.value) closeMobileNav();
    stepUpRetryNotice.value = false;
    await nextTick();
    stepUpOpen.value = true;
}, { immediate: true });

watch(() => page.url, (url) => {
    if (url === stepUpNoticePageUrl.value) return;
    stepUpNoticePageUrl.value = url;
    stepUpRetryNotice.value = false;
});

function closeStepUpDialog() {
    stepUpOpen.value = false;
}

function handleStepUpVerified() {
    stepUpOpen.value = false;
    stepUpRetryNotice.value = true;
}

function handleMobileNavKeydown(event) {
    if (!mobileNavOpen.value) return;

    if (event.key === 'Escape') {
        event.preventDefault();
        closeMobileNav();
        return;
    }

    if (event.key !== 'Tab') return;

    const elements = focusableSidebarElements();
    if (!elements.length) {
        event.preventDefault();
        return;
    }

    const first = elements[0];
    const last = elements[elements.length - 1];
    const activeElementIsInDrawer = elements.includes(document.activeElement);

    if (!activeElementIsInDrawer) {
        event.preventDefault();
        (event.shiftKey ? last : first).focus();
    } else if (event.shiftKey && document.activeElement === first) {
        event.preventDefault();
        last.focus();
    } else if (!event.shiftKey && document.activeElement === last) {
        event.preventDefault();
        first.focus();
    }
}

onMounted(() => {
    fullscreenAvailable.value = document.fullscreenEnabled;
    syncFullscreen();
    document.addEventListener('fullscreenchange', syncFullscreen);
    sidebarCollapsed.value = readSidebarPreference();
    document.addEventListener('keydown', handleMobileNavKeydown);
    document.addEventListener('keydown', handleGlobalKeydown);
    window.addEventListener(menuPreferenceEvent, refreshMenuPreferences);
    window.addEventListener('storage', refreshMenuPreferences);
    commandShortcut.value = /Mac|iPhone|iPad/i.test(navigator.platform || navigator.userAgent) ? '⌘ K' : 'Ctrl K';
});

watch(() => props.operator.id, (operatorId) => {
    hiddenNavigationHrefs.value = readHiddenNavigationHrefs(operatorId);
    collapsedGroups.value = readCollapsedGroups(operatorId);
});

onBeforeUnmount(() => {
    document.removeEventListener('fullscreenchange', syncFullscreen);
    document.removeEventListener('keydown', handleMobileNavKeydown);
    document.removeEventListener('keydown', handleGlobalKeydown);
    window.removeEventListener(menuPreferenceEvent, refreshMenuPreferences);
    window.removeEventListener('storage', refreshMenuPreferences);
    clearCommandSearch();
    if (commandOpen.value) document.body.style.overflow = previousCommandBodyOverflow.value;
    else if (mobileNavOpen.value) document.body.style.overflow = previousBodyOverflow.value;
});
</script>

<template>
    <div
        class="platform-app lqd-page"
        data-platform-theme="pesantren-default"
        :class="{ 'is-sidebar-collapsed': sidebarCollapsed }"
        @keydown.esc="closeMobileNav"
    >
        <a class="platform-skip-link" href="#platform-main" :inert="mobileNavOpen || commandOpen || stepUpOpen">Lewati ke isi utama</a>
        <aside
            id="platform-navigation"
            ref="sidebarRef"
            class="platform-sidebar lqd-navbar"
            :class="{ 'is-open': mobileNavOpen }"
            :inert="commandOpen || stepUpOpen"
            :role="mobileNavOpen ? 'dialog' : undefined"
            :aria-modal="mobileNavOpen ? 'true' : undefined"
            aria-label="Navigasi ruang kendali"
        >
            <div class="platform-brand">
                <a href="/" aria-label="pesantren.online beranda">
                    <img src="/logo/logo-primary.png" alt="Pesantren Online" width="180" height="45" />
                    <span class="platform-brand-mark" aria-hidden="true"></span>
                </a>
                <button ref="mobileCloseButton" class="platform-sidebar-close" type="button" aria-label="Tutup navigasi" @click="closeMobileNav">
                    <PlatformIcon name="close" />
                </button>
            </div>


            <nav class="platform-nav" aria-label="Navigasi ruang kendali">
                <div v-for="group in navGroups" :key="group.key" class="platform-nav-group" :class="{ 'is-collapsed': !isGroupExpanded(group.key) }">
                    <button
                        v-if="group.key !== 'utama'"
                        type="button"
                        class="platform-nav-group-toggle"
                        :aria-expanded="isGroupExpanded(group.key)"
                        :aria-controls="`platform-nav-group-${group.key}`"
                        @click="toggleNavGroup(group.key)"
                    >
                        <span>{{ group.label }}</span>
                        <span class="platform-nav-group-chevron" aria-hidden="true">▾</span>
                    </button>
                    <div v-show="isGroupExpanded(group.key)" :id="`platform-nav-group-${group.key}`" class="platform-nav-group-items">
                        <Link
                            v-for="item in groupItems(group.key)"
                            :key="item.label"
                            :href="item.href"
                            prefetch="hover"
                            as="a"
                            :class="{ 'is-active': item.active }"
                            :aria-current="item.active ? 'page' : undefined"
                            :aria-label="sidebarCollapsed ? item.label : undefined"
                            :title="sidebarCollapsed ? item.label : undefined"
                            @click="closeMobileNav"
                        >
                            <span class="platform-nav-icon"><PlatformIcon :name="item.icon" /></span>
                            <span>{{ item.label }}</span>
                        </Link>
                    </div>
                </div>
            </nav>

            <div class="platform-sidebar-footer">
                <a href="/platform/profile" class="platform-legacy-link">Profil &amp; keamanan akun <span>↗</span></a>
                <form method="post" action="/keluar" class="platform-logout-form" @submit.prevent="logout">
                    <input type="hidden" name="_token" :value="csrfToken" />
                    <button
                        type="submit"
                        class="platform-operator"
                        :disabled="isLoggingOut"
                        :aria-busy="isLoggingOut"
                        :aria-label="isLoggingOut ? 'Menutup sesi' : 'Keluar dari panel'"
                    >
                        <span class="platform-avatar">{{ operator.name?.slice(0, 1) || 'P' }}</span>
                        <span class="platform-operator-copy"><strong>{{ operator.name }}</strong><small>{{ isLoggingOut ? 'Menutup sesi…' : operator.role }}</small></span>
                        <span class="platform-operator-more"><PlatformIcon name="logout" /></span>
                    </button>
                </form>
            </div>
        </aside>

        <div v-if="mobileNavOpen" class="platform-sidebar-backdrop" aria-hidden="true" @click="closeMobileNav"></div>

        <div class="lqd-page-wrapper platform-page-wrapper">
        <main id="platform-main" class="platform-main lqd-page-content-wrap" tabindex="-1" :inert="mobileNavOpen || commandOpen || stepUpOpen">
            <header class="platform-topbar lqd-header">
                <button
                    class="platform-sidebar-toggle"
                    type="button"
                    aria-controls="platform-navigation"
                    :aria-expanded="!sidebarCollapsed"
                    :aria-label="sidebarToggleLabel"
                    :title="sidebarToggleLabel"
                    @click="toggleSidebar"
                >
                    <PlatformIcon name="menu" />
                </button>
                <button ref="mobileMenuButton" class="platform-menu-button" type="button" aria-label="Buka navigasi" aria-controls="platform-navigation" :aria-expanded="mobileNavOpen" @click="openMobileNav">
                    <PlatformIcon name="menu" />
                </button>
                <div class="platform-breadcrumb"><span>{{ breadcrumbGroup }}</span><b>/</b><strong>{{ breadcrumbPage }}</strong></div>
                <button
                    ref="commandTrigger"
                    class="platform-command-trigger"
                    type="button"
                    aria-label="Buka pencarian dan perintah"
                    aria-haspopup="dialog"
                    :aria-controls="commandOpen ? 'platform-command-dialog' : undefined"
                    :aria-expanded="commandOpen"
                    aria-keyshortcuts="Control+K Meta+K"
                    @click="openCommandPalette"
                >
                    <PlatformIcon name="search" />
                    <span>Cari di panel pusat…</span>
                    <kbd>{{ commandShortcut }}</kbd>
                </button>
                <div class="platform-topbar-actions">
                    <span class="platform-environment-badge"><span class="platform-sr-only">Lingkungan server: </span>{{ platformEnvironment }}</span>
                    <Link v-if="canAccessCustomerService" href="/platform/central-chat-conversations" prefetch="hover" class="platform-icon-button platform-notification" aria-label="Customer Service">
                        <PlatformIcon name="chat" /><span v-if="topbarHandoffCount">{{ topbarHandoffCount }}</span>
                    </Link>
                    <button v-if="fullscreenAvailable" class="platform-icon-button platform-fullscreen" type="button"
                        :aria-label="fullscreen ? 'Keluar dari layar penuh' : 'Layar penuh'" @click="toggleFullscreen">
                        <PlatformIcon :name="fullscreen ? 'close' : 'expand'" />
                    </button>
                    <button v-if="appsMenuAvailable" type="button" class="platform-icon-button" popovertarget="platform-apps" aria-label="Menu aplikasi">
                        <PlatformIcon name="grid" />
                    </button>
                    <nav v-if="appsMenuAvailable" id="platform-apps" popover="auto" aria-label="Aplikasi pusat" class="platform-apps">
                        <strong>Aplikasi pusat</strong>
                        <div>
                            <Link v-for="item in visibleNavigation" :key="item.href" :href="item.href"
                                @click="$event.currentTarget.closest('nav')?.hidePopover?.()">
                                <PlatformIcon :name="item.icon" />{{ item.label }}
                            </Link>
                        </div>
                    </nav>
                    <a href="/platform/profile" class="platform-topbar-user" :aria-label="`Profil ${operator.name}`">
                        <span class="platform-avatar">{{ operator.name?.slice(0, 1) || 'P' }}</span>
                    </a>
                </div>
            </header>
            <p v-if="fullscreenError" role="alert" class="platform-alert">{{ fullscreenError }}</p>

            <section v-if="supportAccess" class="platform-support-access-banner" aria-label="Akses dukungan JIT aktif">
                <PlatformIcon name="shield" />
                <div><strong>Akses {{ supportAccess.scope_label }} JIT aktif</strong><span aria-live="polite">{{ supportAccess.tenant_name }} · {{ supportAccess.ticket_number }} · berakhir {{ formatSupportExpiry(supportAccess.expires_at) }}</span></div>
                <a :href="supportAccess.show_url">{{ supportAccess.scope === 'ticket_content_read_only' ? 'Buka tiket' : 'Buka diagnostik' }}</a>
                <button type="button" :disabled="isEndingSupportAccess" @click="endSupportAccess">{{ isEndingSupportAccess ? 'Mengakhiri…' : 'Akhiri akses' }}</button>
            </section>

            <div v-if="stepUpRetryNotice" class="platform-step-up-retry-notice" role="status">
                <PlatformIcon name="shield" />
                <span>Verifikasi berhasil. Tindakan sebelumnya belum dijalankan. Ulangi tindakan itu sekarang.</span>
                <button type="button" @click="stepUpRetryNotice = false">Tutup</button>
            </div>

            <div class="lqd-page-content-container platform-template-content">
                <slot />
            </div>
        </main>
        </div>

        <div v-if="commandOpen" class="platform-command-overlay" @click.self="closeCommandPalette">
            <section
                id="platform-command-dialog"
                ref="commandDialog"
                class="platform-command-dialog"
                role="dialog"
                aria-modal="true"
                aria-labelledby="platform-command-title"
                :aria-busy="commandStatus === 'loading'"
                @keydown="handleCommandDialogKeydown"
            >
                <div class="platform-command-heading">
                    <div>
                        <h2 id="platform-command-title">Pencarian pusat</h2>
                        <p>Cari pada bagian yang dapat Anda akses.</p>
                    </div>
                    <button type="button" class="platform-command-close" aria-label="Tutup pencarian" @click="closeCommandPalette">
                        <PlatformIcon name="close" />
                    </button>
                </div>

                <label class="platform-sr-only" for="platform-command-search">Cari halaman dan data pusat</label>
                <div class="platform-command-input-wrap">
                    <PlatformIcon name="search" />
                    <input
                        id="platform-command-search"
                        ref="commandInput"
                        v-model="commandTerm"
                        type="search"
                        autocomplete="off"
                        spellcheck="false"
                        placeholder="Cari mitra, pendaftaran, tiket, domain, percakapan, artikel…"
                        aria-describedby="platform-command-help"
                    />
                </div>

                <div id="platform-command-help" class="platform-command-help">
                    <span>Masukkan minimal 2 karakter. Percakapan dicari melalui nomor ID.</span>
                    <kbd>Esc</kbd>
                </div>

                <div class="platform-command-results" aria-live="polite" aria-relevant="additions text">
                    <section v-if="commandNavigation.length" class="platform-command-section">
                        <h3>{{ commandTerm.trim().length < 2 ? 'Menu cepat' : 'Halaman' }}</h3>
                        <ul>
                            <li v-for="item in commandNavigation" :key="item.href">
                                <Link class="platform-command-result" :href="item.href" @click="closeCommandPalette(false)">
                                    <span class="platform-command-result-type">{{ commandGroupLabel(item.group) }}</span>
                                    <span class="platform-command-result-copy"><strong>{{ item.label }}</strong></span>
                                    <PlatformIcon name="arrow" />
                                </Link>
                            </li>
                        </ul>
                    </section>
                    <p v-if="commandStatus === 'idle' && commandTerm.trim().length > 0" class="platform-command-message">Ketik minimal 2 karakter untuk mencari data.</p>
                    <p v-else-if="commandStatus === 'loading'" class="platform-command-message" role="status">Mencari data…</p>
                    <p v-else-if="commandStatus === 'unauthorized'" class="platform-command-message" role="alert">Akses ke pencarian pusat tidak tersedia. Hasil disembunyikan.</p>
                    <p v-else-if="commandStatus === 'error'" class="platform-command-message" role="alert">
                        Pencarian data gagal. <button type="button" @click="runCommandSearch">Coba lagi</button>
                    </p>
                    <p v-else-if="commandStatus === 'ready' && commandResults.length === 0" class="platform-command-message">Tidak ada data yang cocok.</p>
                    <section v-if="commandResults.length" class="platform-command-section">
                        <h3>Data pusat</h3>
                        <ul>
                        <li v-for="result in commandResults" :key="`${result.type}-${result.url}`">
                            <Link class="platform-command-result" :href="result.url" @click="closeCommandPalette(false)">
                                <span class="platform-command-result-type">{{ result.type_label }}</span>
                                <span class="platform-command-result-copy">
                                    <strong>{{ result.title }}</strong>
                                    <small>{{ result.description }}</small>
                                </span>
                                <PlatformIcon name="arrow" />
                            </Link>
                        </li>
                        </ul>
                    </section>
                </div>
            </section>
        </div>

        <PlatformStepUpDialog
            :open="stepUpOpen"
            @close="closeStepUpDialog"
            @verified="handleStepUpVerified"
        />
    </div>
</template>
