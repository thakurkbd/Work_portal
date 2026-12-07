
function updateSelection() {
    const sel = document.querySelectorAll('.cm-row-check:checked');
    const count = sel.length;
    const bar = document.getElementById('bulkBar');
    sel.forEach(c => c.closest('.cm-item').classList.add('selected'));
    document.querySelectorAll('.cm-row-check:not(:checked)').forEach(c => c.closest('.cm-item').classList.remove('selected'));
    if (count > 0) {
        bar.classList.add('show');
        document.getElementById('bulkCount').textContent = count + ' selected';
    } else {
        bar.classList.remove('show');
    }
}
function clearSelection() {
    document.querySelectorAll('.cm-row-check').forEach(c => c.checked = false);
    document.querySelectorAll('.cm-item').forEach(el => el.classList.remove('selected'));
    document.getElementById('bulkBar').classList.remove('show');
}
function bulkAction(a) {
    const ids = Array.from(document.querySelectorAll('.cm-row-check:checked')).map(c => c.value);
    if (!ids.length) return;
    if (a === 'delete' && !confirm(`Delete ${ids.length} message(s)? This cannot be undone.`)) return;
    document.getElementById('bulkActionInput').value = a;
    document.getElementById('bulkIds').value = ids.join(',');
    document.getElementById('bulkForm').submit();
}
function doAction(a, id) {
    document.getElementById('actionName').value = a;
    document.getElementById('actionId').value = id;
    document.getElementById('actionForm').submit();
}
let deleteMsgId = null;
function confirmDelete(id, name) {
    deleteMsgId = id;
    document.getElementById('deleteMsg').innerHTML = 'Are you sure you want to delete message from <strong>"' + name + '"</strong>?';
    document.getElementById('deleteModal').style.display = 'flex';
}
function closeDeleteModal() { document.getElementById('deleteModal').style.display = 'none'; deleteMsgId = null; }
function executeDelete() {
    if (!deleteMsgId) return;
    document.getElementById('actionName').value = 'delete';
    document.getElementById('actionId').value = deleteMsgId;
    document.getElementById('actionForm').submit();
}
document.getElementById('deleteModal')?.addEventListener('click', function(e) { if (e.target === this) closeDeleteModal(); });
document.addEventListener('keydown', e => { if (e.key === 'Escape') closeDeleteModal(); });
updateSelection();
