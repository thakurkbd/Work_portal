
/* ============================================================
   SIDEBAR v5.0 — ROLE-AWARE JS
   ============================================================ */

// Mini mode init
(function() {
    if (window.innerWidth >= 992 && localStorage.getItem('sidebar_mini') === '1') {
        document.body.classList.add('sidebar-mini');
    }
    document.documentElement.classList.remove('sidebar-mini-preload');
})();

/* Group toggle */
function toggleGroup(btn) {
    const group = btn.closest('.sidebar-group');
    if (!group) return;
    group.classList.toggle('open');
    const key = group.dataset.groupId || btn.querySelector('span')?.textContent.trim() || '';
    if (key) {
        try {
            const openGroups = JSON.parse(localStorage.getItem('sidebar_open_groups') || '{}');
            openGroups[key] = group.classList.contains('open');
            localStorage.setItem('sidebar_open_groups', JSON.stringify(openGroups));
        } catch(e) {}
    }
}

function restoreGroups() {
    try {
        const openGroups = JSON.parse(localStorage.getItem('sidebar_open_groups') || '{}');
        document.querySelectorAll('.sidebar-group').forEach(group => {
            const key = group.dataset.groupId;
            if (key && openGroups[key] === true) group.classList.add('open');
        });
    } catch(e) {}
}

/* Expand / Collapse All */
document.getElementById('expandAllBtn')?.addEventListener('click', function() {
    const openGroups = {};
    document.querySelectorAll('.sidebar-group').forEach(g => {
        g.classList.add('open');
        if (g.dataset.groupId) openGroups[g.dataset.groupId] = true;
    });
    try { localStorage.setItem('sidebar_open_groups', JSON.stringify(openGroups)); } catch(e) {}
});
document.getElementById('collapseAllBtn')?.addEventListener('click', function() {
    document.querySelectorAll('.sidebar-group').forEach(g => g.classList.remove('open'));
    try { localStorage.setItem('sidebar_open_groups', '{}'); } catch(e) {}
});

/* SEARCH with highlight */
(function() {
    const searchInput = document.getElementById('sidebarSearch');
    const searchWrap  = document.getElementById('sidebarSearchWrap');
    const clearBtn    = document.getElementById('searchClear');
    const emptyMsg    = document.getElementById('sidebarEmpty');
    const nav         = document.getElementById('sidebarNav');
    if (!searchInput || !nav) return;

    function highlight(el, text, q) {
        if (!q) { el.textContent = text; return; }
        const idx = text.toLowerCase().indexOf(q);
        if (idx === -1) { el.textContent = text; return; }
        el.innerHTML = text.substring(0, idx) +
            '<mark>' + text.substring(idx, idx + q.length) + '</mark>' +
            text.substring(idx + q.length);
    }

    function runSearch() {
        const q = searchInput.value.trim().toLowerCase();
        searchWrap.classList.toggle('has-value', q.length > 0);
        let visibleCount = 0;

        document.querySelectorAll('.sidebar-group').forEach(group => {
            const items = group.querySelectorAll('.nav-link');
            const groupTitle = group.querySelector('.sidebar-group-toggle span')?.textContent.toLowerCase() || '';
            let groupHasMatch = false;

            items.forEach(item => {
                const labelEl = item.querySelector('.item-label') || item.querySelector('span');
                const text = (labelEl?.textContent || '') + ' ' + (item.dataset.search || '');
                const match = !q || text.toLowerCase().includes(q) || groupTitle.includes(q);
                item.style.display = match ? '' : 'none';
                if (match) {
                    groupHasMatch = true;
                    if (labelEl && labelEl.dataset.original) {
                        highlight(labelEl, labelEl.dataset.original, q);
                    }
                }
            });

            if (q) {
                group.style.display = groupHasMatch ? '' : 'none';
                if (groupHasMatch) { group.classList.add('open'); visibleCount += items.length; }
            } else {
                group.style.display = '';
            }
        });

        document.querySelectorAll('#sidebarNav > .nav-link').forEach(link => {
            const labelEl = link.querySelector('span');
            const text = (labelEl?.textContent || '') + ' ' + (link.dataset.search || '');
            const match = !q || text.toLowerCase().includes(q);
            link.style.display = match ? '' : 'none';
            if (match) {
                visibleCount++;
                if (labelEl && labelEl.dataset.original) {
                    highlight(labelEl, labelEl.dataset.original, q);
                }
            }
        });

        emptyMsg?.classList.toggle('show', q.length > 0 && visibleCount === 0);
    }

    // Store original labels
    document.querySelectorAll('.item-label, #sidebarNav > .nav-link span').forEach(el => {
        el.dataset.original = el.textContent;
    });

    searchInput.addEventListener('input', runSearch);
    clearBtn?.addEventListener('click', () => { searchInput.value = ''; runSearch(); searchInput.focus(); });
    searchInput.addEventListener('keydown', e => {
        if (e.key === 'Escape') { searchInput.value = ''; runSearch(); searchInput.blur(); }
    });
})();

