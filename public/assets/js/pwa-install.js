(function() {
    'use strict';

    let deferredPrompt = null;
    const banner = document.getElementById('pwaInstallBanner');
    const installBtn = document.getElementById('pwaInstallBtn');
    const dismissBtn = document.getElementById('pwaDismissBtn');

    // Check if already dismissed
    const dismissed = localStorage.getItem('pwa_banner_dismissed');
    const isStandalone = window.matchMedia('(display-mode: standalone)').matches 
        || window.navigator.standalone === true;

    // Already installed or dismissed
    if (isStandalone || dismissed === 'true') {
        return;
    }

    // Capture install prompt
    window.addEventListener('beforeinstallprompt', (e) => {
        e.preventDefault();
        deferredPrompt = e;

        // Show banner after 3 seconds
        setTimeout(() => {
            if (banner) {
                banner.classList.remove('is-hidden');
                banner.classList.add('show');
            }
        }, 3000);
    });

    // Install button
    installBtn?.addEventListener('click', async () => {
        if (!deferredPrompt) {
            // Fallback: show instructions
            alert('To install:\n\n• Chrome: Menu (⋮) → Install App\n• Safari: Share → Add to Home Screen\n• Edge: Menu → Apps → Install');
            return;
        }

        deferredPrompt.prompt();
        const { outcome } = await deferredPrompt.userChoice;

        if (outcome === 'accepted') {
            console.log('[PWA] User accepted install');
            banner?.classList.remove('show');
            banner?.classList.add('is-hidden');
        }

        deferredPrompt = null;
    });

    // Dismiss button
    dismissBtn?.addEventListener('click', () => {
        banner?.classList.remove('show');
        banner?.classList.add('is-hidden');
        localStorage.setItem('pwa_banner_dismissed', 'true');
    });

    // Listen for app installed
    window.addEventListener('appinstalled', () => {
        console.log('[PWA] Installed');
        banner?.classList.remove('show');
        banner?.classList.add('is-hidden');
        deferredPrompt = null;
    });

    // Show banner for iOS (no beforeinstallprompt)
    if (/iPhone|iPad|iPod/.test(navigator.userAgent) && !window.navigator.standalone) {
        setTimeout(() => {
            if (banner && !dismissed) {
                banner.classList.remove('is-hidden');
                banner.classList.add('show');
            }
        }, 5000);
    }
})();