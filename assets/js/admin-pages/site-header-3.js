
function shToast(msg) {
    const t = document.getElementById('shToast');
    t.innerHTML = msg;
    t.classList.add('show');
    clearTimeout(t._t);
    t._t = setTimeout(() => t.classList.remove('show'), 2500);
}

// Unsaved changes warning
(function() {
    let dirty = false;
    const forms = document.querySelectorAll('form');
    forms.forEach(f => {
        f.addEventListener('input', () => { dirty = true; });
        f.addEventListener('submit', () => { dirty = false; });
    });
    window.addEventListener('beforeunload', e => {
        if (dirty) { e.preventDefault(); e.returnValue = ''; }
    });
})();
