if ('serviceWorker' in navigator) {
    window.addEventListener('load', () => {
        navigator.serviceWorker.register('/work-portal/public/service-worker.js', {
            scope: '/work-portal/public/'
        })
        .then(reg => {
            console.log('[PWA] Service Worker registered:', reg.scope);

            // Check for updates
            reg.addEventListener('updatefound', () => {
                const newWorker = reg.installing;
                newWorker.addEventListener('statechange', () => {
                    if (newWorker.state === 'installed' && navigator.serviceWorker.controller) {
                        console.log('[PWA] Update available');
                        // Optional: show update notification
                    }
                });
            });
        })
        .catch(err => {
            console.log('[PWA] SW registration failed:', err);
        });
    });
}