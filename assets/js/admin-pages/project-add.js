
/* ============================================================
   LIVE SUMMARY + VALIDATION
   ============================================================ */

const $ = (id) => document.getElementById(id);

/* Character counter */
(function() {
    const ta = $('description');
    const counter = $('descCount');
    if (!ta || !counter) return;
    ta.addEventListener('input', () => {
        counter.textContent = ta.value.length;
    });
    counter.textContent = ta.value.length;
})();

/* Team search */
(function() {
    const search = $('teamSearch');
    const picker = $('teamPicker');
    if (!search || !picker) return;

    search.addEventListener('input', function() {
        const q = this.value.toLowerCase().trim();
        picker.querySelectorAll('.team-item').forEach(item => {
            const name = item.dataset.name || '';
            item.style.display = !q || name.includes(q) ? '' : 'none';
        });
    });

    // Highlight selected
    picker.querySelectorAll('.team-item input[type=checkbox]').forEach(cb => {
        cb.addEventListener('change', function() {
            this.closest('.team-item').classList.toggle('selected', this.checked);
            updateMemberCount();
            updateSummary();
        });
    });

    function updateMemberCount() {
        const count = picker.querySelectorAll('input[type=checkbox]:checked').length;
        const el = $('memberCount');
        if (el) el.textContent = count;
    }
    updateMemberCount();
})();

/* Live summary */
function updateSummary() {
    // Name
    const name = $('name')?.value.trim();
    $('sumName').textContent = name || '—';

    // Status
    const statusInput = document.querySelector('input[name=status]:checked');
    if (statusInput) {
        const map = {
            active:    { label: 'Active',    bg: '#dbeafe', color: '#1e40af' },
            on_hold:   { label: 'On Hold',   bg: '#fef3c7', color: '#92400e' },
            completed: { label: 'Completed', bg: '#d1fae5', color: '#059669' },
            cancelled: { label: 'Cancelled', bg: '#f1f5f9', color: '#64748b' }
        };
        const meta = map[statusInput.value] || map.active;
        $('sumStatus').innerHTML = `<span class="summary-badge" style="background:${meta.bg};color:${meta.color};">${meta.label}</span>`;
    }

    // Priority
    const prioInput = document.querySelector('input[name=priority_id]:checked');
    const sumPrio = $('sumPriority');
    if (sumPrio && prioInput) {
        const label = prioInput.closest('.priority-card')?.querySelector('.pc-label')?.textContent.trim();
        const color = prioInput.closest('.priority-card')?.style.color || '#64748b';
        sumPrio.innerHTML = label 
            ? `<span class="summary-badge" style="background:${color}20;color:${color};">${label}</span>` 
            : '—';
    }

    // Duration
    const sd = $('start_date')?.value;
    const ed = $('end_date')?.value;
    const sumDur = $('sumDuration');
    if (sumDur) {
        if (sd && ed) {
            const days = Math.round((new Date(ed) - new Date(sd)) / 86400000);
            sumDur.textContent = `${formatShort(sd)} → ${formatShort(ed)} (${days} days)`;
        } else if (sd) {
            sumDur.textContent = `From ${formatShort(sd)}`;
        } else {
            sumDur.textContent = '—';
        }
    }

    // Budget
    const budget = $('budget')?.value;
    const sumBudget = $('sumBudget');
    if (sumBudget) {
        sumBudget.textContent = budget 
            ? '₹ ' + Number(budget).toLocaleString('en-IN')
            : '—';
    }

    // Manager
    const mgr = $('manager_id');
    const sumMgr = $('sumManager');
    if (sumMgr && mgr) {
        const opt = mgr.options[mgr.selectedIndex];
        sumMgr.textContent = opt && opt.value ? opt.textContent.trim() : '—';
    }

    // Dept
    const dept = $('department_id');
    const sumDept = $('sumDept');
    if (sumDept && dept) {
        const opt = dept.options[dept.selectedIndex];
        sumDept.textContent = opt && opt.value ? opt.textContent.trim() : '—';
    }

    // Team size
    const sumTeam = $('sumTeam');
    if (sumTeam) {
        sumTeam.textContent = document.querySelectorAll('input[name="member_ids[]"]:checked').length;
    }
}

function formatShort(d) {
    try {
        return new Date(d + 'T12:00:00').toLocaleDateString('en-GB', { day: '2-digit', month: 'short' });
    } catch { return d; }
}

/* Attach listeners */
['name', 'start_date', 'end_date', 'budget'].forEach(id => {
    $('id' === id ? id : id)?.addEventListener('input', updateSummary);
});
['manager_id', 'department_id'].forEach(id => {
    $(id)?.addEventListener('change', updateSummary);
});
document.querySelectorAll('input[name=status]').forEach(r => r.addEventListener('change', updateSummary));
document.querySelectorAll('input[name=priority_id]').forEach(r => r.addEventListener('change', updateSummary));
document.querySelectorAll('input[name="member_ids[]"]').forEach(cb => cb.addEventListener('change', updateSummary));

updateSummary();

/* Form validation */
document.getElementById('projectForm')?.addEventListener('submit', function(e) {
    let ok = true;
    const name = $('name');
    if (!name.value.trim() || name.value.trim().length < 3) {
        name.classList.add('error');
        ok = false;
        name.focus();
    } else {
        name.classList.remove('error');
    }

    const sd = $('start_date')?.value;
    const ed = $('end_date')?.value;
    if (sd && ed && ed < sd) {
        $('end_date').classList.add('error');
        ok = false;
    } else if ($('end_date')) {
        $('end_date').classList.remove('error');
    }

    if (!ok) {
        e.preventDefault();
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }
});

/* Keyboard shortcut: Ctrl+Enter to submit */
document.addEventListener('keydown', function(e) {
    if ((e.ctrlKey || e.metaKey) && e.key === 'Enter') {
        document.getElementById('projectForm')?.submit();
    }
});
