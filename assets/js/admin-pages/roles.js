
/* ============================================================
   ROLES v3 SCRIPT
   ============================================================ */

function rlToast(msg, type = '') {
    const t = document.getElementById('rlToast');
    t.className = 'rl-toast show ' + type;
    t.innerHTML = msg;
    clearTimeout(t._t);
    t._t = setTimeout(() => t.classList.remove('show'), 2600);
}

function openRoleModal() {
    document.getElementById('roleAction').value = 'create_role';
    document.getElementById('roleId').value = '0';
    document.getElementById('roleName').value = '';
    document.getElementById('roleDisplayName').value = '';
    document.getElementById('roleDescription').value = '';
    document.getElementById('roleLevel').value = '10';
    const activeCb = document.getElementById('roleIsActive');
    if (activeCb) activeCb.checked = true;

    document.getElementById('roleModalTitle').textContent = 'Add New Role';
    document.getElementById('roleSubmitText').textContent = 'Create Role';

    document.getElementById('roleModal').classList.add('show');
    document.body.style.overflow = 'hidden';
    setTimeout(() => document.getElementById('roleName').focus(), 300);
}

function editRole(data) {
    document.getElementById('roleAction').value = 'update_role';
    document.getElementById('roleId').value = data.id;
    document.getElementById('roleName').value = data.name || '';
    document.getElementById('roleDisplayName').value = data.display_name || '';
    document.getElementById('roleDescription').value = data.description || '';
    document.getElementById('roleLevel').value = data.level || 0;
    const activeCb = document.getElementById('roleIsActive');
    if (activeCb) activeCb.checked = data.is_active;

    document.getElementById('roleModalTitle').textContent = 'Edit Role';
    document.getElementById('roleSubmitText').textContent = 'Update Role';

    document.getElementById('roleModal').classList.add('show');
    document.body.style.overflow = 'hidden';
    setTimeout(() => document.getElementById('roleName').focus(), 300);
}

function closeRoleModal() {
    document.getElementById('roleModal').classList.remove('show');
    document.body.style.overflow = '';
}

function deleteRole(id, name) {
    if (!confirm(`Delete role "${name}"?\n\nThis action cannot be undone.`)) return;
    document.getElementById('deleteRoleId').value = id;
    document.getElementById('deleteRoleForm').submit();
}

document.getElementById('roleModal')?.addEventListener('click', function(e) {
    if (e.target === this) closeRoleModal();
});

document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') closeRoleModal();
});
