
/* ============================================================
   LEAVE APPROVALS v3 SCRIPT
   ============================================================ */

let currentRejectId = null;
let currentRejectBulk = false;

function laToast(msg, type = '') {
    const t = document.getElementById('laToast');
    t.className = 'la-toast show ' + type;
    t.innerHTML = msg;
    clearTimeout(t._t);
    t._t = setTimeout(() => t.classList.remove('show'), 2600);
}

/* ---------- Search debounce ---------- */
(function() {
    const input = document.getElementById('laSearch');
    const form = document.getElementById('filterForm');
    if (!input || !form) return;
    let t;
    input.addEventListener('input', function() {
        clearTimeout(t);
        t = setTimeout(() => form.submit(), 600);
    });
})();

/* ---------- Single approve/reject ---------- */
function approveOne(id) {
    if (!confirm('Approve this leave request?')) return;
    const form = document.getElementById('singleForm');
    document.getElementById('singleFormId').value = id;
    document.getElementById('singleFormAction').value = 'approve';
    document.getElementById('singleFormReason').value = '';
    form.submit();
}

function rejectOne(id) {
    currentRejectId = id;
    currentRejectBulk = false;
    document.getElementById('rejectReason').value = '';
    document.getElementById('reasonCount').textContent = '0';
    document.getElementById('rejectModal').classList.add('show');
    setTimeout(() => document.getElementById('rejectReason').focus(), 300);
}

function closeReject() {
    document.getElementById('rejectModal').classList.remove('show');
    currentRejectId = null;
    currentRejectBulk = false;
}

function submitReject() {
    const reason = document.getElementById('rejectReason').value.trim();
    if (!reason) {
        laToast('❌ Please enter a rejection reason', 'error');
        document.getElementById('rejectReason').focus();
        return;
    }

    if (currentRejectBulk) {
        // Bulk reject
        const ids = getSelected();
        if (ids.length === 0) {
            closeReject();
            return;
        }
        const form = document.getElementById('bulkForm');
        document.getElementById('bulkFormAction').value = 'reject';
        document.getElementById('bulkFormReason').value = reason;
        const container = document.getElementById('bulkFormIds');
        container.innerHTML = '';
        ids.forEach(id => {
            const inp = document.createElement('input');
            inp.type = 'hidden';
            inp.name = 'ids[]';
            inp.value = id;
            container.appendChild(inp);
        });
        closeReject();
        form.submit();
    } else if (currentRejectId) {
        // Single reject
        const form = document.getElementById('singleForm');
        document.getElementById('singleFormId').value = currentRejectId;
        document.getElementById('singleFormAction').value = 'reject';
        document.getElementById('singleFormReason').value = reason;
        closeReject();
        form.submit();
    }
}

/* Reason char count */
document.getElementById('rejectReason')?.addEventListener('input', function() {
    document.getElementById('reasonCount').textContent = this.value.length;
});

/* ---------- Bulk actions ---------- */
function getSelected() {
    return Array.from(document.querySelectorAll('.row-check:checked')).map(cb => cb.value);
}

function updateBulkBar() {
    const bar = document.getElementById('bulkBar');
    const cnt = document.getElementById('bulkCount');
    if (!bar || !cnt) return;
    const n = getSelected().length;
    cnt.textContent = n;
    bar.classList.toggle('show', n > 0);

    const selAll = document.getElementById('selectAllChk');
    if (selAll) {
        const total = document.querySelectorAll('.row-check').length;
        selAll.checked = n === total && total > 0;
        selAll.indeterminate = n > 0 && n < total;
    }
}

function toggleAll(master) {
    document.querySelectorAll('.row-check').forEach(cb => cb.checked = master.checked);
    updateBulkBar();
}

function toggleSelectAll() {
    const boxes = document.querySelectorAll('.row-check');
    const allChecked = Array.from(boxes).every(cb => cb.checked);
    boxes.forEach(cb => cb.checked = !allChecked);
    updateBulkBar();
}

function clearSelection() {
    document.querySelectorAll('.row-check').forEach(cb => cb.checked = false);
    const selAll = document.getElementById('selectAllChk');
    if (selAll) selAll.checked = false;
    updateBulkBar();
}

function bulkApprove() {
    const ids = getSelected();
    if (ids.length === 0) return;
    if (!confirm(`Approve ${ids.length} leave request(s)?`)) return;

    const form = document.getElementById('bulkForm');
    document.getElementById('bulkFormAction').value = 'approve';
    document.getElementById('bulkFormReason').value = '';
    const container = document.getElementById('bulkFormIds');
    container.innerHTML = '';
    ids.forEach(id => {
        const inp = document.createElement('input');
        inp.type = 'hidden';
        inp.name = 'ids[]';
        inp.value = id;
        container.appendChild(inp);
    });
    form.submit();
}

