import { nextTick, onBeforeUnmount, watch } from 'vue';

const FOCUSABLE_SELECTOR = [
    'a[href]',
    'button:not([disabled])',
    'input:not([disabled]):not([type="hidden"])',
    'select:not([disabled])',
    'textarea:not([disabled])',
    '[tabindex]:not([tabindex="-1"])',
].join(',');

/** Keep keyboard focus inside a platform dialog and return it to the opener. */
export function useDialogFocus(open, dialog, close) {
    let previousFocus = null;
    let keydownHandler = null;

    function cleanup() {
        if (keydownHandler) {
            document.removeEventListener('keydown', keydownHandler);
            keydownHandler = null;
        }

        if (previousFocus && typeof previousFocus.focus === 'function' && document.contains(previousFocus)) {
            previousFocus.focus();
        }

        previousFocus = null;
    }

    function focusDialog() {
        const element = dialog.value;
        if (!element) return;

        const focusable = [...element.querySelectorAll(FOCUSABLE_SELECTOR)];
        (focusable[0] || element).focus();
    }

    function trapFocus(event) {
        const element = dialog.value;
        if (!element) return;

        if (event.key === 'Escape') {
            event.preventDefault();
            close();
            return;
        }

        if (event.key !== 'Tab') return;

        const focusable = [...element.querySelectorAll(FOCUSABLE_SELECTOR)];
        if (!focusable.length) {
            event.preventDefault();
            element.focus();
            return;
        }

        const first = focusable[0];
        const last = focusable[focusable.length - 1];
        if (event.shiftKey && document.activeElement === first) {
            event.preventDefault();
            last.focus();
        } else if (!event.shiftKey && document.activeElement === last) {
            event.preventDefault();
            first.focus();
        }
    }

    watch(open, (isOpen) => {
        if (!isOpen) {
            cleanup();
            return;
        }

        previousFocus = document.activeElement;
        keydownHandler = trapFocus;
        document.addEventListener('keydown', keydownHandler);
        nextTick(focusDialog);
    }, { flush: 'post' });

    onBeforeUnmount(cleanup);
}
