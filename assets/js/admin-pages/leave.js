
function lvToast(msg, type = '') {
    const t = document.getElementById('lvToast');
    t.className = 'lv-toast show ' + type;
    t.innerHTML = msg;
    clearTimeout(t._t);
    t._t = setTimeout(() => t.classList.remove('show'), 2600);
}

function confirmCancel(id) {
    document.getElementById('cancelLeaveId').value = id;
    document.getElementById('cancelModal').classList.add('show');
}

function closeCancel() {
    document.getElementById('cancelModal').classList.remove('show');
}

document.getElementById('cancelModal')?.addEventListener('click', function(e) {
    if (e.target === this) closeCancel();
});

document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') closeCancel();
});
