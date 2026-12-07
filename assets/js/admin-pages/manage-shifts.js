
function updateUserCount() {
    const count = document.querySelectorAll('#userPickList input[type=checkbox]:checked').length;
    document.getElementById('selectedCount').textContent = count + ' selected';
    document.querySelectorAll('#userPickList .user-pick-item').forEach(item => {
        const cb = item.querySelector('input[type=checkbox]');
        item.classList.toggle('selected', cb.checked);
    });
}

function selectAllUsers(state) {
    document.querySelectorAll('#userPickList input[type=checkbox]').forEach(cb => {
        const item = cb.closest('.user-pick-item');
        if (item.style.display !== 'none') cb.checked = state;
    });
    updateUserCount();
}

// Search filter
document.getElementById('userSearch')?.addEventListener('input', function() {
    const q = this.value.toLowerCase().trim();
    document.querySelectorAll('#userPickList .user-pick-item').forEach(item => {
        const match = !q || (item.dataset.search || '').includes(q);
        item.style.display = match ? '' : 'none';
    });
});

// Click on item toggles checkbox
document.querySelectorAll('.user-pick-item').forEach(item => {
    item.addEventListener('click', (e) => {
        if (e.target.tagName !== 'INPUT') {
            const cb = item.querySelector('input[type=checkbox]');
            cb.checked = !cb.checked;
            updateUserCount();
        }
    });
});

// Init
updateUserCount();