function bulkReject() {
    const ids = getSelected();
    if (ids.length === 0) return;
    currentRejectBulk = true;
    currentRejectId = null;
    document.getElementById('rejectReason').value = '';
    document.getElementById('reasonCount').textContent = '0';
    document.getElementById('rejectModal').classList.add('show');
    setTimeout(() => document.getElementById('rejectReason').focus(), 300);
}

/* ---------- Detail modal ---------- */
function showDetail(r) {
    const body = document.getElementById('detailBody');
    const actions = document.getElementById('detailActions');
    const color = r.color || '#2563EB';
    const days = parseFloat(r.total_days || 1);

    function fmt(d) {
        try { return new Date(d + 'T12:00:00').toLocaleDateString('en-GB', { weekday:'short', day:'2-digit', month:'short', year:'numeric' }); }
        catch { return d; }
    }
    function esc(s) {
        if (s == null) return '';
        return String(s).replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
    }

    body.innerHTML = `
        <div style="display:flex;align-items:center;gap:14px;padding:14px;background:#f8fafc;border-radius:12px;margin-bottom:16px;">
            <img src="${esc(r.avatar ? '/work-portal/uploads/avatars/' + r.avatar : 'https://ui-avatars.com/api/?name=' + encodeURIComponent(r.employee_name || 'U') + '&size=80')}"
                 style="width:54px;height:54px;border-radius:50%;object-fit:cover;border:2px solid #fff;">
            <div style="flex:1;min-width:0;">
                <div style="font-size:15px;font-weight:800;color:#1e293b;">${esc(r.employee_name)}</div>
                <div style="font-size:12px;color:#94a3b8;margin-top:2px;">
                    ${esc(r.employee_code || '')} ${r.dept_name ? '• ' + esc(r.dept_name) : ''}
                </div>
            </div>
            <span class="la-badge status ${esc(r.status)}">${esc(r.status)}</span>
        </div>

        <div class="la-modal-field">
            <div class="la-modal-lbl">Leave Type</div>
            <div class="la-modal-val">
                <span class="la-badge type" style="background:${esc(color)}20;color:${esc(color)};">
                    ${esc(r.leave_name || 'Leave')}
                </span>
            </div>
        </div>

        <div class="la-modal-field">
            <div class="la-modal-lbl">From</div>
            <div class="la-modal-val">${fmt(r.from_date)}</div>
        </div>

        <div class="la-modal-field">
            <div class="la-modal-lbl">To</div>
            <div class="la-modal-val">${fmt(r.to_date)}</div>
        </div>

        <div class="la-modal-field">
            <div class="la-modal-lbl">Total Days</div>
            <div class="la-modal-val"><strong>${days} day${days !== 1 ? 's' : ''}</strong></div>
        </div>

        <div class="la-modal-field">
            <div class="la-modal-lbl">Reason</div>
            <div class="la-modal-val" style="font-weight:500;line-height:1.5;">${esc(r.reason || '—')}</div>
        </div>

        ${r.rejection_reason ? `
        <div class="la-modal-field" style="background:#fee2e2;padding:10px 14px;border-radius:10px;margin-top:10px;">
            <div class="la-modal-lbl" style="color:#991b1b;">Rejection</div>
            <div class="la-modal-val" style="color:#991b1b;font-weight:600;">${esc(r.rejection_reason)}</div>
        </div>` : ''}

        ${r.approver_name ? `
        <div class="la-modal-field">
            <div class="la-modal-lbl">Handled By</div>
            <div class="la-modal-val">${esc(r.approver_name)}</div>
        </div>` : ''}
    `;

    // Actions
    let actionsHtml = '<button type="button" class="la-modal-btn ghost" onclick="closeDetail()">Close</button>';
    if (r.status === 'pending') {
        actionsHtml = `
            <button type="button" class="la-modal-btn ghost" onclick="closeDetail()">Close</button>
            <button type="button" class="la-modal-btn danger" onclick="closeDetail();rejectOne(${r.id});">
                <i class="bi bi-x-lg"></i> Reject
            </button>
            <button type="button" class="la-modal-btn success" onclick="closeDetail();approveOne(${r.id});">
                <i class="bi bi-check-lg"></i> Approve
            </button>
        `;
    }
    actions.innerHTML = actionsHtml;

    document.getElementById('detailModal').classList.add('show');
}

function closeDetail() {
    document.getElementById('detailModal').classList.remove('show');
}

/* Modal overlay click close */
document.getElementById('detailModal')?.addEventListener('click', function(e) {
    if (e.target === this) closeDetail();
});
document.getElementById('rejectModal')?.addEventListener('click', function(e) {
    if (e.target === this) closeReject();
});

/* Keyboard */
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        closeDetail();
        closeReject();
    }
});

/* Attach row-check listeners */
document.querySelectorAll('.row-check').forEach(cb => {
    cb.addEventListener('change', updateBulkBar);
});
