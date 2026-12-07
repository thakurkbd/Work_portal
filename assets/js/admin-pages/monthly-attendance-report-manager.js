const pageRoot = document.querySelector('.mar-page');
const pageConfig = pageRoot?.dataset || {};
const CSRF = pageConfig.csrf || '';
const CSRF_NAME = pageConfig.csrfName || 'csrf_token';
const EMP_DETAIL = JSON.parse(pageConfig.employeeDetails || '{}');
const analyticsData = JSON.parse(pageConfig.chartConfig || '{}');

let drawerUserId = null;
let drawerYear, drawerMonth;

function marToast(msg, type = 'success') {
    const wrap = document.getElementById('toastWrap');
    const t = document.createElement('div');
    t.className = 'mar-toast ' + type;
    t.innerHTML = msg;
    wrap.appendChild(t);
    setTimeout(() => { t.style.animation = 'toastIn 0.3s reverse'; setTimeout(() => t.remove(), 300); }, 2800);
}

function toggleFAB() {
    const menu = document.getElementById('fabMenu');
    const btn = document.getElementById('fabBtn');
    menu.classList.toggle('show');
    btn.classList.toggle('open');
}

(function() {
    const input = document.getElementById('marSearch');
    if (!input) return;
    let t;
    input.addEventListener('input', function() {
        clearTimeout(t);
        t = setTimeout(() => input.form.submit(), 700);
    });
})();

function setViewMode(mode) {
    const url = new URL(window.location);
    url.searchParams.set('view', mode);
    window.location.href = url.toString();
}
function toggleFullscreen() {
    const w = document.getElementById('gridWrap');
    if (w) w.classList.toggle('fullscreen');
}
window.addEventListener('scroll', () => {
    const t = document.getElementById('stickyToolbar');
    if (t) t.classList.toggle('scrolled', window.scrollY > 100);
});

/* EDIT MODAL */
function openEditModal(cell) {
    document.getElementById('editUserId').value = cell.dataset.userId;
    document.getElementById('editDate').value = cell.dataset.date;
    document.getElementById('editAvatar').src = cell.dataset.avatar;
    document.getElementById('editName').textContent = cell.dataset.name;
    document.getElementById('editRole').textContent = cell.dataset.designation || '—';
    document.getElementById('editNote').value = cell.dataset.note || '';
    const dateObj = new Date(cell.dataset.date + 'T12:00:00');
    document.getElementById('editSub').textContent = dateObj.toLocaleDateString('en-GB', { weekday:'long', day:'2-digit', month:'long', year:'numeric' });
    document.querySelectorAll('#editForm input[name=status]').forEach(r => r.checked = false);
    if (cell.dataset.status) {
        const radio = document.getElementById('est_' + cell.dataset.status);
        if (radio) radio.checked = true;
    }
    document.getElementById('editModal').classList.add('show');
    document.body.style.overflow = 'hidden';
}
function closeEditModal() {
    document.getElementById('editModal').classList.remove('show');
    document.body.style.overflow = '';
}
document.getElementById('editModal')?.addEventListener('click', function(e) { if (e.target === this) closeEditModal(); });

/* BULK */
const bulkBar = document.getElementById('bulkBar');
const bulkCount = document.getElementById('bulkCount');
function getSelected() { return Array.from(document.querySelectorAll('.row-check:checked')).map(cb => cb.value); }
function updateBulkBar() {
    const selected = getSelected();
    if (!bulkBar || !bulkCount) return;
    bulkCount.textContent = selected.length;
    bulkBar.classList.toggle('show', selected.length > 0);
}
function toggleAllFromTop(master) {
    document.querySelectorAll('.row-check').forEach(cb => cb.checked = master.checked);
    updateBulkBar();
}
function clearSelection() {
    document.querySelectorAll('.row-check').forEach(cb => cb.checked = false);
    const sel = document.getElementById('selectAllTop');
    if (sel) sel.checked = false;
    updateBulkBar();
}
document.querySelectorAll('.row-check').forEach(cb => cb.addEventListener('change', updateBulkBar));

function openQuickBulkMark() {
    const selected = getSelected();
    if (!selected.length) { marToast('❌ Select employees first', 'error'); return; }
    const status = prompt('Mark as (present/absent/leave/wfh/half_day):', 'present');
    if (!status) return;
    const date = prompt('For date (YYYY-MM-DD):', new Date().toISOString().slice(0, 10));
    if (!date) return;
    if (!confirm(`Mark ${selected.length} employee(s) as "${status}" on ${date}?`)) return;
    document.getElementById('bulkFormDate').value = date;
    document.getElementById('bulkFormStatus').value = status;
    const container = document.getElementById('bulkFormUsers');
    container.innerHTML = '';
    selected.forEach(uid => {
        const inp = document.createElement('input'); inp.type = 'hidden'; inp.name = 'user_ids[]'; inp.value = uid; container.appendChild(inp);
    });
    document.getElementById('bulkForm').submit();
}

