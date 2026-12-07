
function updateSelection() {
    const sel = document.querySelectorAll('.fq-row-check:checked');
    const count = sel.length;
    const bar = document.getElementById('bulkBar');
    if (count > 0) {
        bar.classList.add('show');
        document.getElementById('bulkCount').textContent = count + ' selected';
    } else {
        bar.classList.remove('show');
    }
}
function clearSelection() {
    document.querySelectorAll('.fq-row-check').forEach(c => c.checked = false);
    document.getElementById('bulkBar').classList.remove('show');
}
function bulkAction(a) {
    const ids = Array.from(document.querySelectorAll('.fq-row-check:checked')).map(c => c.value);
    if (!ids.length) return;
    if (a === 'delete' && !confirm(`Delete ${ids.length} FAQ(s)?`)) return;
    document.getElementById('bulkActionInput').value = a;
    document.getElementById('bulkIds').value = ids.join(',');
    document.getElementById('bulkForm').submit();
}
function doAction(a, id) {
    document.getElementById('actionName').value = a;
    document.getElementById('actionId').value = id;
    document.getElementById('actionForm').submit();
}
let deleteFaqId = null;
function confirmDelete(id, q) {
    deleteFaqId = id;
    document.getElementById('deleteMsg').innerHTML = 'Are you sure you want to delete: <strong>"' + q + '..."</strong>?';
    document.getElementById('deleteModal').style.display = 'flex';
}
function closeDeleteModal() { document.getElementById('deleteModal').style.display = 'none'; deleteFaqId = null; }
function executeDelete() {
    if (!deleteFaqId) return;
    document.getElementById('actionName').value = 'delete';
    document.getElementById('actionId').value = deleteFaqId;
    document.getElementById('actionForm').submit();
}
document.getElementById('deleteModal')?.addEventListener('click', function(e) { if (e.target === this) closeDeleteModal(); });
document.addEventListener('keydown', e => { if (e.key === 'Escape') closeDeleteModal(); });
updateSelection();
