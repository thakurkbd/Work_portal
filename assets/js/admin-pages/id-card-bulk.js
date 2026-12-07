
function selectAll() { document.querySelectorAll('input[name="user_ids[]"]').forEach(cb => cb.checked = true); }
function deselectAll() { document.querySelectorAll('input[name="user_ids[]"]').forEach(cb => cb.checked = false); }
