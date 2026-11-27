'use client';

import { useEffect } from 'react';

/**
 * Sets data-hydrated on <html> once React has hydrated the page. The e2e tests
 * wait for it before interacting, otherwise clicks on the dev server can get
 * lost because the event handlers are not attached yet. Renders nothing.
 */
export default function HydrationMarker() {
    useEffect(() => {
        document.documentElement.dataset.hydrated = 'true';
    }, []);

    return null;
}
