import { defineConfig } from "vite";
import laravel from "laravel-vite-plugin";
import tailwindcss from "@tailwindcss/vite";
import vue from "@vitejs/plugin-vue";

export default defineConfig({
    plugins: [
        laravel({
            input: [
                "resources/css/app.css",
                "resources/css/platform-base.css",
                "resources/js/app.js",
                "resources/css/public-home.css",
                "resources/css/template-reference.css",
                "resources/css/brand-loading.css",
                "resources/js/public-home.js",
                "resources/js/central-chat.js",
                "resources/css/themes/pesantren-default/platform-foundation.css",
                "resources/css/themes/pesantren-default/platform.css",
                "resources/css/platform-server.css",
                "resources/css/platform-domain.css",
                "resources/css/platform-ai.css",
                "resources/css/platform-ai-provider-configs.css",
                "resources/css/platform-knowledge.css",
                "resources/css/platform-blog.css",
                "resources/css/platform-blog-editor.css",
                "resources/css/platform-media.css",
                "resources/css/platform-media-attempts.css",
                "resources/css/platform-media-settings.css",
                "resources/css/platform-tenants.css",
                "resources/css/platform-tenant-editor.css",
                "resources/css/platform-tenant-installation.css",
                "resources/css/platform-access.css",
                "resources/css/platform-module-activation.css",
                "resources/css/platform-leads.css",
                "resources/css/platform-notifications.css",
                "resources/css/platform-notification-editor.css",
                "resources/css/platform-support.css",
                "resources/css/platform-visits.css",
                "resources/css/platform-incidents.css",
                "resources/css/platform-customer-service.css",
                "resources/css/platform-response-statistics.css",
                "resources/css/themes/pesantren-default/tenant.css",
                "resources/css/themes/pesantren-default/admin.css",
                "resources/css/filament/pesantren/auth-login.css",
                // Tema EKSTERNAL (multi-build): tiap tema = build CSS terpisah,
                // dipilih per-tenant saat runtime (PanelTheme::cssEntry()).
                "resources/css/filament/pesantren/theme-brisk.css",
                "resources/css/filament/pesantren/theme-nord.css",
                "resources/css/filament/pesantren/theme-moonlight.css",
                "resources/css/filament/pesantren/theme-neobrutalism.css",
            ],
            refresh: true,
        }),
        vue({
            template: {
                transformAssetUrls: {
                    base: null,
                    includeAbsolute: false,
                },
            },
        }),
        tailwindcss(),
    ],
    resolve: {
        alias: {
            "@": "/resources/js",
        },
    },
    server: {
        watch: {
            ignored: ["**/storage/framework/views/**"],
        },
    },
});