/* Pinned items */
function getPins() {
    try { return JSON.parse(localStorage.getItem('sidebar_pins') || '[]'); } catch(e) { return []; }
}
function savePins(pins) {
    try { localStorage.setItem('sidebar_pins', JSON.stringify(pins)); } catch(e) {}
}
function togglePin(btn, id, label, icon, url) {
    id = String(id);
    let pins = getPins();
    const exists = pins.find(p => p.id === id);
    if (exists) pins = pins.filter(p => p.id !== id);
    else pins.push({ id, label, icon, url });
    savePins(pins);
    renderPins();
    document.querySelectorAll('.pin-btn').forEach(b => {
        const parentId = b.closest('.nav-link')?.dataset.itemId;
        if (parentId === id) {
            b.classList.toggle('pinned', !exists);
            b.querySelector('i').className = exists ? 'bi bi-star' : 'bi bi-star-fill';
        }
    });
}
function renderPins() {
    const pins = getPins();
    const section = document.getElementById('pinnedSection');
    const list = document.getElementById('pinnedList');
    if (!section || !list) return;
    if (!pins.length) { section.style.display = 'none'; return; }
    section.style.display = 'block';
    list.innerHTML = pins.map(p => `
        <a href="${p.url}" class="nav-link" data-tooltip="${escapeHtml(p.label)}">
            <i class="bi ${p.icon}"></i>
            <span>${escapeHtml(p.label)}</span>
            <button type="button" class="pin-remove" data-unpin-id="${escapeHtml(p.id)}" title="Unpin">
                <i class="bi bi-x"></i>
            </button>
        </a>
    `).join('');
    document.querySelectorAll('.pin-btn').forEach(b => {
        const parentId = b.closest('.nav-link')?.dataset.itemId;
        const isPinned = pins.some(p => p.id === parentId);
        b.classList.toggle('pinned', isPinned);
        b.querySelector('i').className = isPinned ? 'bi bi-star-fill' : 'bi bi-star';
    });
}
function unpin(id) {
    id = String(id);
    const pins = getPins().filter(p => p.id !== id);
    savePins(pins);
    renderPins();
}
document.getElementById('clearPinsBtn')?.addEventListener('click', function() {
    if (confirm('Clear all pinned items?')) { savePins([]); renderPins(); }
});
function escapeHtml(s) {
    return String(s).replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'})[c]);
}

