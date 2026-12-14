<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, ref } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import PlatformIcon from '@/Components/Platform/PlatformIcon.vue';

const props = defineProps({
    operator: { type: Object, required: true },
    navigation: { type: Array, required: true },
    legacyPanelUrl: { type: String, default: null },
    handoffCount: { type: [Number, String], default: 0 },
    breadcrumbGroup: { type: String, default: 'Ruang kendali' },
    breadcrumbPage: { type: String, default: 'Beranda' },
});

const mobileNavOpen = ref(false);
const mobileMenuButton = ref(null);
const mobileCloseButton = ref(null);
const sidebarRef = ref(null);
const previouslyFocusedElement = ref(null);
const previousBodyOverflow = ref('');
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
const page = usePage();
const isLoggingOut = ref(false);
const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
const topbarHandoffCount = computed(() => Number(props.handoffCount || page.props.platform?.handoff_count || 0));
const canAccessCustomerService = computed(() => props.navigation.some((item) => item.href?.includes('/platform/central-chat-conversations')));
const sidebarToggleLabel = computed(() => sidebarCollapsed.value ? 'Lebarkan sidebar' : 'Ciutkan sidebar');

const navGroups = computed(() => [
    { key: 'utama', label: 'Ruang kerja' },
    { key: 'operasional', label: 'Operasional' },
    { key: 'komunikasi', label: 'Komunikasi' },
    { key: 'konten', label: 'Konten' },
    { key: 'akses', label: 'Akses' },
]);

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
    if (event.shiftKey && document.activeElement === first) {
        event.preventDefault();
        last.focus();
    } else if (!event.shiftKey && document.activeElement === last) {
        event.preventDefault();
        first.focus();
    }
}

onMounted(() => {
    sidebarCollapsed.value = readSidebarPreference();
    document.addEventListener('keydown', handleMobileNavKeydown);
});

onBeforeUnmount(() => {
    document.removeEventListener('keydown', handleMobileNavKeydown);
    document.body.style.overflow = previousBodyOverflow.value;
});
</script>

<template>
    <div
        class="platform-app"
        data-platform-theme="theme-1"
        :class="{ 'is-sidebar-collapsed': sidebarCollapsed }"
        @keydown.esc="closeMobileNav"
    >
        <a class="platform-skip-link" href="#platform-main">Lewati ke isi utama</a>
        <aside
            id="platform-navigation"
            ref="sidebarRef"
            class="platform-sidebar"
            :class="{ 'is-open': mobileNavOpen }"
            aria-label="Navigasi ruang kendali"
        >
            <div class="platform-brand">
                <a href="/" aria-label="Pesantren.online beranda">
                    <img src="/assets/brand/pesantren-online-logo-primary.png" alt="Pesantren.online" />
                    <span class="platform-brand-mark" aria-hidden="true">P</span>
                </a>
                <button ref="mobileCloseButton" class="platform-sidebar-close" type="button" aria-label="Tutup navigasi" @click="closeMobileNav">
                    <PlatformIcon name="close" />
                </button>
            </div>

            <div class="platform-workspace-switcher">
                <span class="platform-avatar platform-avatar--brand">P</span>
                <span>
                    <small>Ruang kendali</small>
                    <strong>Pesantren.online</strong>
                </span>
                <span class="platform-workspace-state">Pusat</span>
            </div>

            <nav class="platform-nav" aria-label="Navigasi ruang kendali">
                <div v-for="group in navGroups" :key="group.key" class="platform-nav-group">
                    <p>{{ group.label }}</p>
                    <Link
                        v-for="item in navigation.filter((entry) => entry.group === group.key)"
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
            </nav>

            <div class="platform-sidebar-footer">
                <a v-if="legacyPanelUrl" :href="legacyPanelUrl" class="platform-legacy-link">Kelola modul lanjutan <span>↗</span></a>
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

        <main id="platform-main" class="platform-main" tabindex="-1">
            <header class="platform-topbar">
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
                <div class="platform-topbar-actions">
                    <span class="platform-topbar-note"><span class="platform-live-dot"></span>Data pusat</span>
                    <Link v-if="canAccessCustomerService" href="/platform/central-chat-conversations" prefetch="hover" class="platform-icon-button platform-notification" aria-label="Customer Service">
                        <PlatformIcon name="chat" /><span v-if="topbarHandoffCount">{{ topbarHandoffCount }}</span>
                    </Link>
                    <div class="platform-topbar-user"><span class="platform-avatar">{{ operator.name?.slice(0, 1) || 'P' }}</span><span>{{ operator.name }}</span></div>
                </div>
            </header>

            <slot />
        </main>
    </div>
</template>
