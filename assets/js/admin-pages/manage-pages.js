
function togglePage(id) {
    document.getElementById('toggleId').value = id;
    document.getElementById('toggleForm').submit();
}
function deletePage(id, title) {
    if (confirm('Delete page "' + title + '"? This cannot be undone.')) {
        document.getElementById('deleteId').value = id;
        document.getElementById('deleteForm').submit();
    }
}
