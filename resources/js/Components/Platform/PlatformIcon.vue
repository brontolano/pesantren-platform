<script setup>
const props = defineProps({
    name: { type: String, default: 'sparkles' },
});

const iconPaths = {
    grid: 'M3 3h7v7H3zM14 3h7v7h-7zM3 14h7v7H3zM14 14h7v7h-7z',
    expand: 'M3 9V3h6m6 0h6v6m0 6v6h-6m-6 0H3v-6',
    home: 'M3 10.8 12 3l9 7.8V21a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1v-10.2Z',
    users: 'M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8Zm7-7.7a4 4 0 0 1 0 7.4M22 21v-2a4 4 0 0 0-3-3.87',
    clipboard: 'M9 5h6M9 3h6a1 1 0 0 1 1 1v2h2a2 2 0 0 1 2 2v13a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h2V4a1 1 0 0 1 1-1Zm-1 9h8m-8 4h5',
    globe: 'M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18Zm0-18c2.2 2.4 3.3 5.4 3.3 9S14.2 18.6 12 21M3 12h18',
    ticket: 'm8 7 8 10M7 3h10a2 2 0 0 1 2 2v3a2 2 0 0 0 0 8v3a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2v-3a2 2 0 0 0 0-8V5a2 2 0 0 1 2-2Z',
    calendar: 'M7 3v3m10-3v3M4 9h16M5 5h14a1 1 0 0 1 1 1v14H4V6a1 1 0 0 1 1-1Zm3 8h2m2 0h2m-6 4h2m2 0h2',
    server: 'M4 4h16v5H4V4Zm0 11h16v5H4v-5Zm3-8h.01M7 18h.01M11 7h6m-6 11h6',
    sparkles: 'm12 3 1.3 4.7L18 9l-4.7 1.3L12 15l-1.3-4.7L6 9l4.7-1.3L12 3ZM19 15l.7 2.3L22 18l-2.3.7L19 21l-.7-2.3L16 18l2.3-.7L19 15ZM5 15l.6 1.9L7.5 18l-1.9.6L5 20.5l-.6-1.9L2.5 18l1.9-.6L5 15Z',
    alert: 'M12 3 2.7 20a1 1 0 0 0 .9 1.5h16.8a1 1 0 0 0 .9-1.5L12 3Zm0 5v5m0 4h.01',
    chat: 'M20 11a7 7 0 0 1-7 7H8l-5 3v-5.2A7 7 0 1 1 20 11Z',
    bell: 'M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9ZM10 21h4',
    book: 'M4 5.5A2.5 2.5 0 0 1 6.5 3H20v16H6.5A2.5 2.5 0 0 0 4 21.5v-16ZM4 5.5v16M8 7h8m-8 4h8',
    arrow: 'M5 12h13m-5-5 5 5-5 5',
    'arrow-left': 'M19 12H5m5-5-5 5 5 5',
    plus: 'M12 5v14M5 12h14',
    play: 'm8 5 11 7-11 7V5Z',
    close: 'm6 6 12 12M18 6 6 18',
    menu: 'M4 7h16M4 12h16M4 17h16',
    logout: 'M10 4H5a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h5m4-4 4-4-4-4m4 4H9',
    activity: 'M3 12h4l2-7 4 14 2-7h6',
    database: 'M4 6c0-1.7 3.6-3 8-3s8 1.3 8 3-3.6 3-8 3-8-1.3-8-3Zm0 0v6c0 1.7 3.6 3 8 3s8-1.3 8-3V6m-16 6v6c0 1.7 3.6 3 8 3s8-1.3 8-3v-6',
    layers: 'm12 3 9 4.5-9 4.5-9-4.5L12 3Zm-9 9 9 4.5 9-4.5M3 16.5 12 21l9-4.5',
    shield: 'M12 3 20 6v5c0 5.1-3.4 8.5-8 10-4.6-1.5-8-4.9-8-10V6l8-3Zm-3.5 8.5 2.3 2.3 4.7-4.7',
    lock: 'M6 10h12v10H6V10Zm3 0V7a3 3 0 0 1 6 0v3',
    cpu: 'M9 9h6v6H9V9Zm-3 3H3m18 0h-3M12 6V3m0 18v-3M6 6 4 4m14 2 2-2M6 18l-2 2m14-2 2 2M7 4h10a3 3 0 0 1 3 3v10a3 3 0 0 1-3 3H7a3 3 0 0 1-3-3V7a3 3 0 0 1 3-3Z',
    memory: 'M5 6h14v12H5V6Zm-3 3h3m-3 3h3m-3 3h3m14-6h3m-3 3h3m-3 3h3M9 9h6v6H9V9Z',
    'hard-drive': 'M4 7h16l2 10H2L4 7Zm1 0 1-4h12l1 4M7 12h.01M11 12h.01M15 12h.01',
    clock: 'M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18Zm0-14v5l3 2',
    check: 'm5 12 4 4L19 6',
    search: 'm21 21-4.3-4.3M10.8 18a7.2 7.2 0 1 1 0-14.4 7.2 7.2 0 0 1 0 14.4Z',
    map: 'M3 6.5 9 3l6 3 6-3v14.5L15 21l-6-3-6 3V6.5Zm6-3.5v15m6-12v15',
    history: 'M3 12a9 9 0 1 0 3-6.7M3 4v6h6m3-3v5l3 2',
    edit: 'm4 16.5V20h3.5L18.8 8.7l-3.5-3.5L4 16.5Zm11.8-9.8 1.5-1.5a1.4 1.4 0 0 1 2 0l.5.5a1.4 1.4 0 0 1 0 2l-1.5 1.5',
    eye: 'M2.5 12s3.2-5 9.5-5 9.5 5 9.5 5-3.2 5-9.5 5-9.5-5-9.5-5Zm9.5 2.4a2.4 2.4 0 1 0 0-4.8 2.4 2.4 0 0 0 0 4.8Z',
    link: 'M10 13.5 8.5 15a3.5 3.5 0 0 1-5-5l3-3a3.5 3.5 0 0 1 5 0m2.5 3.5 1.5-1.5a3.5 3.5 0 0 1 5 5l-3 3a3.5 3.5 0 0 1-5 0M8 16l8-8',
};
</script>

<template>
    <svg
        class="platform-svg-icon"
        viewBox="0 0 24 24"
        fill="none"
        stroke="currentColor"
        stroke-width="1.8"
        stroke-linecap="round"
        stroke-linejoin="round"
        aria-hidden="true"
        focusable="false"
    >
        <path :d="iconPaths[props.name] || iconPaths.sparkles" />
    </svg>
</template>
