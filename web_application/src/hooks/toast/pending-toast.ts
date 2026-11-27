import type { ToastProps } from '@/hooks/toast/toast';

// Toasts live in client memory and are lost when the browser loads a new
// document (e.g. router.back() to a page that was not opened client-side,
// or window.location.reload()). A toast that should survive this is kept in
// the session storage while the page unloads and shown again on the next page.

const STORAGE_KEY = 'vereinfacht:pending-toast';
const MAX_AGE_MS = 10_000;

export interface PendingToast {
    variant: ToastProps['variant'];
    description: string;
}

/**
 * Keep the toast if the current document is unloaded within `timeoutMs`.
 * Client-side navigations do not unload the document, so nothing is stored
 * for them – the toast is still in memory there.
 */
export function keepToastAcrossPageLoad(
    toast: PendingToast,
    timeoutMs: number = 5_000,
) {
    const store = () => {
        try {
            window.sessionStorage.setItem(
                STORAGE_KEY,
                JSON.stringify({ ...toast, createdAt: Date.now() }),
            );
        } catch {
            // storage not available (private mode, blocked) – toast is lost as before
        }
    };

    window.addEventListener('pagehide', store, { once: true });
    window.setTimeout(
        () => window.removeEventListener('pagehide', store),
        timeoutMs,
    );
}

/** Returns a kept toast once and removes it from the storage. */
export function takePendingToast(): PendingToast | null {
    try {
        const raw = window.sessionStorage.getItem(STORAGE_KEY);

        if (!raw) {
            return null;
        }

        window.sessionStorage.removeItem(STORAGE_KEY);
        const { variant, description, createdAt } = JSON.parse(raw);

        if (
            typeof description !== 'string' ||
            Date.now() - createdAt > MAX_AGE_MS
        ) {
            return null;
        }

        return { variant, description };
    } catch {
        return null;
    }
}