function openBulkAdvancedModal() {
    const selected = getSelected();
    if (!selected.length) { marToast('❌ Select employees first', 'error'); return; }
    document.getElementById('bulkAdvCount').textContent = selected.length;
    document.getElementById('bulkAdvancedModal').classList.add('show');
    document.body.style.overflow = 'hidden';
}
function closeBulkAdvancedModal() {
    document.getElementById('bulkAdvancedModal').classList.remove('show');
    document.body.style.overflow = '';
}
document.getElementById('bulkAdvancedModal')?.addEventListener('click', function(e) { if (e.target === this) closeBulkAdvancedModal(); });
function submitBulkAdvanced() {
    const selected = getSelected();
    if (!selected.length) { marToast('❌ No employees', 'error'); return; }
    const from = document.getElementById('bulkAdvFrom').value;
    const to = document.getElementById('bulkAdvTo').value;
    const status = document.getElementById('bulkAdvStatus').value;
    if (!from || !to) { marToast('❌ Select dates', 'error'); return; }
    if (!confirm(`Apply "${status}" to ${selected.length} employee(s) from ${from} to ${to}?`)) return;
    document.getElementById('bulkAdvFormFrom').value = from;
    document.getElementById('bulkAdvFormTo').value = to;
    document.getElementById('bulkAdvFormStatus').value = status;
    document.getElementById('bulkAdvFormSkipWeekends').value = document.getElementById('bulkAdvSkipWeekends').checked ? '1' : '0';
    document.getElementById('bulkAdvFormSkipHolidays').value = document.getElementById('bulkAdvSkipHolidays').checked ? '1' : '0';
    document.getElementById('bulkAdvFormSkipExisting').value = document.getElementById('bulkAdvSkipExisting').checked ? '1' : '0';
    document.getElementById('bulkAdvFormNote').value = document.getElementById('bulkAdvNote').value;
    const container = document.getElementById('bulkAdvFormUsers');
    container.innerHTML = '';
    selected.forEach(uid => {
        const inp = document.createElement('input'); inp.type = 'hidden'; inp.name = 'user_ids[]'; inp.value = uid; container.appendChild(inp);
    });
    document.getElementById('bulkAdvForm').submit();
}

function openCopyFromModal() {
    const selected = getSelected();
    if (!selected.length) { marToast('❌ Select employees first', 'error'); return; }
    document.getElementById('copyFromCount').textContent = selected.length;
    document.getElementById('copyFromModal').classList.add('show');
    document.body.style.overflow = 'hidden';
}
function closeCopyFromModal() {
    document.getElementById('copyFromModal').classList.remove('show');
    document.body.style.overflow = '';
}
document.getElementById('copyFromModal')?.addEventListener('click', function(e) { if (e.target === this) closeCopyFromModal(); });
function submitCopyFrom() {
    const selected = getSelected();
    if (!selected.length) { marToast('❌ No employees', 'error'); return; }
    const src = document.getElementById('copyFromSource').value;
    const tFrom = document.getElementById('copyFromTargetFrom').value;
    const tTo = document.getElementById('copyFromTargetTo').value;
    if (!src || !tFrom || !tTo) { marToast('❌ Fill all dates', 'error'); return; }
    if (!confirm(`Copy from ${src} to ${tFrom}..${tTo} for ${selected.length} employees?`)) return;
    document.getElementById('copyFormSource').value = src;
    document.getElementById('copyFormFrom').value = tFrom;
    document.getElementById('copyFormTo').value = tTo;
    document.getElementById('copyFormOverwrite').value = document.getElementById('copyFromOverwrite').checked ? '1' : '0';
    const container = document.getElementById('copyFormUsers');
    container.innerHTML = '';
    selected.forEach(uid => {
        const inp = document.createElement('input'); inp.type = 'hidden'; inp.name = 'user_ids[]'; inp.value = uid; container.appendChild(inp);
    });
    document.getElementById('copyFromForm').submit();
}

