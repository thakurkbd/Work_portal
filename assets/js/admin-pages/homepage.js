
// Icon picker highlight
document.querySelectorAll('.icon-radio').forEach(radio => {
    radio.addEventListener('change', function() {
        document.querySelectorAll('.icon-pick').forEach(el => {
            el.style.borderColor = '#e2e8f0';
            el.style.background = 'transparent';
        });
        const div = this.nextElementSibling;
        div.style.borderColor = '#2563EB';
        div.style.background = '#eff6ff';
    });
});

// Tab persist via URL hash
document.addEventListener('DOMContentLoaded', function() {
    const hash = location.hash;
    if (hash) {
        const tab = document.querySelector(`[data-bs-target="${hash}"]`);
        if (tab) new bootstrap.Tab(tab).show();
    }
    document.querySelectorAll('[data-bs-toggle="tab"]').forEach(tab => {
        tab.addEventListener('shown.bs.tab', function(e) {
            history.replaceState(null, null, e.target.dataset.bsTarget);
        });
    });
});
