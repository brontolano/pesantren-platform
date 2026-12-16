<script setup>
import { Head } from '@inertiajs/vue3';
import PlatformAppLayout from '@/Layouts/PlatformAppLayout.vue';

defineProps({
    operator: { type: Object, required: true },
    navigation: { type: Array, required: true },
    groups: { type: Array, required: true },
    legacyPanelUrl: { type: String, default: null },
});
</script>

<template>
    <Head title="Peta Situs · Panel pusat" />
    <PlatformAppLayout
        :operator="operator"
        :navigation="navigation"
        :legacy-panel-url="legacyPanelUrl"
        breadcrumb-group="Navigasi"
        breadcrumb-page="Peta Situs"
    >
        <div class="platform-content">
            <section class="platform-page-heading">
                <div>
                    <p class="platform-eyebrow">Ruang kendali pusat</p>
                    <h1>Peta situs panel</h1>
                    <p>Susunan halaman panel pusat yang dapat diakses oleh akun Anda.</p>
                </div>
            </section>

            <div class="platform-site-map-grid" aria-label="Peta halaman panel pusat">
                <section
                    v-for="group in groups"
                    :key="group.key"
                    class="platform-panel platform-site-map-group"
                    :aria-labelledby="`platform-site-map-${group.key}`"
                >
                    <header class="platform-panel-header">
                        <h2 :id="`platform-site-map-${group.key}`">{{ group.label }}</h2>
                        <span>{{ group.items.length }} halaman</span>
                    </header>
                    <ul class="platform-site-map-list">
                        <li v-for="item in group.items" :key="item.href">
                            <a :href="item.href" :aria-current="item.active ? 'page' : undefined">
                                <span>{{ item.label }}</span>
                                <span class="platform-site-map-arrow" aria-hidden="true">↗</span>
                            </a>
                        </li>
                    </ul>
                </section>
            </div>
        </div>
    </PlatformAppLayout>
</template>