/* MOBILE SIDEBAR + DRAG-TO-REVEAL */
(function() {
    const sidebar  = document.getElementById('sidebar');
    const toggleBtn = document.getElementById('sidebarToggle');
    const overlay  = document.getElementById('sidebarOverlay');
    let scrollY = 0;

    function openMobile() {
        if (!sidebar) return;
        scrollY = window.scrollY;
        sidebar.classList.add('mobile-open');
        overlay?.classList.add('show');
        document.body.classList.add('sidebar-locked');
        document.body.style.top = `-${scrollY}px`;
    }
    function closeMobile() {
        if (!sidebar) return;
        sidebar.classList.remove('mobile-open');
        overlay?.classList.remove('show');
        document.body.classList.remove('sidebar-locked');
        document.body.style.top = '';
        window.scrollTo(0, scrollY);
    }

    toggleBtn?.addEventListener('click', e => {
        e.preventDefault();
        sidebar.classList.contains('mobile-open') ? closeMobile() : openMobile();
    });
    overlay?.addEventListener('click', closeMobile);
    document.querySelectorAll('.sidebar-nav .nav-link').forEach(link => {
        link.addEventListener('click', () => {
            if (window.innerWidth < 992 && !link.querySelector('.pin-btn')) {
                setTimeout(closeMobile, 100);
            }
        });
    });
    document.addEventListener('keydown', e => {
        if (e.key === 'Escape' && sidebar.classList.contains('mobile-open')) closeMobile();
    });
    window.addEventListener('resize', () => {
        if (window.innerWidth >= 992 && sidebar.classList.contains('mobile-open')) closeMobile();
    });

    // Drag-to-reveal
    let startX = 0, startY = 0, currentX = 0, dragging = false, horizontal = false, fromOpen = false;
    document.addEventListener('touchstart', e => {
        if (window.innerWidth >= 992) return;
        const t = e.touches[0];
        startX = t.clientX; startY = t.clientY; currentX = startX;
        dragging = false; horizontal = false; fromOpen = false;
        if (sidebar.classList.contains('mobile-open')) {
            if (e.target.closest('#sidebar') || e.target.closest('#sidebarOverlay')) {
                dragging = true; fromOpen = true;
            }
        } else if (startX < 40) {
            dragging = true;
        }
    }, { passive: true });
    document.addEventListener('touchmove', e => {
        if (!dragging || window.innerWidth >= 992) return;
        const t = e.touches[0];
        const dx = t.clientX - startX;
        const dy = t.clientY - startY;
        if (!horizontal && (Math.abs(dx) > 8 || Math.abs(dy) > 8)) {
            horizontal = Math.abs(dx) > Math.abs(dy);
            if (!horizontal) { dragging = false; return; }
            sidebar.classList.add('dragging');
        }
        if (!horizontal) return;
        currentX = t.clientX;
        const w = Math.min(280, window.innerWidth * 0.85);
        if (!fromOpen && dx > 0) {
            const prog = Math.min(1, dx / w);
            sidebar.style.transform = `translateX(${-100 + prog * 100}%)`;
            overlay?.classList.add('show');
            if (overlay) overlay.style.opacity = prog;
        } else if (fromOpen && dx < 0) {
            const prog = Math.min(1, Math.abs(dx) / w);
            sidebar.style.transform = `translateX(${-prog * 100}%)`;
            if (overlay) overlay.style.opacity = 1 - prog;
        }
    }, { passive: true });
    document.addEventListener('touchend', e => {
        if (!dragging) { sidebar.classList.remove('dragging'); return; }
        const dx = currentX - startX;
        const w = Math.min(280, window.innerWidth * 0.85);
        const prog = Math.abs(dx) / w;
        sidebar.classList.remove('dragging');
        sidebar.style.transform = '';
        overlay && (overlay.style.opacity = '');
        if (!fromOpen) {
            if (dx > 80 || prog > 0.35) openMobile();
            else { sidebar.classList.remove('mobile-open'); overlay?.classList.remove('show'); document.body.classList.remove('sidebar-locked'); }
        } else {
            if (dx < -80 || prog > 0.35) closeMobile();
        }
        dragging = false; horizontal = false;
    }, { passive: true });
})();

/* Mini mode toggle */
document.getElementById('miniModeToggle')?.addEventListener('click', () => {
    document.body.classList.toggle('sidebar-mini');
    try { localStorage.setItem('sidebar_mini', document.body.classList.contains('sidebar-mini') ? '1' : '0'); } catch(e) {}
});

/* Keyboard shortcuts */
document.addEventListener('keydown', e => {
    if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'b') {
        e.preventDefault();
        if (window.innerWidth >= 992) {
            document.body.classList.toggle('sidebar-mini');
            try { localStorage.setItem('sidebar_mini', document.body.classList.contains('sidebar-mini') ? '1' : '0'); } catch(e) {}
        } else {
            document.getElementById('sidebarToggle')?.click();
        }
    }
    if ((e.ctrlKey || e.metaKey) && e.key === '/') {
        e.preventDefault();
        const s = document.getElementById('sidebarSearch');
        if (s) {
            if (window.innerWidth < 992 && !document.getElementById('sidebar')?.classList.contains('mobile-open')) {
                document.getElementById('sidebarToggle')?.click();
                setTimeout(() => s.focus(), 350);
            } else s.focus();
        }
    }
    if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'd') {
        e.preventDefault();
        if (typeof toggleDarkMode === 'function') toggleDarkMode();
    }
});

/* Init */
document.addEventListener('DOMContentLoaded', () => {
    restoreGroups();
    renderPins();
});

document.addEventListener('click', event => {
    const target = event.target;
    if (!(target instanceof Element)) return;

    const groupToggle = target.closest('.sidebar-group-toggle');
    if (groupToggle) {
        toggleGroup(groupToggle);
        return;
    }

    const pinButton = target.closest('.pin-btn');
    if (pinButton) {
        const link = pinButton.closest('.nav-link');
        if (!link) return;
        event.preventDefault();
        event.stopPropagation();
        const label = link.querySelector('.item-label')?.textContent.trim() || '';
        const icon = link.querySelector('i')?.className.replace(/^.*\b(bi-\S+).*$/, '$1') || '';
        togglePin(pinButton, link.dataset.itemId, label, icon, link.href);
        return;
    }

    const unpinButton = target.closest('[data-unpin-id]');
    if (unpinButton) {
        event.preventDefault();
        event.stopPropagation();
        unpin(unpinButton.dataset.unpinId);
    }
}, true);

document.getElementById('darkModeToggle')?.addEventListener('click', () => {
    if (typeof toggleDarkMode === 'function') toggleDarkMode();
});
