
function openAction(id, type, name) {
    document.getElementById('actionId').value = id;
    document.getElementById('actionType').value = type;

    const isApprove = type === 'approve';
    document.getElementById('actionTitle').textContent = isApprove ? '✅ Approve Request' : '❌ Reject Request';
    document.getElementById('actionSub').innerHTML = isApprove
        ? 'Approve attendance correction for <strong>' + name + '</strong>? Approved hone par attendance auto-update hogi.'
        : 'Reject request from <strong>' + name + '</strong>? Employee ko notification jayega.';

    const btn = document.getElementById('actionSubmitBtn');
    btn.className = 'ar-btn ' + (isApprove ? 'approve' : 'reject');
    btn.innerHTML = isApprove ? '<i class="bi bi-check-lg"></i> Confirm Approve' : '<i class="bi bi-x-lg"></i> Confirm Reject';

    document.getElementById('actionModal').classList.add('show');
    document.body.style.overflow = 'hidden';
}

function closeAction() {
    document.getElementById('actionModal').classList.remove('show');
    document.body.style.overflow = '';
}

document.getElementById('actionModal')?.addEventListener('click', function(e) {
    if (e.target === this) closeAction();
});

document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') closeAction();
});