function openBulkDeleteModal() {
    const selected = getSelected();
    if (!selected.length) { marToast('❌ Select employees first', 'error'); return; }
    document.getElementById('bulkDeleteCount').textContent = selected.length;
    document.getElementById('bulkDeleteModal').classList.add('show');
    document.body.style.overflow = 'hidden';
}
function closeBulkDeleteModal() {
    document.getElementById('bulkDeleteModal').classList.remove('show');
    document.body.style.overflow = '';
}
document.getElementById('bulkDeleteModal')?.addEventListener('click', function(e) { if (e.target === this) closeBulkDeleteModal(); });
function submitBulkDelete() {
    const selected = getSelected();
    if (!selected.length) { marToast('❌ No employees', 'error'); return; }
    const from = document.getElementById('bulkDelFrom').value;
    const to = document.getElementById('bulkDelTo').value;
    if (!from || !to) { marToast('❌ Select dates', 'error'); return; }
    if (!confirm(`⚠️ DELETE all records for ${selected.length} employee(s) from ${from} to ${to}?`)) return;
    document.getElementById('bulkDelFormFrom').value = from;
    document.getElementById('bulkDelFormTo').value = to;
    const container = document.getElementById('bulkDelFormUsers');
    container.innerHTML = '';
    selected.forEach(uid => {
        const inp = document.createElement('input'); inp.type = 'hidden'; inp.name = 'user_ids[]'; inp.value = uid; container.appendChild(inp);
    });
    document.getElementById('bulkDeleteForm').submit();
}

function openUndoModal() {
    document.getElementById('undoModal').classList.add('show');
    document.body.style.overflow = 'hidden';
}
function closeUndoModal() {
    document.getElementById('undoModal').classList.remove('show');
    document.body.style.overflow = '';
}
document.getElementById('undoModal')?.addEventListener('click', function(e) { if (e.target === this) closeUndoModal(); });

function openShortcutsModal() {
    document.getElementById('shortcutsModal').classList.add('show');
    document.body.style.overflow = 'hidden';
}
function closeShortcutsModal() {
    document.getElementById('shortcutsModal').classList.remove('show');
    document.body.style.overflow = '';
}
document.getElementById('shortcutsModal')?.addEventListener('click', function(e) { if (e.target === this) closeShortcutsModal(); });

function hideEmployee(userId, name) {
    const reason = prompt(`Hide "${name}" from sheet?`, 'Long leave');
    if (reason === null) return;
    document.getElementById('hideUserId').value = userId;
    document.getElementById('hideReason').value = reason || 'Manually hidden';
    document.getElementById('hideForm').submit();
}
function downloadPDF() {
    marToast('<i class="bi bi-file-earmark-pdf"></i> Preparing summary report for printing...');
    const originalTitle = document.title;
    document.title = 'Monthly_Status_Report_' + (pageConfig.rangeFileLabel || 'attendance');
    window.addEventListener('afterprint', () => { document.title = originalTitle; }, { once: true });
    setTimeout(() => window.print(), 250);
}

/* DRAWER */
function openDrawer(userId) {
    const d = EMP_DETAIL[userId];
    if (!d) return;
    drawerUserId = userId;
    const today = new Date();
    drawerYear = today.getFullYear();
    drawerMonth = today.getMonth() + 1;

    document.getElementById('drawerEditProfileBtn').href = 'employee-edit.php?id=' + userId;
    document.getElementById('drawerViewProfileBtn').href = 'employee-profile.php?id=' + userId;
    document.getElementById('drawerAvatar').src = d.avatar;
    document.getElementById('drawerName').textContent = d.name;
    document.getElementById('drawerMeta').textContent = [d.code, d.designation, d.location].filter(Boolean).join(' • ');

    const c = { present:0, absent:0, leave:0, wfh:0, half:0 };
    (d.days || []).forEach(x => {
        if (['P','OD'].includes(x.code)) c.present++;
        else if (x.code === 'AA') c.absent++;
        else if (['CL','PL','EL','MT'].includes(x.code)) c.leave++;
        else if (x.code === 'WFH') c.wfh++;
        else if (x.code === 'HD') c.half++;
    });
    const total = c.present + c.absent + c.leave + c.wfh + c.half;
    const rate = total > 0 ? Math.round(((c.present + c.wfh + c.half*0.5) / total) * 100) : 0;
    document.getElementById('drawerStats').innerHTML = `
        <div class="mar-drawer-stat"><div class="mar-drawer-stat-val" style="color:#10b981;">${c.present}</div><div class="mar-drawer-stat-lbl">Present</div></div>
        <div class="mar-drawer-stat"><div class="mar-drawer-stat-val" style="color:#ef4444;">${c.absent}</div><div class="mar-drawer-stat-lbl">Absent</div></div>
        <div class="mar-drawer-stat"><div class="mar-drawer-stat-val" style="color:#a855f7;">${c.leave}</div><div class="mar-drawer-stat-lbl">Leave</div></div>
        <div class="mar-drawer-stat"><div class="mar-drawer-stat-val" style="color:#0ea5e9;">${c.wfh}</div><div class="mar-drawer-stat-lbl">WFH</div></div>
        <div class="mar-drawer-stat"><div class="mar-drawer-stat-val" style="color:#f59e0b;">${rate}%</div><div class="mar-drawer-stat-lbl">Rate</div></div>
        <div class="mar-drawer-stat"><div class="mar-drawer-stat-val" style="color:#4f46e5;">${d.streak || 0}</div><div class="mar-drawer-stat-lbl">Streak</div></div>
    `;
    renderDrawerHeatmap();
    renderDrawerTimeline();
    switchDrawerTab('overview');
    document.getElementById('drawerOverlay').classList.add('show');
    document.getElementById('empDrawer').classList.add('show');
    document.body.style.overflow = 'hidden';
}
function closeDrawer() {
    document.getElementById('drawerOverlay').classList.remove('show');
    document.getElementById('empDrawer').classList.remove('show');
    document.body.style.overflow = '';
    drawerUserId = null;
}
function switchDrawerTab(name) {
    document.querySelectorAll('.mar-drawer-tab').forEach(t => t.classList.toggle('active', t.dataset.tab === name));
    document.querySelectorAll('.mar-drawer-pane').forEach(p => p.classList.toggle('active', p.id === 'pane-' + name));
}

