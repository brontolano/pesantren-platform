import { watch } from 'vue';
import { usePage } from '@inertiajs/vue3';

/** Resync local filter drafts from server props after Inertia changes the URL. */
export function usePlatformUrlFilterSync(sync) {
    const page = usePage();
    watch(() => page.url, sync, { flush: 'post' });
}
