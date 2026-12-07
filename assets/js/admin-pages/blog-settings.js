
/* TOAST */
function bsToast(msg, type = 'success') {
    const wrap = document.getElementById('toastWrap');
    const t = document.createElement('div');
    t.className = 'bs-toast ' + type;
    t.innerHTML = msg;
    wrap.appendChild(t);
    setTimeout(() => {
        t.style.animation = 'bsToastIn 0.3s reverse';
        setTimeout(() => t.remove(), 300);
    }, 3000);
}

/* SWITCH TOGGLE */
function toggleSwitch(row) {
    const cb = row.querySelector('input[type="checkbox"]');
    if (!cb) return;
    cb.checked = !cb.checked;
    updatePreview();
}

/* PREVIEW UPDATER */
function updatePreview() {
    const title = document.querySelector('input[name="blog_title"]');
    const tagline = document.querySelector('input[name="blog_tagline"]');
    if (title) document.getElementById('pvTitle').textContent = title.value || 'Blog';
    if (tagline) document.getElementById('pvTagline').textContent = tagline.value || '';

    // Update meta visibility in preview
    ['show_author','show_date','show_reading_time','show_categories','show_tags'].forEach(name => {
        const cb = document.querySelector(`input[name="${name}"]`);
        const sel = `[data-preview-${name}]`;
        document.querySelectorAll(sel).forEach(el => {
            if (cb) el.style.display = cb.checked ? '' : 'none';
        });
    });
}

/* Bind live updates */
document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('input[name="blog_title"], input[name="blog_tagline"]').forEach(el => {
        el.addEventListener('input', updatePreview);
    });
});

/* IMPORT MODAL */
function openImportModal() {
    document.getElementById('importModal').classList.add('show');
    document.body.style.overflow = 'hidden';
}
function closeImportModal() {
    document.getElementById('importModal').classList.remove('show');
    document.body.style.overflow = '';
}
document.getElementById('importModal')?.addEventListener('click', e => {
    if (e.target === this) closeImportModal();
});

/* RESET */
function resetAll() {
    if (!confirm('Reset ALL settings to defaults?\n\nThis cannot be undone.')) return;
    document.getElementById('resetForm').submit();
}

/* KEYBOARD */
document.addEventListener('keydown', e => {
    if (e.key === 'Escape') {
        closeImportModal();
        return;
    }
    if (['INPUT','TEXTAREA','SELECT'].includes(e.target.tagName)) {
        if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 's') {
            e.preventDefault();
            document.getElementById('settingsForm').submit();
        }
        return;
    }
    if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 's') {
        e.preventDefault();
        document.getElementById('settingsForm').submit();
    }
});

/* INIT */
updatePreview();