function renderDrawerHeatmap() {
    if (!drawerUserId) return;
    const d = EMP_DETAIL[drawerUserId];
    if (!d) return;
    const mn = ['January','February','March','April','May','June','July','August','September','October','November','December'];
    document.getElementById('drawerMonthLabel').textContent = mn[drawerMonth - 1].substring(0, 3) + ' ' + drawerYear;
    const daysInMonth = new Date(drawerYear, drawerMonth, 0).getDate();
    const firstDow = new Date(drawerYear, drawerMonth - 1, 1).getDay();
    const firstDowMon = firstDow === 0 ? 7 : firstDow;
    const todayStr = new Date().toISOString().slice(0, 10);
    const monthDays = {};
    (d.days || []).forEach(x => {
        const dt = new Date(x.date);
        if (dt.getFullYear() === drawerYear && (dt.getMonth() + 1) === drawerMonth) monthDays[x.date] = x;
    });
    let html = ['M','T','W','T','F','S','S'].map(n => `<div class="mar-heatmap-head">${n}</div>`).join('');
    for (let i = 1; i < firstDowMon; i++) html += '<div class="mar-heatmap-cell empty"></div>';
    for (let day = 1; day <= daysInMonth; day++) {
        const dateStr = `${drawerYear}-${String(drawerMonth).padStart(2,'0')}-${String(day).padStart(2,'0')}`;
        const x = monthDays[dateStr];
        const dow = new Date(dateStr).getDay();
        let bg, fg, label, code = '';
        if (x && x.code) {
            bg = x.bg && x.bg !== 'transparent' ? x.bg : (x.weekend ? 'rgba(148,163,184,0.18)' : 'rgba(148,163,184,0.08)');
            fg = x.color || '#64748b';
            label = x.label; code = x.code || '';
        } else if (dow === 0) {
            bg = 'linear-gradient(135deg,#fee2e2,#fecaca)'; fg = '#991b1b'; label = 'Sunday (Week Off)'; code = 'SUN';
        } else if (dow === 6) {
            bg = 'linear-gradient(135deg,#fef3c7,#fde68a)'; fg = '#b45309'; label = 'Saturday (Week Off)'; code = 'SAT';
        } else {
            bg = 'rgba(148,163,184,0.04)'; fg = '#94a3b8'; label = 'No record';
        }
        const todayCls = dateStr === todayStr ? 'today' : '';
        html += `<div class="mar-heatmap-cell ${todayCls}" style="background:${bg};color:${fg};"
            title="${dateStr} • ${label}" onclick="openEditFromDrawer('${dateStr}')">
            <span class="dnum">${day}</span>${code}
        </div>`;
    }
    document.getElementById('drawerHeatmap').innerHTML = html;
}
function renderDrawerTimeline() {
    if (!drawerUserId) return;
    const d = EMP_DETAIL[drawerUserId];
    if (!d || !d.days) return;
    const recent = d.days.filter(x => x.code).slice(-15).reverse();
    if (!recent.length) {
        document.getElementById('drawerTimeline').innerHTML = '<div style="text-align:center;padding:30px;color:var(--mar-muted);">No records</div>';
        return;
    }
    document.getElementById('drawerTimeline').innerHTML = recent.map(x => {
        const dt = new Date(x.date);
        const dn = ['Sunday','Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'][dt.getDay()];
        return `<div class="mar-timeline-item" style="--tl-c:${x.color || '#4f46e5'};">
            <div class="mar-timeline-date">${x.date} • ${dn}</div>
            <div class="mar-timeline-status" style="color:${x.color || '#4f46e5'};">${x.label}</div>
            ${x.note ? `<div class="mar-timeline-note">📝 ${x.note}</div>` : ''}
        </div>`;
    }).join('');
}

