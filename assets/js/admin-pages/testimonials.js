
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
    if (count > 0) { bar.classList.add('show'); document.getElementById('bulkCount').textContent = count + ' selected'; }
    else bar.classList.remove('show');
    const sa = document.getElementById('selectAll');
    if (sa) { const total = document.querySelectorAll('.row-check').length; sa.checked = count === total && total > 0; sa.indeterminate = count > 0 && count < total; }
}
function clearSelection() {
    document.querySelectorAll('.row-check').forEach(c => c.checked = false);
    document.querySelectorAll('.tm-table tbody tr').forEach(tr => tr.classList.remove('selected'));
    const sa = document.getElementById('selectAll'); if (sa) { sa.checked = false; sa.indeterminate = false; }
    document.getElementById('bulkBar')?.classList.remove('show');
}
function bulkAction(a) {
    const ids = Array.from(document.querySelectorAll('.row-check:checked')).map(c => c.value);
    if (!ids.length) return;
    if (a === 'delete' && !confirm(`Delete ${ids.length} testimonial(s)?`)) return;
    document.getElementById('bulkActionInput').value = a;
    document.getElementById('bulkIds').value = ids.join(',');
    document.getElementById('bulkForm').submit();
}
function doAction(a, id) {
    document.getElementById('actionName').value = a;
    document.getElementById('actionId').value = id;
    document.getElementById('actionForm').submit();
}
let deleteTestiId = null;
function confirmDelete(id, name) {
    deleteTestiId = id;
    document.getElementById('deleteMsg').innerHTML = 'Are you sure you want to delete testimonial from <strong>"' + name + '"</strong>?';
    document.getElementById('deleteModal').style.display = 'flex';
}
function closeDeleteModal() { document.getElementById('deleteModal').style.display = 'none'; deleteTestiId = null; }
function executeDelete() {
    if (!deleteTestiId) return;
    document.getElementById('actionName').value = 'delete';
    document.getElementById('actionId').value = deleteTestiId;
    document.getElementById('actionForm').submit();
}
document.getElementById('deleteModal')?.addEventListener('click', function(e) { if (e.target === this) closeDeleteModal(); });
document.addEventListener('keydown', e => { if (e.key === 'Escape') closeDeleteModal(); });
updateSelection();
