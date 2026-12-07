
function toggleAll(cb) {
    document.querySelectorAll('.row-check').forEach(c => {
        c.checked = cb.checked;
        c.closest('tr').classList.toggle('selected', cb.checked);
    });
    updateSelection();
}
function updateSelection() {
    const sel = document.querySelectorAll('.row-check:checked');
    const count = sel.length;
    const bar = document.getElementById('bulkBar');
    sel.forEach(c => c.closest('tr').classList.add('selected'));
    document.querySelectorAll('.row-check:not(:checked)').forEach(c => c.closest('tr').classList.remove('selected'));
    if (count > 0) {
        bar.classList.add('show');
        document.getElementById('bulkCount').textContent = count + ' selected';
    } else {
        bar.classList.remove('show');
    }
    const sa = document.getElementById('selectAll');
    if (sa) {
        const total = document.querySelectorAll('.row-check').length;
        sa.checked = count === total && total > 0;
        sa.indeterminate = count > 0 && count < total;
    }
}
function clearSelection() {
    document.querySelectorAll('.row-check').forEach(c => c.checked = false);
    document.querySelectorAll('.mb-table tbody tr').forEach(tr => tr.classList.remove('selected'));
    const sa = document.getElementById('selectAll');
    if (sa) { sa.checked = false; sa.indeterminate = false; }
    document.getElementById('bulkBar').classList.remove('show');
}
function bulkAction(a) {
    const ids = Array.from(document.querySelectorAll('.row-check:checked')).map(c => c.value);
    if (!ids.length) return;
    if (a === 'delete' && !confirm(`Delete ${ids.length} post(s)? This cannot be undone.`)) return;
    document.getElementById('bulkActionInput').value = a;
    document.getElementById('bulkIds').value = ids.join(',');
    document.getElementById('bulkForm').submit();
}
function doAction(a, id) {
    if (a === 'duplicate_post' && !confirm('Create a copy of this post?')) return;
    document.getElementById('actionName').value = a;
    document.getElementById('actionId').value = id;
    document.getElementById('actionForm').submit();
}
let deletePostId = null;
function confirmDelete(id, title) {
    deletePostId = id;
    document.getElementById('deleteMsg').innerHTML = 'Are you sure you want to delete <strong>"' + title + '"</strong>?';
    document.getElementById('deleteModal').classList.add('show');
}
function closeDeleteModal() {
    document.getElementById('deleteModal').classList.remove('show');
    deletePostId = null;
}
function executeDelete() {
    if (!deletePostId) return;
    document.getElementById('actionName').value = 'delete_post';
    document.getElementById('actionId').value = deletePostId;
    document.getElementById('actionForm').submit();
}
document.getElementById('deleteModal')?.addEventListener('click', function(e) {
    if (e.target === this) closeDeleteModal();
});
document.addEventListener('keydown', e => { if (e.key === 'Escape') closeDeleteModal(); });
document.querySelector('.mb-search input')?.addEventListener('keydown', function(e) {
    if (e.key === 'Enter') this.form.submit();
});
updateSelection();