function drawerPrevMonth() { drawerMonth--; if (drawerMonth < 1) { drawerMonth = 12; drawerYear--; } renderDrawerHeatmap(); }
function drawerNextMonth() { drawerMonth++; if (drawerMonth > 12) { drawerMonth = 1; drawerYear++; } renderDrawerHeatmap(); }

function openEditFromDrawer(date) {
    if (!drawerUserId) return;
    const uid = drawerUserId;
    closeDrawer();
    setTimeout(() => {
        let cell = document.querySelector(`.mar-grid tbody td[data-user-id="${uid}"][data-date="${date}"]`);
        if (!cell) {
            const emp = EMP_DETAIL[uid];
            openEditModal({ dataset: { userId: uid, date: date, name: emp.name, designation: emp.designation, avatar: emp.avatar, status: '', note: '' }});
            return;
        }
        openEditModal(cell);
    }, 380);
}
function quickMarkDrawer(status) {
    if (!drawerUserId) return;
    const today = new Date().toISOString().slice(0, 10);
    const statusLabel = status ? status.replace('_', ' ') : 'Clear';
    if (!confirm(`Mark ${EMP_DETAIL[drawerUserId].name} as "${statusLabel}" for today?`)) return;
    document.getElementById('editUserId').value = drawerUserId;
    document.getElementById('editDate').value = today;
    document.getElementById('editNote').value = '';
    document.querySelectorAll('#editForm input[name=status]').forEach(r => r.checked = false);
    if (status) {
        const r = document.getElementById('est_' + status);
        if (r) r.checked = true;
    } else {
        document.getElementById('est_clear').checked = true;
    }
    document.getElementById('editForm').submit();
}
function drawerSendEmail() {
    if (!drawerUserId) return;
    const d = EMP_DETAIL[drawerUserId];
    const email = d.email || (d.code ? d.code.toLowerCase().replace(/[^a-z0-9]/g, '.') + '@dic.local' : '');
    if (!email) { marToast('❌ Email not available', 'error'); return; }
    window.location.href = 'mailto:' + email + '?subject=' + encodeURIComponent('Regarding your attendance') + '&body=' + encodeURIComponent('Hi ' + d.name + ',\n\n');
}
function drawerCopyContact() {
    if (!drawerUserId) return;
    const d = EMP_DETAIL[drawerUserId];
    const text = `${d.name}\nCode: ${d.code}\nDesignation: ${d.designation}\nLocation: ${d.location}\nEmail: ${d.email || '—'}`;
    if (navigator.clipboard) {
        navigator.clipboard.writeText(text).then(() => marToast('📋 Copied'));
    } else {
        const ta = document.createElement('textarea');
        ta.value = text; document.body.appendChild(ta); ta.select();
        document.execCommand('copy'); document.body.removeChild(ta);
        marToast('📋 Copied');
    }
}
function drawerExportAttendance() {
    if (!drawerUserId) return;
    const d = EMP_DETAIL[drawerUserId];
    if (!d.days || d.days.length === 0) { marToast('❌ No data', 'error'); return; }
    let csv = 'Date,Day,Status,Code\n';
    d.days.forEach(x => {
        const dt = new Date(x.date);
        const dn = ['Sun','Mon','Tue','Wed','Thu','Fri','Sat'][dt.getDay()];
        csv += `"${x.date}","${dn}","${x.label}","${x.code || ''}"\n`;
    });
    const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url; a.download = `attendance_${d.code || drawerUserId}.csv`;
    document.body.appendChild(a); a.click(); document.body.removeChild(a);
    URL.revokeObjectURL(url);
    marToast('📥 Downloaded');
}
function drawerPrintProfile() {
    if (!drawerUserId) return;
    const d = EMP_DETAIL[drawerUserId];
    if (!d) return;
    const w = window.open('', '_blank', 'width=800,height=600');
    let html = `<html><head><title>${d.name}</title><link rel="stylesheet" href="/work-portal/assets/css/admin-pages/monthly_attendance-report_manage-2.css"></head><body><h2>${escapeHtml(d.name)}</h2><div class="meta">${escapeHtml(d.code)} • ${escapeHtml(d.designation)} • ${escapeHtml(d.location)}</div><table><tr><th>Date</th><th>Day</th><th>Status</th><th>Code</th></tr>`;
    (d.days || []).forEach(x => {
        const dt = new Date(x.date);
        const dn = ['Sun','Mon','Tue','Wed','Thu','Fri','Sat'][dt.getDay()];
        html += `<tr><td>${x.date}</td><td>${dn}</td><td>${escapeHtml(x.label)}</td><td>${x.code || ''}</td></tr>`;
    });
    html += `</table></body></html>`;
    w.document.write(html); w.document.close();
    setTimeout(() => w.print(), 300);
}
function drawerJumpToGrid() {
    if (!drawerUserId) return;
    const row = document.querySelector(`.mar-grid tbody tr[data-user-id="${drawerUserId}"]`);
    closeDrawer();
    if (row) {
        row.scrollIntoView({behavior:'smooth', block:'center'});
        row.style.transition = 'background 0.5s';
        row.style.background = 'rgba(79,70,229,0.15)';
        setTimeout(() => row.style.background = '', 2200);
    }
}
function escapeHtml(s) {
    return String(s || '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
}

/* KEYBOARD */
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        closePdfDesigner();
        closeEditModal(); closeDrawer(); clearSelection();
        closeBulkAdvancedModal(); closeCopyFromModal(); closeBulkDeleteModal();
        closeUndoModal(); closeShortcutsModal();
        document.getElementById('fabMenu')?.classList.remove('show');
        document.getElementById('fabBtn')?.classList.remove('open');
        return;
    }
    if (['INPUT','TEXTAREA','SELECT'].includes(e.target.tagName)) return;
    if (e.key === '?' || (e.shiftKey && e.key === '/')) { e.preventDefault(); openShortcutsModal(); return; }
    if (e.key === '/' && !e.ctrlKey && !e.metaKey) { e.preventDefault(); document.getElementById('marSearch')?.focus(); return; }
    if (e.key.toLowerCase() === 'p' && !e.ctrlKey && !e.metaKey && !document.getElementById('empDrawer').classList.contains('show')) {
        e.preventDefault(); downloadPDF(); return;
    }
    if (drawerUserId && document.getElementById('empDrawer').classList.contains('show')) {
        const map = { p:'present', a:'absent', l:'leave', w:'wfh', h:'half_day' };
        const k = e.key.toLowerCase();
        if (map[k]) { e.preventDefault(); quickMarkDrawer(map[k]); }
    }
});

