/* ============================================================
   HEADER LOGIC
   ============================================================ */
function toggleMobileMenu() {
    const menu = document.getElementById('mobileMenu');
    const icon = document.getElementById('mobileMenuIcon');
    if (!menu || !icon) return;
    menu.classList.toggle('show');
    icon.className = menu.classList.contains('show') ? 'bi bi-x-lg' : 'bi bi-list';
}

/* ---------- User Menu Dropdown ---------- */
function toggleUserMenu(e) {
    if (e) e.stopPropagation();
    const wrap = document.getElementById('userMenuWrap');
    if (wrap) wrap.classList.toggle('open');
}

// Close mobile menu on outside click
document.addEventListener('click', function(e) {
    const menu = document.getElementById('mobileMenu');
    const btn  = document.querySelector('.mobile-menu-btn');
    if (menu && btn && !menu.contains(e.target) && !btn.contains(e.target)) {
        menu.classList.remove('show');
        const icon = document.getElementById('mobileMenuIcon');
        if (icon) icon.className = 'bi bi-list';
    }

    // Close user menu on outside click
    const userWrap = document.getElementById('userMenuWrap');
    if (userWrap && !userWrap.contains(e.target)) {
        userWrap.classList.remove('open');
    }
});

document.querySelector('.mobile-menu-btn')?.addEventListener('click', toggleMobileMenu);
document.getElementById('userMenuBtn')?.addEventListener('click', toggleUserMenu);
document.querySelectorAll('[data-confirm-logout]').forEach(link => {
    link.addEventListener('click', event => {
        if (!window.confirm('Logout?')) event.preventDefault();
    });
});

// Close on Escape
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        const menu = document.getElementById('mobileMenu');
        if (menu) {
            menu.classList.remove('show');
            const icon = document.getElementById('mobileMenuIcon');
            if (icon) icon.className = 'bi bi-list';
        }
        document.getElementById('userMenuWrap')?.classList.remove('open');
    }
});

// Header scroll shadow
window.addEventListener('scroll', function() {
    const header = document.getElementById('publicHeader');
    if (header) header.classList.toggle('scrolled', window.scrollY > 10);
});