/* DRAG SELECT */
(function() {
    const grid = document.getElementById('attGrid');
    if (!grid) return;
    let isDragging = false, dragStart = null;
    const dragCells = new Set();
    let kbFocus = null;

    grid.querySelectorAll('tbody td[data-user-id]').forEach(td => {
        td.addEventListener('mousedown', function(e) {
            if (e.target.tagName === 'INPUT' || e.button !== 0 || !e.shiftKey) return;
            e.preventDefault();
            isDragging = true; dragStart = td;
            dragCells.forEach(c => c.classList.remove('drag-active'));
            dragCells.clear();
            dragCells.add(td); td.classList.add('drag-active');
        });
        td.addEventListener('mouseenter', function() {
            if (!isDragging || !dragStart) return;
            dragCells.forEach(c => c.classList.remove('drag-active'));
            dragCells.clear();
            const r1 = dragStart.parentElement.rowIndex, r2 = td.parentElement.rowIndex;
            const c1 = dragStart.cellIndex, c2 = td.cellIndex;
            const rows = grid.querySelectorAll('tbody tr');
            const rMin = Math.min(r1,r2), rMax = Math.max(r1,r2);
            const cMin = Math.min(c1,c2), cMax = Math.max(c1,c2);
            for (let r = rMin; r <= rMax; r++) {
                const row = rows[r-1]; if (!row) continue;
                for (let cI = cMin; cI <= cMax; cI++) {
                    const cell = row.cells[cI];
                    if (cell && cell.dataset.userId && cell.dataset.date) { cell.classList.add('drag-active'); dragCells.add(cell); }
                }
            }
        });
        td.addEventListener('click', function() {
            if (kbFocus) kbFocus.classList.remove('kb-focus');
            kbFocus = td; td.classList.add('kb-focus');
        });
    });

    document.addEventListener('mouseup', function() {
        if (!isDragging) return;
        isDragging = false;
        if (dragCells.size > 1) marToast(`${dragCells.size} cells selected — press P/A/L/W/H`);
    });

    function applyDragMark(status) {
        const cells = Array.from(dragCells);
        if (!cells.length) return;
        if (!confirm(`Mark ${cells.length} cell(s) as "${status}"?`)) return;
        const form = document.createElement('form');
        form.method = 'POST'; form.style.display = 'none';
        form.innerHTML = `<input type="hidden" name="${CSRF_NAME}" value="${CSRF}"><input type="hidden" name="action" value="bulk_cell_mark"><input type="hidden" name="status" value="${status}">`;
        const inp = document.createElement('input');
        inp.type = 'hidden'; inp.name = 'cells';
        inp.value = JSON.stringify(cells.map(x => ({ u: x.dataset.userId, d: x.dataset.date })));
        form.appendChild(inp);
        document.body.appendChild(form);
        form.submit();
    }

    document.addEventListener('keydown', function(e) {
        if (['INPUT','TEXTAREA','SELECT'].includes(e.target.tagName)) return;
        if (dragCells.size > 0) {
            const map = { p:'present', a:'absent', l:'leave', w:'wfh', h:'half_day', o:'holiday' };
            const k = e.key.toLowerCase();
            if (map[k]) { e.preventDefault(); applyDragMark(map[k]); return; }
            if (e.key === 'Escape') {
                dragCells.forEach(c => c.classList.remove('drag-active'));
                dragCells.clear(); return;
            }
        }
        if (!kbFocus) return;
        let next = null;
        if (e.key === 'ArrowRight') next = kbFocus.nextElementSibling;
        else if (e.key === 'ArrowLeft') next = kbFocus.previousElementSibling;
        else if (e.key === 'ArrowDown') { const row = kbFocus.parentElement.nextElementSibling; if (row) next = row.cells[kbFocus.cellIndex]; }
        else if (e.key === 'ArrowUp') { const row = kbFocus.parentElement.previousElementSibling; if (row) next = row.cells[kbFocus.cellIndex]; }
        else if (e.key === 'Enter') { e.preventDefault(); openEditModal(kbFocus); return; }
        else return;
        if (next && next.dataset && next.dataset.userId && next.dataset.date) {
            e.preventDefault();
            kbFocus.classList.remove('kb-focus');
            kbFocus = next; next.classList.add('kb-focus');
            next.scrollIntoView({block:'nearest', inline:'nearest'});
        }
    });
})();

/* XLSX */
function exportXlsx() {
    if (typeof XLSX === 'undefined') { marToast('⏳ Loading...', 'warning'); return; }
    const table = document.querySelector('#printDoc .print-summary-table');
    if (!table) { marToast('❌ No table', 'error'); return; }
    const clone = table.cloneNode(true);
    const wb = XLSX.utils.table_to_book(clone, { sheet: 'Attendance Summary', raw: true });
    XLSX.writeFile(wb, `attendance_${pageConfig.rangeFileLabel || 'report'}.xlsx`);
    marToast('✅ Excel downloaded');
}

/* CHARTS */
if (typeof Chart !== 'undefined' && Object.keys(analyticsData).length) {
    Chart.defaults.font.family = "'Inter', sans-serif";
    Chart.defaults.font.size = 11;
    Chart.defaults.color = '#64748b';
    const base = { responsive:true, maintainAspectRatio:false };
    const tc = document.getElementById('trendChart');
    if (tc) new Chart(tc, { type:'line', data:{ labels:analyticsData.trend.labels, datasets:[
        {label:'Present',data:analyticsData.trend.present,borderColor:'#10b981',backgroundColor:'rgba(16,185,129,0.1)',fill:true,tension:0.4,borderWidth:2.5,pointRadius:3},
        {label:'Absent',data:analyticsData.trend.absent,borderColor:'#ef4444',backgroundColor:'rgba(239,68,68,0.1)',fill:true,tension:0.4,borderWidth:2.5,pointRadius:3},
        {label:'Leave',data:analyticsData.trend.leave,borderColor:'#a855f7',backgroundColor:'rgba(168,85,247,0.08)',fill:true,tension:0.4,borderWidth:2,pointRadius:2},
        {label:'WFH',data:analyticsData.trend.wfh,borderColor:'#0ea5e9',backgroundColor:'rgba(14,165,233,0.08)',fill:true,tension:0.4,borderWidth:2,pointRadius:2}
    ]}, options:{...base,plugins:{legend:{position:'bottom',labels:{padding:12,boxWidth:12}}},scales:{y:{beginAtZero:true,ticks:{precision:0},grid:{color:'#f1f5f9'}},x:{grid:{display:false}}}}});
    const sc = document.getElementById('statusChart');
    if (sc) new Chart(sc, {type:'doughnut',data:{labels:['Present','Absent','Leave','WFH','Half','Holiday'],datasets:[{data:[analyticsData.stats.present,analyticsData.stats.absent,analyticsData.stats.leave,analyticsData.stats.wfh,analyticsData.stats.half,analyticsData.stats.holiday],backgroundColor:['#10b981','#ef4444','#a855f7','#0ea5e9','#0e7490','#6366f1'],borderWidth:0,hoverOffset:10}]},options:{...base,cutout:'62%',plugins:{legend:{position:'bottom',labels:{padding:12,boxWidth:10}}}}});
    const top = document.getElementById('topChart');
    if (top) new Chart(top, {type:'bar',data:{labels:analyticsData.top.labels,datasets:[{label:'Present',data:analyticsData.top.present,backgroundColor:['#fbbf24','#94a3b8','#d97706','#4f46e5','#4f46e5','#4f46e5','#4f46e5','#4f46e5','#4f46e5','#4f46e5'],borderRadius:8,barThickness:24}]},options:{...base,indexAxis:'y',plugins:{legend:{display:false}},scales:{x:{beginAtZero:true,ticks:{precision:0},grid:{color:'#f1f5f9'}},y:{grid:{display:false}}}}});
    const ab = document.getElementById('absentChart');
    if (ab) new Chart(ab, {type:'bar',data:{labels:analyticsData.absent.labels,datasets:[{label:'Absent',data:analyticsData.absent.absent,backgroundColor:'#ef4444',borderRadius:8,barThickness:24}]},options:{...base,indexAxis:'y',plugins:{legend:{display:false}},scales:{x:{beginAtZero:true,ticks:{precision:0},grid:{color:'#f1f5f9'}},y:{grid:{display:false}}}}});
}
document.querySelectorAll('.mar-modal-overlay').forEach(m => {
    m.addEventListener('click', e => {
        if (e.target !== m) return;
        if (m.id === 'pdfDesignerModal') closePdfDesigner();
        else m.classList.remove('show');
    });
});
function openPdfDesigner() {
    const modal = document.getElementById('pdfDesignerModal');
    const frame = document.getElementById('pdfDesignerFrame');
    const currentUrl = new URL(window.location.href);
    const url = new URL('pdf_report.php', currentUrl);
    url.searchParams.set('embed', '1');
    ['from','to','month','year','department','status','search','view','tab'].forEach(key => {
        const value = currentUrl.searchParams.get(key);
        if (value !== null) url.searchParams.set(key, value);
    });
    frame.src = url.toString();
    modal.classList.add('show');
    modal.setAttribute('aria-hidden', 'false');
    document.body.style.overflow = 'hidden';
}
function closePdfDesigner() {
    const modal = document.getElementById('pdfDesignerModal');
    if (!modal?.classList.contains('show')) return;
    modal.classList.remove('show');
    modal.setAttribute('aria-hidden', 'true');
    document.getElementById('pdfDesignerFrame').src = 'about:blank';
    document.body.style.overflow = '';
}

window.addEventListener('message', event => {
    const frame = document.getElementById('pdfDesignerFrame');
    if (event.origin !== window.location.origin || event.source !== frame?.contentWindow) return;
    if (event.data?.type !== 'mar-pdf-generate' || !event.data.config || typeof event.data.config !== 'object') return;

    const form = document.getElementById('pdfConfigSaveForm');
    const url = new URL(window.location.href);
    url.searchParams.set('auto_print', '1');
    form.action = `${url.pathname}${url.search}`;
    document.getElementById('pdfConfigSaveInput').value = JSON.stringify(event.data.config);
    form.submit();
});

if (pageConfig.autoPrint === '1') {
    const originalTitle = document.title;
    document.title = 'Monthly_Status_Report_' + (pageConfig.rangeFileLabel || 'attendance');
    const url = new URL(window.location.href);
    url.searchParams.delete('auto_print');
    window.history.replaceState({}, '', url.toString());
    window.addEventListener('afterprint', () => { document.title = originalTitle; }, { once: true });
    window.addEventListener('load', () => setTimeout(() => window.print(), 350), { once: true });
}
